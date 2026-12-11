<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\AssistanceRecord;
use App\Models\BusinessProfile;
use App\Models\Referral;
use App\Models\Service;
use App\Models\User;
use App\Services\BusinessServiceRecommender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BusinessPortalController extends Controller
{
    public function profile(Request $request): View
    {
        return view('business-profile.show', [
            'profile' => $this->userProfile($request)->load([
                'documentVerifications' => static fn ($query) => $query
                    ->where('is_current', true)
                    ->orderBy('created_at'),
            ]),
        ]);
    }

    public function agencySupport(Request $request): View
    {
        $profile = $this->userProfile($request)->load('usedAgencies');
        $usedAgencyIds = $profile->usedAgencies->pluck('id');

        return view('business-support.agencies', [
            'profile' => $profile,
            'agencyUsageOptions' => Agency::query()
                ->where(static fn ($query) => $query->where('is_active', true)->orWhereIn('id', $usedAgencyIds))
                ->orderBy('name')
                ->get(),
            'agencies' => Agency::query()
                ->where('is_active', true)
                ->orderBy('display_order')
                ->orderBy('name')
                ->get()
                ->groupBy('category'),
        ]);
    }

    public function recommendations(Request $request, BusinessServiceRecommender $recommender): View
    {
        $profile = $this->userProfile($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'agency_id' => ['nullable', 'integer', 'exists:agencies,id'],
        ]);

        return view('business-support.recommendations', [
            'profile' => $profile,
            'filters' => $filters,
            'recommendations' => $recommender->recommendations($profile, $filters),
            'categories' => Service::query()
                ->where('status', Service::STATUS_ACTIVE)
                ->whereHas('agency', fn ($query) => $query->where('is_active', true))
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
            'agencies' => Agency::query()
                ->where('is_active', true)
                ->whereHas('services', fn ($query) => $query->where('status', Service::STATUS_ACTIVE))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function service(Request $request, int $service, BusinessServiceRecommender $recommender): View
    {
        $profile = $this->userProfile($request);
        $service = $this->activeService($service);
        $recommendation = $recommender->recommendations($profile)
            ->first(fn (array $item): bool => (int) $item['service']->id === $service->id);

        return view('business-support.service', [
            'profile' => $profile,
            'service' => $service,
            'reasons' => $recommendation['reasons'] ?? ['Review the eligibility criteria with the agency to confirm fit.'],
        ]);
    }

    public function requestReferral(Request $request, int $service): RedirectResponse
    {
        $profile = $this->userProfile($request);
        $service = $this->activeService($service);
        $activeStatuses = array_diff(Referral::STATUSES, ['completed', 'rejected', 'referred_back']);
        if ($profile->referrals()->where('service_id', $service->id)->whereIn('status', $activeStatuses)->exists()) {
            return back()->withErrors([
                'service' => 'You already have an active referral for this program.',
            ]);
        }

        $referral = Referral::query()->create([
            'msme_id' => $profile->id,
            'service_id' => $service->id,
            'agency_id' => $service->agency_id,
            'referred_by_user_id' => $request->user()->id,
            'referring_party' => $request->user()->business_name ?: $request->user()->name,
            'status' => 'received',
        ]);

        return redirect()->route('business-support.referral', $referral)->with('status', 'Your referral request was sent to '.$service->agency->name.'.');
    }

    public function referrals(Request $request): View
    {
        $profile = $this->userProfile($request);
        $filters = $request->validate([
            'status' => ['nullable', 'in:'.implode(',', Referral::STATUSES)],
        ]);

        return view('business-support.referrals.index', [
            'profile' => $profile,
            'referrals' => $profile->referrals()
                ->with(['service', 'agency'])
                ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'statuses' => Referral::STATUSES,
            'filters' => $filters,
        ]);
    }

    public function referral(Request $request, int $referral): View
    {
        $profile = $this->userProfile($request);
        $referral = Referral::query()->findOrFail($referral);
        abort_unless((int) $referral->msme_id === (int) $profile->id, 403);
        $referral->load(['service', 'agency', 'statusLogs.user']);

        return view('business-support.referrals.show', [
            'profile' => $profile,
            'referral' => $referral,
        ]);
    }

    public function assistance(Request $request): View
    {
        $profile = $this->userProfile($request);
        $filters = $request->validate([
            'type' => ['nullable', 'in:'.implode(',', AssistanceRecord::TYPES)],
            'agency_id' => ['nullable', 'integer', 'exists:agencies,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $query = AssistanceRecord::query()
            ->where('msme_id', $profile->id)
            ->with(['service', 'agency'])
            ->when($filters['type'] ?? null, fn ($builder, string $type) => $builder->where('type', $type))
            ->when($filters['agency_id'] ?? null, fn ($builder, int $agencyId) => $builder->where('agency_id', $agencyId))
            ->when($filters['date_from'] ?? null, fn ($builder, string $date) => $builder->whereDate('provided_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($builder, string $date) => $builder->whereDate('provided_at', '<=', $date));

        return view('business-support.assistance.index', [
            'profile' => $profile,
            'records' => (clone $query)->latest('provided_at')->paginate(15)->withQueryString(),
            'summary' => (clone $query)
                ->selectRaw('type, COUNT(*) as total, COALESCE(SUM(amount_value), 0) as total_value')
                ->groupBy('type')
                ->orderBy('type')
                ->get(),
            'types' => AssistanceRecord::TYPES,
            'agencies' => Agency::query()
                ->whereIn('id', AssistanceRecord::query()->where('msme_id', $profile->id)->select('agency_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function assistanceDetail(Request $request, int $record): View
    {
        $profile = $this->userProfile($request);
        $record = AssistanceRecord::query()->findOrFail($record);
        abort_unless((int) $record->msme_id === (int) $profile->id, 403);
        $record->load(['agency', 'service', 'referral']);

        return view('business-support.assistance.show', [
            'profile' => $profile,
            'record' => $record,
        ]);
    }

    public function assistanceDocument(Request $request, int $record, int $document): BinaryFileResponse
    {
        $profile = $this->userProfile($request);
        $record = AssistanceRecord::query()->findOrFail($record);
        abort_unless((int) $record->msme_id === (int) $profile->id, 403);

        $path = $record->documents[$document] ?? null;
        $prefix = "agency-assistance/{$record->agency_id}/{$record->id}/";
        abort_unless(\is_string($path) && str_starts_with($path, $prefix), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->download(Storage::disk('local')->path($path), basename($path));
    }

    public function reports(Request $request): View
    {
        return view('business-support.reports', [
            'profile' => $this->userProfile($request),
        ]);
    }

    private function userProfile(Request $request): BusinessProfile
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'user', 404);

        return $user->businessProfile()->firstOrFail();
    }

    private function activeService(int $serviceId): Service
    {
        return Service::query()
            ->with(['agency', 'eligibilityRequirements'])
            ->where('status', Service::STATUS_ACTIVE)
            ->whereHas('agency', fn ($query) => $query->where('is_active', true))
            ->findOrFail($serviceId);
    }
}
