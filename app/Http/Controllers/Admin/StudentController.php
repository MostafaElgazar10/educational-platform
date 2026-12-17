<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()
            ->where('role', 'student')
            ->with(['grade.stage'])
            ->withCount('examResults');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('stage_id')) {
            $query->whereHas('grade', fn ($gradeQuery) => $gradeQuery->where('stage_id', $request->integer('stage_id')));
        }

        if ($request->filled('grade_id')) {
            $query->where('grade_id', $request->integer('grade_id'));
        }

        if ($request->input('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        }

        $students = $query->latest('id')->paginate(15)->withQueryString();
        $stages = Stage::query()->orderBy('name')->get();
        $grades = Grade::query()->with('stage')->orderBy('stage_id')->orderBy('name')->get();

        return view('admin.students.index', compact('students', 'stages', 'grades'));
    }

    public function create()
    {
        $grades = Grade::query()->with('stage')->orderBy('stage_id')->orderBy('name')->get();

        return view('admin.students.create', compact('grades'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'grade_id' => ['required', 'integer', 'exists:grades,id'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'grade_id' => $data['grade_id'],
            'password' => $data['password'],
            'role' => 'student',
            'is_active' => true,
        ]);

        return redirect()->route('admin.students.index')
            ->with('success', 'تم إضافة الطالب بنجاح، والحساب مفعل الآن.');
    }

    public function edit(User $student)
    {
        abort_unless($student->role === 'student', 404);

        $grades = Grade::query()->with('stage')->orderBy('stage_id')->orderBy('name')->get();

        return view('admin.students.edit', compact('student', 'grades'));
    }

    public function update(Request $request, User $student)
    {
        abort_unless($student->role === 'student', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'grade_id' => ['required', 'integer', 'exists:grades,id'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $student->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'grade_id' => $data['grade_id'],
        ]);

        if (! empty($data['password'])) {
            $student->password = $data['password'];
        }

        $student->save();

        return redirect()->route('admin.students.index')
            ->with('success', 'تم تحديث بيانات الطالب بنجاح.');
    }

    public function toggleStatus(User $student)
    {
        abort_unless($student->role === 'student', 404);

        $student->is_active = ! $student->is_active;
        $student->save();

        $message = $student->is_active
            ? 'تم تفعيل حساب الطالب بنجاح.'
            : 'تم تعطيل حساب الطالب بنجاح. لن يستطيع تسجيل الدخول حتى إعادة تفعيله.';

        return redirect()->route('admin.students.index')->with('success', $message);
    }
}
