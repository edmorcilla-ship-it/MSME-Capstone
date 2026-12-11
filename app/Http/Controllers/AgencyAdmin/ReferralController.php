<?php

namespace App\Http\Controllers\AgencyAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Referral;
use App\Models\ReferralStatusLog;
use App\Models\Service;
use App\Models\User;
use App\Notifications\AgencyReferralNotification;
use App\Notifications\BusinessReferralStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function index(Request $request): View
    {
        $agencyId = (int) $request->user()->agency_id;
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:'.implode(',', Referral::STATUSES)],
            'service_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        if (! empty($filters['service_id'])) {
            $this->ownedService($agencyId, (int) $filters['service_id']);
        }

        $referrals = Referral::query()
            ->where('agency_id', $agencyId)
            ->with(['msme.user', 'service'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->whereHas('msme', fn ($query) => $query
                    ->where('business_type', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('business_name', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")));
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['service_id'] ?? null, fn ($query, int $serviceId) => $query->where('service_id', $serviceId))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('agency-admin.referrals.index', [
            'referrals' => $referrals,
            'services' => Service::query()->where('agency_id', $agencyId)->orderBy('name')->get(['id', 'name']),
            'statuses' => Referral::STATUSES,
        ]);
    }

    public function show(Request $request, int $referral): View
    {
        $referral = $this->ownedReferral($request, $referral)->load([
            'msme.user',
            'service',
            'referredBy',
            'statusLogs.user',
            'assistanceRecords.service',
        ]);

        return view('agency-admin.referrals.show', [
            'referral' => $referral,
            'statuses' => Referral::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, int $referral): RedirectResponse
    {
        $referral = $this->ownedReferral($request, $referral);
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', Referral::STATUSES)],
            'remark' => ['nullable', 'required_if:status,rejected,referred_back', 'string', 'max:3000'],
        ]);
        $previousStatus = $referral->status;
        $newStatus = $validated['status'];
        $agencyId = (int) $request->user()->agency_id;
        $userId = (int) $request->user()->id;

        DB::transaction(function () use ($referral, $validated, $previousStatus, $newStatus, $agencyId, $userId): void {
            $referral->update([
                'status' => $newStatus,
                'remark' => $validated['remark'] ?? null,
            ]);

            if ($previousStatus !== $newStatus) {
                ReferralStatusLog::query()->create([
                    'referral_id' => $referral->id,
                    'agency_id' => $agencyId,
                    'user_id' => $userId,
                    'from_status' => $previousStatus,
                    'to_status' => $newStatus,
                    'remark' => $validated['remark'] ?? null,
                ]);
            }

            AuditLog::query()->create([
                'agency_id' => $agencyId,
                'user_id' => $userId,
                'entity_type' => Referral::class,
                'entity_id' => $referral->id,
                'action' => $previousStatus === $newStatus ? 'referral.remark_updated' : 'referral.status_changed',
                'changes' => [
                    'from_status' => $previousStatus,
                    'to_status' => $newStatus,
                    'remark' => $validated['remark'] ?? null,
                ],
            ]);

            if ($previousStatus !== $newStatus) {
                User::query()
                    ->where('role', 'agency')
                    ->where('agency_id', $agencyId)
                    ->whereNotNull('agency_approved_at')
                    ->whereNull('agency_rejected_at')
                    ->whereHas('agency', fn ($query) => $query->where('is_active', true))
                    ->get()
                    ->each(fn (User $admin) => $admin->notify(new AgencyReferralNotification(
                        'Referral status updated',
                        'A referral status changed to '.str_replace('_', ' ', $newStatus).'.',
                        $referral->id,
                    )));

                $owner = $referral->msme()->with('user')->firstOrFail()->user;
                $owner->notify(new BusinessReferralStatusNotification(
                    $referral->id,
                    $newStatus,
                    $referral->agency()->value('name'),
                ));
            }
        });

        return back()->with('status', 'Referral updated.');
    }

    private function ownedReferral(Request $request, int $referralId): Referral
    {
        $referral = Referral::query()->findOrFail($referralId);
        abort_unless((int) $referral->agency_id === (int) $request->user()->agency_id, 403);

        return $referral;
    }

    private function ownedService(int $agencyId, int $serviceId): Service
    {
        $service = Service::query()->findOrFail($serviceId);
        abort_unless((int) $service->agency_id === $agencyId, 403);

        return $service;
    }
}
