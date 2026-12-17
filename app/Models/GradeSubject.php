<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class GradeSubject extends Model
{
    use LogsActivity;

    protected $table = 'grade_subject';

    protected $fillable = [
        'grade_id',
        'subject_id',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('grade_subjects')
            ->logOnly(['grade_id', 'subject_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'teacher_grade_subject',
            'grade_subject_id',
            'teacher_id'
        )->withTimestamps();
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
