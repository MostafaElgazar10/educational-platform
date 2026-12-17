<?php

namespace App\Models;

use App\Support\ActivityLogCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Subject extends Model
{
    use LogsActivity;

    private array $cascadeActivitySnapshots = [];

    protected $fillable = [
        'name',
        'description',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Subject $subject): void {
            $subject->cascadeActivitySnapshots = [];

            if (ActivityLogCascade::isSoftDeleting($subject)) {
                return;
            }

            $subject->cascadeActivitySnapshots = $subject->gradeSubjects()
                ->with('grade')
                ->get()
                ->map(fn (GradeSubject $gradeSubject): array => [
                    'subject' => $gradeSubject,
                    'old' => [
                        'grade_id' => $gradeSubject->grade_id,
                        'subject_id' => $subject->id,
                        'grade_name' => $gradeSubject->grade?->name,
                        'subject_name' => $subject->name,
                    ],
                ])
                ->all();
        });

        static::deleted(function (Subject $subject): void {
            foreach ($subject->cascadeActivitySnapshots as $snapshot) {
                ActivityLogCascade::recordDeleted(
                    $snapshot['subject'],
                    'grade_subjects',
                    $snapshot['old'],
                    'تم إلغاء ربط صف بمادة بسبب حذف المادة',
                );
            }

            $subject->cascadeActivitySnapshots = [];
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('subjects')
            ->logOnly([
                'name',
                'description',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function grades(): BelongsToMany
    {
        return $this->belongsToMany(
            Grade::class,
            'grade_subject'
        )->withPivot('id')->withTimestamps();
    }

    public function gradeSubjects(): HasMany
    {
        return $this->hasMany(GradeSubject::class);
    }
}
