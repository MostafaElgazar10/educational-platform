<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Stage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StageController extends Controller
{
    public function index()
    {
        $stages = Stage::withCount('grades')
            ->with('grades')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.stages.index', compact('stages'));
    }

    public function create()
    {
        return view('admin.stages.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:stages,name'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        Stage::create($data);

        return redirect()->route('admin.stages.index')
            ->with('success', 'تم إضافة المرحلة الدراسية بنجاح.');
    }

    public function edit(Stage $stage)
    {
        return view('admin.stages.edit', compact('stage'));
    }

    public function update(Request $request, Stage $stage)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('stages', 'name')->ignore($stage->id)],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $stage->update($data);

        return redirect()->route('admin.stages.index')
            ->with('success', 'تم تحديث المرحلة الدراسية بنجاح.');
    }

    public function destroy(Stage $stage)
    {
        $hasPublishedContent = $stage->grades()
            ->where(function ($query) {
                $query->whereHas('gradeSubjects.books')
                    ->orWhereHas('gradeSubjects.exams');
            })
            ->exists();

        if ($hasPublishedContent) {
            return back()->with('error', 'لا يمكن حذف المرحلة لوجود كتب أو امتحانات مرتبطة بأحد صفوفها.');
        }

        $name = $stage->name;

        if (! $stage->delete()) {
            return back()->with('error', 'تعذر حذف المرحلة الدراسية.');
        }

        return redirect()->route('admin.stages.index')
            ->with('success', "تم حذف المرحلة «{$name}» وصفوفها. لم يتم حذف حسابات الطلاب، وتم إلغاء ربطهم بالصفوف.");
    }
}
