<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\BusinessPortalNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function create(): View
    {
        return view('admin.notifications.create', [
            'recipientCount' => User::query()
                ->where('role', 'user')
                ->whereHas('businessProfile')
                ->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $recipients = User::query()
            ->where('role', 'user')
            ->whereHas('businessProfile')
            ->get();

        Notification::send($recipients, new BusinessPortalNotification(
            $validated['title'],
            $validated['message'],
            'admin',
            'MSME Portal Administrator',
            'dashboard',
            (string) Str::uuid(),
        ));

        return redirect()
            ->route('admin.notifications.create')
            ->with('status', 'Notification sent to '.$recipients->count().' business owners.');
    }
}
