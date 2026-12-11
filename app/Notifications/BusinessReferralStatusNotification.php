<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BusinessReferralStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $referralId,
        public string $status,
        public string $agencyName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Your referral status was updated',
            'message' => "{$this->agencyName} updated your referral to ".str_replace('_', ' ', $this->status).'.',
            'source_type' => 'agency',
            'source_name' => $this->agencyName,
            'destination' => 'business-support.referral',
            'event' => 'referral_status',
            'referral_id' => $this->referralId,
        ];
    }
}
