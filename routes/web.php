<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\GradeController;
use App\Http\Controllers\Admin\StageController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookFileController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\Teacher\BookController as TeacherBookController;
use Illuminate\Support\Facades\Route;

// ==============================
// Home
// ==============================

Route::get('/', function () {
    return view('welcome');
})->name('home');

// ==============================
// Guest Routes
// ==============================

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// ==============================
// Authenticated Routes
// ==============================

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/dashboard', fn () => view('dashboard.admin'))->name('dashboard');

            // Student Management
            Route::get('/students', [StudentController::class, 'index'])->name('students.index');
            Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
            Route::post('/students', [StudentController::class, 'store'])->name('students.store');
            Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
            Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
            Route::patch('/students/{student}/status', [StudentController::class, 'toggleStatus'])->name('students.status');

            // Teacher Management
            Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
            Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
            Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
            Route::get('/teachers/{teacher}/assignments', [TeacherController::class, 'assignments'])->name('teachers.assignments');
            Route::put('/teachers/{teacher}/assignments', [TeacherController::class, 'updateAssignments'])->name('teachers.assignments.update');
            Route::get('/teachers/{teacher}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
            Route::put('/teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
            Route::patch('/teachers/{teacher}/status', [TeacherController::class, 'toggleStatus'])->name('teachers.status');

            // Stages Management
            Route::get('/stages', [StageController::class, 'index'])->name('stages.index');
            Route::get('/stages/create', [StageController::class, 'create'])->name('stages.create');
            Route::post('/stages', [StageController::class, 'store'])->name('stages.store');
            Route::get('/stages/{stage}/edit', [StageController::class, 'edit'])->name('stages.edit');
            Route::put('/stages/{stage}', [StageController::class, 'update'])->name('stages.update');
            Route::delete('/stages/{stage}', [StageController::class, 'destroy'])->name('stages.destroy');

            // Grades Management
            Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
            Route::get('/grades/create', [GradeController::class, 'create'])->name('grades.create');
            Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
            Route::get('/grades/{grade}/edit', [GradeController::class, 'edit'])->name('grades.edit');
            Route::put('/grades/{grade}', [GradeController::class, 'update'])->name('grades.update');
            Route::delete('/grades/{grade}', [GradeController::class, 'destroy'])->name('grades.destroy');

            // Subjects Management
            Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
            Route::get('/subjects/create', [SubjectController::class, 'create'])->name('subjects.create');
            Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
            Route::get('/subjects/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
            Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
            Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');

            // Books Management
            Route::get('/books', [BookController::class, 'index'])->name('books.index');
            Route::get('/books/create', [BookController::class, 'create'])->name('books.create');
            Route::post('/books', [BookController::class, 'store'])->name('books.store');
            Route::get('/books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
            Route::put('/books/{book}', [BookController::class, 'update'])->name('books.update');
            Route::delete('/books/{book}', [BookController::class, 'destroy'])->name('books.destroy');
            Route::get('/book-files/{bookFile}', [BookFileController::class, 'show'])->name('books.files.show');

            Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/read-all', [AdminNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
            Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markAsRead'])->name('notifications.read');

            Route::get('/activity-dashboard', [ActivityLogController::class, 'dashboard'])->name('activity-dashboard');
            Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
            Route::get('/activity-logs/{activityLog}', [ActivityLogController::class, 'show'])->name('activity-logs.show');
        });

    Route::middleware('role:teacher')
        ->prefix('teacher')
        ->name('teacher.')
        ->group(function () {
            Route::get('/dashboard', fn () => view('dashboard.teacher'))->name('dashboard');
            Route::get('/books', [TeacherBookController::class, 'index'])->name('books.index');
            Route::get('/books/create', [TeacherBookController::class, 'create'])->name('books.create');
            Route::post('/books', [TeacherBookController::class, 'store'])->name('books.store');
            Route::get('/books/{book}/edit', [TeacherBookController::class, 'edit'])->name('books.edit');
            Route::put('/books/{book}', [TeacherBookController::class, 'update'])->name('books.update');
            Route::delete('/books/{book}', [TeacherBookController::class, 'destroy'])->name('books.destroy');
            Route::get('/book-files/{bookFile}', [BookFileController::class, 'show'])->name('books.files.show');
        });

    Route::middleware('role:student')->group(function () {
        Route::get('/student/dashboard', fn () => view('dashboard.student'))->name('student.dashboard');
        Route::get('/student/subjects', [SubjectController::class, 'studentIndex'])->name('student.subjects.index');
    });
});
