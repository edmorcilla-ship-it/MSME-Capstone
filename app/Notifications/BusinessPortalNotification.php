<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BusinessPortalNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public string $sourceType,
        public string $sourceName,
        public string $destination = 'dashboard',
        public ?string $announcementId = null,
        public string $messageType = 'notification',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $data = [
            'title' => $this->title,
            'message' => $this->message,
            'source_type' => $this->sourceType,
            'source_name' => $this->sourceName,
            'destination' => $this->destination,
            'message_type' => $this->messageType,
        ];

        if ($this->announcementId !== null) {
            $data['announcement_id'] = $this->announcementId;
        }

        return $data;
    }
}
