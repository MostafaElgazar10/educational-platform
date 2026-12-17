<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Stage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GradeController extends Controller
{
    public function index()
    {
        $grades = Grade::with('stage')
            ->withCount(['students', 'gradeSubjects'])
            ->orderBy('stage_id')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.grades.index', compact('grades'));
    }

    public function create()
    {
        $stages = Stage::orderBy('name')->get();

        return view('admin.grades.create', compact('stages'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'stage_id' => ['required', 'integer', 'exists:stages,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('grades', 'name')->where(fn ($query) => $query->where('stage_id', $request->input('stage_id'))),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        Grade::create($data);

        return redirect()->route('admin.grades.index')
            ->with('success', 'تم إضافة الصف الدراسي بنجاح.');
    }

    public function edit(Grade $grade)
    {
        $stages = Stage::orderBy('name')->get();

        return view('admin.grades.edit', compact('grade', 'stages'));
    }

    public function update(Request $request, Grade $grade)
    {
        $data = $request->validate([
            'stage_id' => ['required', 'integer', 'exists:stages,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('grades', 'name')
                    ->where(fn ($query) => $query->where('stage_id', $request->input('stage_id')))
                    ->ignore($grade->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $grade->update($data);

        return redirect()->route('admin.grades.index')
            ->with('success', 'تم تحديث الصف الدراسي بنجاح.');
    }

    public function destroy(Grade $grade)
    {
        if ($grade->gradeSubjects()
            ->where(function ($query) {
                $query->whereHas('books')->orWhereHas('exams');
            })
            ->exists()) {
            return back()->with('error', 'لا يمكن حذف الصف لوجود كتب أو امتحانات مرتبطة به.');
        }

        $name = $grade->name;

        if (! $grade->delete()) {
            return back()->with('error', 'تعذر حذف الصف الدراسي.');
        }

        return redirect()->route('admin.grades.index')
            ->with('success', "تم حذف الصف «{$name}». لم يتم حذف حسابات الطلاب، وتم إلغاء ربطهم بالصف.");
    }
}
