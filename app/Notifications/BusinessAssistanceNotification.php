<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BusinessAssistanceNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $assistanceId,
        public string $serviceName,
        public string $agencyName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Assistance was recorded for your business',
            'message' => "{$this->agencyName} recorded assistance for {$this->serviceName}.",
            'source_type' => 'agency',
            'source_name' => $this->agencyName,
            'destination' => 'business-support.assistance-detail',
            'event' => 'assistance_recorded',
            'assistance_id' => $this->assistanceId,
        ];
    }
}
