<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OwnerNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->businessOwner($request);

        return view('notifications.index', [
            'profile' => $user->businessProfile,
            'notifications' => $user->notifications()->latest()->paginate(20),
        ]);
    }

    public function open(Request $request, string $notificationId): RedirectResponse
    {
        $user = $this->businessOwner($request);
        $notification = $user->notifications()->findOrFail($notificationId);
        $notification->markAsRead();

        $data = $notification->getAttribute('data');
        $destination = \is_array($data) ? ($data['destination'] ?? 'dashboard') : 'dashboard';

        if ($destination === 'business-support.agencies') {
            return redirect()->route('business-support.agencies');
        }

        if ($destination === 'business-support.service' && is_numeric($data['service_id'] ?? null)) {
            return redirect()->route('business-support.service', (int) $data['service_id']);
        }

        if ($destination === 'business-support.referral' && is_numeric($data['referral_id'] ?? null)) {
            return redirect()->route('business-support.referral', (int) $data['referral_id']);
        }

        if ($destination === 'business-support.assistance-detail' && is_numeric($data['assistance_id'] ?? null)) {
            return redirect()->route('business-support.assistance-detail', (int) $data['assistance_id']);
        }

        return redirect()->route('dashboard');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->businessOwner($request)
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }

    private function businessOwner(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'user', 404);

        return $user;
    }
}
