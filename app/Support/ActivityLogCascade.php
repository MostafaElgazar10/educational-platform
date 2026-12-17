<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

final class ActivityLogCascade
{
    public static function isSoftDeleting(Model $model): bool
    {
        return method_exists($model, 'isForceDeleting')
            && ! $model->isForceDeleting();
    }

    public static function recordDeleted(
        Model $subject,
        string $logName,
        array $oldValues,
        string $description,
    ): void {
        activity($logName)
            ->event('deleted')
            ->performedOn($subject)
            ->withChanges(['old' => $oldValues])
            ->log($description);
    }

    public static function recordUpdated(
        Model $subject,
        string $logName,
        array $oldValues,
        array $newValues,
        string $description,
    ): void {
        activity($logName)
            ->event('updated')
            ->performedOn($subject)
            ->withChanges([
                'attributes' => $newValues,
                'old' => $oldValues,
            ])
            ->log($description);
    }
}
