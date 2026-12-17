<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\Subject;
use App\Services\AdminNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    /**
     * عرض المواد في لوحة الإدارة.
     */
    public function index()
    {
        $subjects = Subject::with('grades')
            ->withCount('gradeSubjects')
            ->latest()
            ->paginate(15);

        $grades = Grade::with('stage')
            ->orderBy('stage_id')
            ->get();

        return view('admin.subjects.index', compact(
            'subjects',
            'grades'
        ));
    }

    /**
     * إضافة مادة جديدة وربطها بالصفوف.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:subjects,name'],
            'description' => ['nullable', 'string'],
            'grade_ids' => ['required', 'array', 'min:1'],
            'grade_ids.*' => ['required', 'integer', 'distinct', 'exists:grades,id'],
        ]);

        DB::transaction(function () use ($data) {
            $subject = Subject::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            $this->syncGradesWithActivity($subject, $data['grade_ids']);
        });

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', 'تم إضافة المادة وربطها بالصفوف بنجاح.');
    }

    /**
     * تعديل بيانات المادة والصفوف المرتبطة بها.
     */
    public function update(Request $request, Subject $subject)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('subjects', 'name')->ignore($subject->id),
            ],
            'description' => ['nullable', 'string'],
            'grade_ids' => ['required', 'array', 'min:1'],
            'grade_ids.*' => ['required', 'integer', 'distinct', 'exists:grades,id'],
        ]);

        DB::transaction(function () use ($data, $subject) {
            $subject->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            $this->syncGradesWithActivity($subject, $data['grade_ids']);
        });

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', 'تم تحديث المادة والصفوف المرتبطة بها بنجاح.');
    }

    /**
     * حذف مادة بشرط عدم ارتباطها بكتب أو امتحانات.
     */
    public function destroy(Subject $subject)
    {
        $hasContent = $subject->gradeSubjects()
            ->where(function ($query) {
                $query->whereHas('books')
                    ->orWhereHas('exams');
            })
            ->exists();

        if ($hasContent) {
            return back()->with(
                'error',
                'لا يمكن حذف المادة لأنها مرتبطة بكتب أو امتحانات.'
            );
        }

        $subjectName = $subject->name;

        if (! $subject->delete()) {
            return back()->with('error', 'تعذر حذف المادة.');
        }

        AdminNotificationService::sendToActiveAdmins(
            'subject_deleted',
            'حذف مادة دراسية',
            'قام أحد الأدمن بحذف المادة: '.$subjectName,
        );

        return redirect()
            ->route('admin.subjects.index')
            ->with('success', 'تم حذف المادة بنجاح.');
    }

    /**
     * عرض المواد الخاصة بالصف الدراسي للطالب.
     */
    public function studentIndex()
    {
        $student = auth()->user();

        $subjects = Subject::whereHas('grades', function ($query) use ($student) {
            $query->where('grades.id', $student->grade_id);
        })
            ->with('grades')
            ->orderBy('name')
            ->get();

        return view('student.subjects.index', compact('subjects'));
    }

    public function create()
    {
        $grades = Grade::with('stage')
            ->orderBy('stage_id')
            ->get();

        return view('admin.subjects.create', compact('grades'));
    }

    public function edit(Subject $subject)
    {
        $subject->load('grades');

        $grades = Grade::with('stage')
            ->orderBy('stage_id')
            ->get();

        return view('admin.subjects.edit', compact('subject', 'grades'));
    }

    private function syncGradesWithActivity(Subject $subject, array $gradeIds): void
    {
        $previousPivots = $subject->gradeSubjects()
            ->with('grade')
            ->get()
            ->keyBy('grade_id');

        $changes = $subject->grades()->sync($gradeIds);

        if ($changes['attached'] !== []) {
            $attachedPivots = $subject->gradeSubjects()
                ->with('grade')
                ->whereIn('grade_id', $changes['attached'])
                ->get()
                ->keyBy('grade_id');

            foreach ($attachedPivots as $pivot) {
                $this->logGradeSubjectChange($pivot, $subject, 'created');
            }
        }

        foreach ($changes['detached'] as $gradeId) {
            $pivot = $previousPivots->get($gradeId);

            if ($pivot) {
                $this->logGradeSubjectChange($pivot, $subject, 'deleted');
            }
        }
    }

    private function logGradeSubjectChange(
        GradeSubject $gradeSubject,
        Subject $subject,
        string $event,
    ): void {
        $changeKey = $event === 'created' ? 'attributes' : 'old';

        activity('grade_subjects')
            ->event($event)
            ->performedOn($gradeSubject)
            ->withChanges([
                $changeKey => [
                    'grade_id' => $gradeSubject->grade_id,
                    'subject_id' => $subject->id,
                    'grade_name' => $gradeSubject->grade?->name,
                    'subject_name' => $subject->name,
                ],
            ])
            ->log($event === 'created' ? 'تم ربط صف بمادة' : 'تم إلغاء ربط صف بمادة');
    }
}
