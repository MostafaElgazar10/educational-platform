<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AdminEventNotification extends Notification
{
    public function __construct(
        private readonly string $eventType,
        private readonly string $title,
        private readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => $this->eventType,
            'title' => $this->title,
            'message' => $this->message,
        ];
    }
}
