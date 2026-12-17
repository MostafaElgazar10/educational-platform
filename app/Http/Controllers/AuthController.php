<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\User;
use App\Services\AdminNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    // Show Login Page
    public function showLogin()
    {
        return view('auth.login');
    }

    // Handle Login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['is_active'] = true;

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            $user = Auth::user();

            activity('authentication')
                ->event('login_succeeded')
                ->performedOn($user)
                ->log('تم تسجيل الدخول بنجاح');

            return $this->redirectByRole();
        }

        activity('authentication')
            ->event('login_failed')
            ->log('فشل تسجيل الدخول');

        return back()
            ->withErrors([
                'email' => 'بيانات تسجيل الدخول غير صحيحة أو الحساب غير مفعل.',
            ])
            ->onlyInput('email');
    }

    // Show Student Registration Page
    public function showRegister()
    {
        $grades = Grade::with('stage')
            ->orderBy('stage_id')
            ->orderBy('id')
            ->get();

        return view('auth.register', compact('grades'));
    }

    // Register New Student
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'grade_id' => ['required', 'exists:grades,id'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'grade_id' => $validated['grade_id'],
            'password' => $validated['password'],
            'role' => 'student',
            'is_active' => true,
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        AdminNotificationService::sendToActiveAdmins(
            'student_registered',
            'تسجيل طالب جديد',
            'تم تسجيل طالب جديد في المنصة: '.$user->name,
        );

        return redirect()->route('student.dashboard');
    }

    // Redirect Based On User Role
    private function redirectByRole()
    {
        $user = Auth::user();

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'teacher' => redirect()->route('teacher.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            default => $this->logoutInvalidRole(),
        };
    }

    // Logout Invalid Role
    private function logoutInvalidRole()
    {
        $user = Auth::user();

        activity('authentication')
            ->event('logout')
            ->performedOn($user)
            ->log('تم تسجيل الخروج');

        Auth::logout();

        return redirect()
            ->route('login')
            ->withErrors([
                'email' => 'نوع الحساب غير صالح.',
            ]);
    }

    // Logout
    public function logout(Request $request)
    {
        $user = $request->user();

        activity('authentication')
            ->event('logout')
            ->performedOn($user)
            ->log('تم تسجيل الخروج');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
