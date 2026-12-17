<?php

namespace App\Models;

use App\Support\ActivityLogCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Book extends Model
{
    use LogsActivity;

    private array $cascadeActivitySnapshots = [];

    protected $fillable = [
        'title',
        'description',
        'grade_subject_id',
        'teacher_id',
        'cover_image',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Book $book): void {
            $book->cascadeActivitySnapshots = [];

            if (ActivityLogCascade::isSoftDeleting($book)) {
                return;
            }

            $book->cascadeActivitySnapshots = $book->files()
                ->get()
                ->map(fn (BookFile $file): array => [
                    'subject' => $file,
                    'old' => [
                        'book_id' => $file->book_id,
                        'file_type' => $file->file_type,
                        'file_size' => $file->file_size,
                    ],
                ])
                ->all();
        });

        static::deleted(function (Book $book): void {
            foreach ($book->cascadeActivitySnapshots as $snapshot) {
                ActivityLogCascade::recordDeleted(
                    $snapshot['subject'],
                    'books',
                    $snapshot['old'],
                    'تم حذف مرفق الكتاب بسبب حذف الكتاب',
                );
            }

            $book->cascadeActivitySnapshots = [];
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('books')
            ->logOnly([
                'title',
                'description',
                'grade_subject_id',
                'teacher_id',
                'is_published',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function gradeSubject(): BelongsTo
    {
        return $this->belongsTo(GradeSubject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(BookFile::class);
    }
}
