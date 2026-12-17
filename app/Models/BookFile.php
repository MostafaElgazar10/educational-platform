<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class BookFile extends Model
{
    use LogsActivity;

    protected $fillable = [
        'book_id',
        'file_name',
        'file_path',
        'file_type',
        'file_size',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('books')
            ->logOnly(['book_id', 'file_type', 'file_size'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
