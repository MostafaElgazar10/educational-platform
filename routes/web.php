
<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SubjectController;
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

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.store');

});

// ==============================
// Authenticated Routes
// ==============================

Route::middleware('auth')->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // ==============================
    // Admin Routes
    // ==============================

    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', function () {
                return view('dashboard.admin');
            })->name('dashboard');

            // ==============================
            // Subjects Management
            // ==============================

            // عرض المواد
            Route::get('/subjects', [SubjectController::class, 'index'])
                ->name('subjects.index');

            // صفحة إضافة مادة
            Route::get('/subjects/create', [SubjectController::class, 'create'])
                ->name('subjects.create');

            // حفظ مادة جديدة
            Route::post('/subjects', [SubjectController::class, 'store'])
                ->name('subjects.store');

            // صفحة تعديل مادة
            Route::get('/subjects/{subject}/edit', [SubjectController::class, 'edit'])
                ->name('subjects.edit');

            // تحديث مادة
            Route::put('/subjects/{subject}', [SubjectController::class, 'update'])
                ->name('subjects.update');

            // حذف مادة
            Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])
                ->name('subjects.destroy');

            // ==============================
            // Books Management
            // ==============================

            // عرض الكتب
            Route::get('/books', [BookController::class, 'index'])
                ->name('books.index');

            // صفحة إضافة كتاب
            Route::get('/books/create', [BookController::class, 'create'])
                ->name('books.create');

            // حفظ كتاب جديد
            Route::post('/books', [BookController::class, 'store'])
                ->name('books.store');

            // صفحة تعديل كتاب
            Route::get('/books/{book}/edit', [BookController::class, 'edit'])
                ->name('books.edit');

            // تحديث كتاب
            Route::put('/books/{book}', [BookController::class, 'update'])
                ->name('books.update');

            // حذف كتاب
            Route::delete('/books/{book}', [BookController::class, 'destroy'])
                ->name('books.destroy');

            Route::get('/notifications', [AdminNotificationController::class, 'index'])
                ->name('notifications.index');

            Route::patch('/notifications/read-all', [AdminNotificationController::class, 'markAllAsRead'])
                ->name('notifications.read-all');

            Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markAsRead'])
                ->name('notifications.read');

            Route::get('/activity-dashboard', [ActivityLogController::class, 'dashboard'])
                ->name('activity-dashboard');

            // سجل النشاط للقراءة فقط
            Route::get('/activity-logs', [ActivityLogController::class, 'index'])
                ->name('activity-logs.index');

            Route::get('/activity-logs/{activityLog}', [ActivityLogController::class, 'show'])
                ->name('activity-logs.show');

        });

    // ==============================
    // Teacher Routes
    // ==============================

    Route::middleware('role:teacher')->group(function () {

        Route::get('/teacher/dashboard', function () {
            return view('dashboard.teacher');
        })->name('teacher.dashboard');

    });

    // ==============================
    // Student Routes
    // ==============================

    Route::middleware('role:student')->group(function () {

        Route::get('/student/dashboard', function () {
            return view('dashboard.student');
        })->name('student.dashboard');

        Route::get('/student/subjects', [SubjectController::class, 'studentIndex'])
            ->name('student.subjects.index');

    });

});
