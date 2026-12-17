<?php

namespace App\Models;

use App\Support\ActivityLogCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Stage extends Model
{
    use LogsActivity;

    private array $cascadeActivitySnapshots = [];

    protected $fillable = [
        'name',
        'description',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Stage $stage): void {
            $stage->cascadeActivitySnapshots = [];

            if (ActivityLogCascade::isSoftDeleting($stage)) {
                return;
            }

            $grades = $stage->grades()
                ->with(['gradeSubjects.subject', 'students'])
                ->get();

            foreach ($grades as $grade) {
                $stage->cascadeActivitySnapshots[] = [
                    'subject' => $grade,
                    'log_name' => 'grades',
                    'old' => [
                        'stage_id' => $grade->stage_id,
                        'name' => $grade->name,
                        'description' => $grade->description,
                    ],
                    'description' => 'تم حذف الصف بسبب حذف المرحلة الدراسية',
                ];

                foreach ($grade->gradeSubjects as $gradeSubject) {
                    $stage->cascadeActivitySnapshots[] = [
                        'subject' => $gradeSubject,
                        'log_name' => 'grade_subjects',
                        'old' => [
                            'grade_id' => $grade->id,
                            'subject_id' => $gradeSubject->subject_id,
                            'grade_name' => $grade->name,
                            'subject_name' => $gradeSubject->subject?->name,
                        ],
                        'description' => 'تم إلغاء ربط مادة بصف بسبب حذف المرحلة الدراسية',
                    ];
                }

                foreach ($grade->students as $student) {
                    $stage->cascadeActivitySnapshots[] = [
                        'subject' => $student,
                        'log_name' => match ($student->role) {
                            'student' => 'students',
                            'teacher' => 'teachers',
                            default => 'users',
                        },
                        'old' => ['grade_id' => $grade->id],
                        'new' => ['grade_id' => null],
                        'description' => 'تم إلغاء ربط المستخدم بالصف بسبب حذف المرحلة الدراسية',
                    ];
                }
            }
        });

        static::deleted(function (Stage $stage): void {
            foreach ($stage->cascadeActivitySnapshots as $snapshot) {
                if ($snapshot['log_name'] === 'grades' || $snapshot['log_name'] === 'grade_subjects') {
                    ActivityLogCascade::recordDeleted(
                        $snapshot['subject'],
                        $snapshot['log_name'],
                        $snapshot['old'],
                        $snapshot['description'],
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

            $stage->cascadeActivitySnapshots = [];
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('stages')
            ->logOnly(['name', 'description'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}
