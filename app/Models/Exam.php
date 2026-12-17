<?php

namespace App\Models;

use App\Support\ActivityLogCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Exam extends Model
{
    use LogsActivity;

    private array $cascadeActivitySnapshots = [];

    protected $fillable = [
        'title',
        'description',
        'grade_subject_id',
        'teacher_id',
        'duration_minutes',
        'total_marks',
        'pass_marks',
        'starts_at',
        'ends_at',
        'is_published',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Exam $exam): void {
            $exam->cascadeActivitySnapshots = [];

            if (ActivityLogCascade::isSoftDeleting($exam)) {
                return;
            }

            $questions = $exam->questions()
                ->with('options')
                ->get();

            foreach ($questions as $question) {
                $exam->cascadeActivitySnapshots[] = [
                    'subject' => $question,
                    'old' => [
                        'exam_id' => $question->exam_id,
                        'question_text' => $question->question_text,
                        'type' => $question->type,
                        'marks' => $question->marks,
                        'sort_order' => $question->sort_order,
                    ],
                    'description' => 'تم حذف السؤال بسبب حذف الامتحان',
                ];

                foreach ($question->options as $option) {
                    $exam->cascadeActivitySnapshots[] = [
                        'subject' => $option,
                        'old' => [
                            'question_id' => $option->question_id,
                            'option_text' => $option->option_text,
                            'is_correct' => $option->is_correct,
                            'sort_order' => $option->sort_order,
                        ],
                        'description' => 'تم حذف الخيار بسبب حذف الامتحان',
                    ];
                }
            }
        });

        static::deleted(function (Exam $exam): void {
            foreach ($exam->cascadeActivitySnapshots as $snapshot) {
                ActivityLogCascade::recordDeleted(
                    $snapshot['subject'],
                    'exams',
                    $snapshot['old'],
                    $snapshot['description'],
                );
            }

            $exam->cascadeActivitySnapshots = [];
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('exams')
            ->logOnly([
                'title',
                'description',
                'grade_subject_id',
                'teacher_id',
                'duration_minutes',
                'total_marks',
                'pass_marks',
                'starts_at',
                'ends_at',
                'is_published',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected function casts(): array
    {
        return [
            'total_marks' => 'decimal:2',
            'pass_marks' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    public function gradeSubject(): BelongsTo
    {
        return $this->belongsTo(GradeSubject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort_order');
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }
}
