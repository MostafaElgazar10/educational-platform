<?php

namespace App\Models;

use App\Support\ActivityLogCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Grade extends Model
{
    use LogsActivity;

    private array $cascadeActivitySnapshots = [];

    protected $fillable = [
        'stage_id',
        'name',
        'description',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Grade $grade): void {
            $grade->cascadeActivitySnapshots = [];

            if (ActivityLogCascade::isSoftDeleting($grade)) {
                return;
            }

            $grade->cascadeActivitySnapshots = $grade->gradeSubjects()
                ->with('subject')
                ->get()
                ->map(fn (GradeSubject $gradeSubject): array => [
                    'subject' => $gradeSubject,
                    'log_name' => 'grade_subjects',
                    'old' => [
                        'grade_id' => $grade->id,
                        'subject_id' => $gradeSubject->subject_id,
                        'grade_name' => $grade->name,
                        'subject_name' => $gradeSubject->subject?->name,
                    ],
                    'description' => 'تم إلغاء ربط مادة بصف بسبب حذف الصف',
                ])
                ->all();

            foreach ($grade->students()->get() as $student) {
                $grade->cascadeActivitySnapshots[] = [
                    'subject' => $student,
                    'log_name' => match ($student->role) {
                        'student' => 'students',
                        'teacher' => 'teachers',
                        default => 'users',
                    },
                    'old' => ['grade_id' => $grade->id],
                    'new' => ['grade_id' => null],
                    'description' => 'تم إلغاء ربط المستخدم بالصف بسبب حذف الصف',
                ];
            }
        });

        static::deleted(function (Grade $grade): void {
            foreach ($grade->cascadeActivitySnapshots as $snapshot) {
                if ($snapshot['log_name'] === 'grade_subjects') {
                    ActivityLogCascade::recordDeleted(
                        $snapshot['subject'],
                        $snapshot['log_name'],
                        $snapshot['old'],
                        'تم إلغاء ربط مادة بصف بسبب حذف الصف',
                    );

                    continue;
                }

                ActivityLogCascade::recordUpdated(
                    $snapshot['subject'],
                    $snapshot['log_name'],
                    $snapshot['old'],
                    $snapshot['new'],
                    $snapshot['description'],
                );
            }

            $grade->cascadeActivitySnapshots = [];
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('grades')
            ->logOnly(['stage_id', 'name', 'description'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(
            Subject::class,
            'grade_subject'
        )->withPivot('id')->withTimestamps();
    }

    public function gradeSubjects(): HasMany
    {
        return $this->hasMany(GradeSubject::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
