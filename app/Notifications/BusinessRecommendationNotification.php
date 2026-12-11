<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BusinessRecommendationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $serviceId,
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
            'title' => 'A new program matches your business',
            'message' => "{$this->serviceName} from {$this->agencyName} may fit your profile or open needs.",
            'source_type' => 'agency',
            'source_name' => $this->agencyName,
            'destination' => 'business-support.service',
            'event' => 'recommended_service',
            'service_id' => $this->serviceId,
        ];
    }
}
