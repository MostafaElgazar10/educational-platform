<?php

namespace App\Models;

use App\Support\ActivityLogCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Question extends Model
{
    use LogsActivity;

    private array $cascadeActivitySnapshots = [];

    protected $fillable = [
        'exam_id',
        'question_text',
        'type',
        'marks',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Question $question): void {
            $question->cascadeActivitySnapshots = [];

            if (ActivityLogCascade::isSoftDeleting($question)) {
                return;
            }

            $question->cascadeActivitySnapshots = $question->options()
                ->get()
                ->map(fn (QuestionOption $option): array => [
                    'subject' => $option,
                    'old' => [
                        'question_id' => $option->question_id,
                        'option_text' => $option->option_text,
                        'is_correct' => $option->is_correct,
                        'sort_order' => $option->sort_order,
                    ],
                ])
                ->all();
        });

        static::deleted(function (Question $question): void {
            foreach ($question->cascadeActivitySnapshots as $snapshot) {
                ActivityLogCascade::recordDeleted(
                    $snapshot['subject'],
                    'exams',
                    $snapshot['old'],
                    'تم حذف الخيار بسبب حذف السؤال',
                );
            }

            $question->cascadeActivitySnapshots = [];
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('exams')
            ->logOnly([
                'exam_id',
                'question_text',
                'type',
                'marks',
                'sort_order',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)
            ->orderBy('sort_order');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class);
    }
}
