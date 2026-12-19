<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class InAppAlert extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $eventKey,
        private readonly string $title,
        private readonly string $message,
        private readonly ?string $actionUrl = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return array_filter([
            'event_key' => $this->eventKey,
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
        ], static fn ($value) => $value !== null);
    }
}
