<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AgencyAccountController extends Controller
{
    public function index(): View
    {
        return view('admin.agency-accounts.index', [
            'accounts' => User::query()
                ->with('agency')
                ->where('role', 'agency')
                ->orderByRaw('CASE WHEN agency_approved_at IS NULL AND agency_rejected_at IS NULL THEN 0 ELSE 1 END')
                ->orderByDesc('created_at')
                ->paginate(20),
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        $this->ensureAgencyAccount($user);

        if ($user->agency === null || ! $user->agency->is_active) {
            return back()->withErrors([
                'agency' => 'This account cannot be approved because its agency is unavailable or inactive.',
            ]);
        }

        $user->forceFill([
            'agency_approved_at' => now(),
            'agency_rejected_at' => null,
        ])->save();

        return back()->with('status', $user->name.' can now access the agency management portal.');
    }

    public function reject(User $user): RedirectResponse
    {
        $this->ensureAgencyAccount($user);

        $user->forceFill([
            'agency_approved_at' => null,
            'agency_rejected_at' => now(),
        ])->save();

        return back()->with('status', $user->name.' agency account was rejected.');
    }

    private function ensureAgencyAccount(User $user): void
    {
        abort_unless($user->isAgency(), 404);
    }
}
