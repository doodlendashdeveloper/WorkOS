<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WorkNotification extends Notification
{
    use Queueable;

    public function __construct(
        private string $notificationTitle,
        private string $notificationBody,
        private ?string $href = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->notificationTitle,
            'detail' => $this->notificationBody,
            'href' => $this->href,
        ];
    }
}
