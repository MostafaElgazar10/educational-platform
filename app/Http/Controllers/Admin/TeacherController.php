<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GradeSubject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()
            ->where('role', 'teacher')
            ->withCount(['books', 'exams', 'teachingAssignments']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        }

        $teachers = $query->latest('id')->paginate(15)->withQueryString();

        return view('admin.teachers.index', compact('teachers'));
    }

    public function assignments(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        $gradeSubjects = GradeSubject::query()
            ->with(['grade.stage', 'subject'])
            ->orderBy('grade_id')
            ->orderBy('subject_id')
            ->get();

        $assignedIds = $teacher->teachingAssignments()->pluck('grade_subject.id')->all();

        return view('admin.teachers.assignments', compact('teacher', 'gradeSubjects', 'assignedIds'));
    }

    public function updateAssignments(Request $request, User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        $data = $request->validate([
            'grade_subject_ids' => ['nullable', 'array'],
            'grade_subject_ids.*' => ['integer', 'distinct', 'exists:grade_subject,id'],
        ]);

        $ids = collect($data['grade_subject_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $currentIds = $teacher->teachingAssignments()->pluck('grade_subject.id')->map(fn ($id) => (int) $id)->sort()->values();

        DB::transaction(function () use ($teacher, $ids, $currentIds): void {
            $newIds = $ids->sort()->values();

            if ($currentIds->all() !== $newIds->all()) {
                $teacher->teachingAssignments()->sync($newIds->all());

                activity('teacher_assignments')
                    ->performedOn($teacher)
                    ->withProperties([
                        'previous_grade_subject_ids' => $currentIds->all(),
                        'new_grade_subject_ids' => $newIds->all(),
                    ])
                    ->log('تم تحديث المواد والصفوف المسندة للمعلم');
            }
        });

        return redirect()->route('admin.teachers.assignments', $teacher)
            ->with('success', 'تم حفظ المواد والصفوف المسندة للمعلم بنجاح.');
    }

    public function create()
    {
        return view('admin.teachers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => 'teacher',
            'is_active' => true,
        ]);

        return redirect()->route('admin.teachers.index')
            ->with('success', 'تم إضافة حساب المعلم بنجاح.');
    }

    public function edit(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        return view('admin.teachers.edit', compact('teacher'));
    }

    public function update(Request $request, User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($teacher->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $teacher->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        if (! empty($data['password'])) {
            $teacher->password = $data['password'];
        }

        $teacher->save();

        return redirect()->route('admin.teachers.index')
            ->with('success', 'تم تحديث بيانات المعلم بنجاح.');
    }

    public function toggleStatus(User $teacher)
    {
        abort_unless($teacher->role === 'teacher', 404);

        $teacher->is_active = ! $teacher->is_active;
        $teacher->save();

        $message = $teacher->is_active
            ? 'تم تفعيل حساب المعلم بنجاح.'
            : 'تم تعطيل حساب المعلم. تم الاحتفاظ بالكتب والامتحانات المرتبطة به.';

        return redirect()->route('admin.teachers.index')->with('success', $message);
    }
}
