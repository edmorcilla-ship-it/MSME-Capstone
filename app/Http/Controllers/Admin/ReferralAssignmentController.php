<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MSME;
use App\Models\Referral;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReferralAssignmentController extends Controller
{
    public function create(): View
    {
        return view('admin.referrals.create', [
            'msmes' => MSME::query()->with('user')->orderByDesc('created_at')->get(),
            'services' => Service::query()
                ->where('status', Service::STATUS_ACTIVE)
                ->whereHas('agency', fn ($query) => $query->where('is_active', true))
                ->with('agency')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'msme_id' => ['required', 'integer', 'exists:business_profiles,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'referring_party' => ['nullable', 'string', 'max:255'],
            'remark' => ['nullable', 'string', 'max:3000'],
        ]);
        $service = Service::query()->findOrFail($validated['service_id']);
        abort_unless(
            $service->status === Service::STATUS_ACTIVE && $service->agency->is_active,
            422,
            'The selected service or agency is inactive.'
        );
        $msme = MSME::query()->findOrFail($validated['msme_id']);

        Referral::query()->create([
            'msme_id' => $msme->id,
            'service_id' => $service->id,
            'agency_id' => $service->agency_id,
            'referred_by_user_id' => $request->user()->id,
            'referring_party' => $validated['referring_party'] ?? $request->user()->name,
            'status' => 'received',
            'remark' => $validated['remark'] ?? null,
        ]);

        return redirect()->route('admin.agency-accounts.index')->with('status', 'Referral assigned to '.$service->agency->name.'.');
    }
}
