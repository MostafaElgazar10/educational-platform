<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AdminEventNotification;
use Illuminate\Support\Facades\DB;

class AdminNotificationService
{
    public static function sendToActiveAdmins(
        string $eventType,
        string $title,
        string $message,
    ): void {
        DB::afterCommit(static function () use ($eventType, $title, $message): void {
            User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->each(static function (User $admin) use ($eventType, $title, $message): void {
                    $admin->notify(new AdminEventNotification($eventType, $title, $message));
                });
        });
    }
}
