<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\BusinessPortalNotification;
use Illuminate\Support\Facades\DB;

class AdminAnnouncementBackfill
{
    public function sendTo(User $recipient): void
    {
        $announcements = [];

        DB::table('notifications')
            ->where('notifiable_type', $recipient->getMorphClass())
            ->where('type', BusinessPortalNotification::class)
            ->where('data->source_type', 'admin')
            ->orderBy('id')
            ->chunkById(500, function ($notifications) use (&$announcements): void {
                foreach ($notifications as $notification) {
                    $data = json_decode($notification->data, true, 512, JSON_THROW_ON_ERROR);
                    $announcementId = \is_string($data['announcement_id'] ?? null)
                        ? $data['announcement_id']
                        : $this->legacyAnnouncementId($data, (string) $notification->created_at);

                    if (
                        ! isset($announcements[$announcementId])
                        || $notification->created_at < $announcements[$announcementId]['created_at']
                    ) {
                        $announcements[$announcementId] = [
                            'id' => $announcementId,
                            'title' => $data['title'],
                            'message' => $data['message'],
                            'source_name' => $data['source_name'],
                            'destination' => $data['destination'],
                            'created_at' => $notification->created_at,
                        ];
                    }
                }
            }, 'id');

        uasort($announcements, fn (array $left, array $right): int => strcmp($left['created_at'], $right['created_at']));

        foreach ($announcements as $announcement) {
            $recipient->notify(new BusinessPortalNotification(
                $announcement['title'],
                $announcement['message'],
                'admin',
                $announcement['source_name'],
                $announcement['destination'],
                $announcement['id'],
            ));
        }
    }

    /**
     * Legacy notifications were stored once per recipient without a shared event ID.
     */
    private function legacyAnnouncementId(array $data, string $createdAt): string
    {
        $fingerprint = implode("\0", [
            $data['title'],
            $data['message'],
            $data['source_name'],
            $data['destination'],
            substr($createdAt, 0, 16),
        ]);

        return 'legacy-'.hash('sha256', $fingerprint);
    }
}
