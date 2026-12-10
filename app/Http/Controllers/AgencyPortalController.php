<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\BusinessPortalNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgencyPortalController extends Controller
{
    public function index(Request $request): View
    {
        $agency = $request->user()->agency;
        abort_unless($agency !== null && $agency->is_active, 403);

        return view('agency.dashboard', [
            'agency' => $agency,
            'recipients' => User::query()
                ->where('role', 'user')
                ->orderByRaw('COALESCE(business_name, name)')
                ->get(['id', 'name', 'business_name', 'municipality']),
        ]);
    }

    public function storeNotification(Request $request): RedirectResponse
    {
        $agencyUser = $request->user();
        $agency = $agencyUser->agency;
        abort_unless($agency !== null && $agency->is_active, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
            'message_type' => ['sometimes', Rule::in(['notification', 'announcement'])],
            'recipient_mode' => ['sometimes', Rule::in(['all', 'selected'])],
            'user_ids' => ['required_if:recipient_mode,selected', 'array', 'min:1'],
            'user_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('role', 'user'),
            ],
        ]);

        $recipientMode = $validated['recipient_mode'] ?? 'all';
        $recipients = User::query()->where('role', 'user');

        if ($recipientMode === 'selected') {
            $recipients->whereIn('id', $validated['user_ids']);
        }

        $recipients = $recipients->get();

        Notification::send($recipients, new BusinessPortalNotification(
            $validated['title'],
            $validated['message'],
            'agency',
            $agency->name,
            'business-support.agencies',
            null,
            $validated['message_type'] ?? 'notification',
        ));

        return back()->with('status', 'Your message was sent to '.$recipients->count().' user accounts.');
    }
}
