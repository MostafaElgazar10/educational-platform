<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'phone',
    'grade_id',
    'is_active',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable;

    protected bool $roleChangePending = false;

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            $user->roleChangePending = $user->isDirty('role');
        });

        static::updated(function (User $user): void {
            $user->roleChangePending = false;
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        $logName = $this->roleChangePending
            ? 'roles'
            : match ($this->role) {
                'student' => 'students',
                'teacher' => 'teachers',
                default => 'users',
            };

        return LogOptions::defaults()
            ->useLogName($logName)
            ->logOnly([
                'name',
                'role',
                'is_active',
                'grade_id',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Student Grade
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    // Teacher subject and grade assignments
    public function teachingAssignments(): BelongsToMany
    {
        return $this->belongsToMany(
            GradeSubject::class,
            'teacher_grade_subject',
            'teacher_id',
            'grade_subject_id'
        )->withTimestamps();
    }

    // Teacher Books
    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'teacher_id');
    }

    // Teacher Exams
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class, 'teacher_id');
    }

    // Student Exam Results
    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class, 'student_id');
    }
}
