<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user instanceof User && $user->isAgency()) {
            abort_unless($user->isApprovedAgency(), 403);

            return redirect()->route('agency.dashboard');
        }

        $profile = $user->businessProfile;

        if (! $user->isAdmin() && $profile === null) {
            return redirect()->route('business-profile.create');
        }

        $profile?->load('usedAgencies');

        return view('dashboard', [
            'profile' => $profile,
            'agencies' => Agency::query()
                ->where('is_active', true)
                ->orderBy('display_order')
                ->orderBy('name')
                ->get()
                ->groupBy('category'),
            'adminReport' => $user->isAdmin() ? $this->adminReport() : null,
            'recentNotifications' => $user->role === 'user'
                ? $user->notifications()->latest()->limit(5)->get()
                : collect(),
            'adminActivities' => $user->isAdmin() ? $this->recentAdminActivities() : collect(),
        ]);
    }

    private function recentAdminActivities(): Collection
    {
        $activities = collect();

        $newProfiles = BusinessProfile::query()
            ->with('user:id,name,business_name')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['id', 'user_id', 'created_at']);

        foreach ($newProfiles as $profile) {
            $activities->push($this->activityEntry(
                'MSME registered',
                $profile->user?->business_name ?: $profile->user?->name ?: 'Business profile',
                $profile->created_at,
                1,
            ));
        }

        $updatedProfiles = BusinessProfile::query()
            ->with('user:id,name,business_name')
            ->whereColumn('updated_at', '>', 'created_at')
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get(['id', 'user_id', 'created_at', 'updated_at']);

        foreach ($updatedProfiles as $profile) {
            $activities->push($this->activityEntry(
                'Business profile updated',
                $profile->user?->business_name ?: $profile->user?->name ?: 'Business profile',
                $profile->updated_at,
                2,
            ));
        }

        $newAgencies = Agency::query()
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['id', 'name', 'created_at']);

        foreach ($newAgencies as $agency) {
            $activities->push($this->activityEntry(
                'Agency service added',
                (string) $agency->getAttribute('name'),
                Carbon::parse((string) $agency->getAttribute('created_at')),
                1,
            ));
        }

        $updatedAgencies = Agency::query()
            ->whereColumn('updated_at', '>', 'created_at')
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get(['id', 'name', 'created_at', 'updated_at']);

        foreach ($updatedAgencies as $agency) {
            $activities->push($this->activityEntry(
                'Agency listing updated',
                (string) $agency->getAttribute('name'),
                Carbon::parse((string) $agency->getAttribute('updated_at')),
                2,
            ));
        }

        $reportedUsage = DB::table('business_profile_agency_usage as profile_usage')
            ->join('business_profiles', 'business_profiles.id', '=', 'profile_usage.business_profile_id')
            ->join('users', 'users.id', '=', 'business_profiles.user_id')
            ->join('agencies', 'agencies.id', '=', 'profile_usage.agency_id')
            ->orderByDesc('profile_usage.created_at')
            ->limit(5)
            ->get([
                'profile_usage.created_at',
                'users.name as owner_name',
                'users.business_name',
                'agencies.name as agency_name',
            ]);

        foreach ($reportedUsage as $usage) {
            $businessName = $usage->business_name ?: $usage->owner_name;
            $activities->push($this->activityEntry(
                'Assistance record added',
                $usage->agency_name.' · '.$businessName,
                Carbon::parse($usage->created_at),
                3,
            ));
        }

        return $activities
            ->sortByDesc('timestamp')
            ->take(5)
            ->values()
            ->map(static function (array $activity): array {
                unset($activity['timestamp']);

                return $activity;
            });
    }

    private function activityEntry(string $activity, string $record, Carbon $occurredAt, int $priority): array
    {
        return [
            'date' => $occurredAt->format('M d, Y'),
            'time' => $occurredAt->format('g:i A'),
            'activity' => $activity,
            'record' => $record,
            'timestamp' => $occurredAt->getTimestamp() * 10 + $priority,
        ];
    }

    private function adminReport(): array
    {
        $profiles = BusinessProfile::query()
            ->with('user:id,municipality')
            ->get(['id', 'user_id', 'business_type', 'main_market', 'key_challenges', 'production_inputs', 'total_assets']);
        $municipalityValues = [];
        $enterpriseSizeValues = [];
        $challengeValues = [];
        $productionInputValues = [];

        foreach ($profiles as $profile) {
            $municipalityValues[] = $profile->user?->municipality ?: 'Not specified';
            $enterpriseSizeValues[] = $profile->enterpriseSize();
            $challengeValues = array_merge($challengeValues, array_unique($profile->key_challenges ?? []));
            $productionInputValues = array_merge($productionInputValues, array_unique($profile->production_inputs ?? []));
        }

        $municipalities = $this->rankedCounts($municipalityValues);
        $locatedMunicipalityValues = array_filter(
            $municipalityValues,
            static fn (string $municipality): bool => $municipality !== 'Not specified',
        );
        $locatedBusinessCount = \count($locatedMunicipalityValues);
        $locatedMunicipalityCount = \count(array_unique($locatedMunicipalityValues));
        $municipalityMap = json_decode(
            file_get_contents(resource_path('data/tarlac-municipality-map.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $reportedAssistanceCount = BusinessProfile::query()
            ->whereHas('usedAgencies')
            ->count();
        $agencies = Agency::query()
            ->whereHas('businessProfiles')
            ->withCount('businessProfiles')
            ->orderByDesc('business_profiles_count')
            ->orderBy('name')
            ->get();

        return [
            'businessCount' => $profiles->count(),
            'municipalityCount' => $locatedMunicipalityCount,
            'locatedBusinessCount' => $locatedBusinessCount,
            'municipalities' => $municipalities,
            'municipalityCounts' => array_count_values($locatedMunicipalityValues),
            'municipalityMap' => $municipalityMap,
            'reportedAssistanceCount' => $reportedAssistanceCount,
            'noReportedAssistanceCount' => $profiles->count() - $reportedAssistanceCount,
            'enterpriseSizes' => $this->rankedCounts($enterpriseSizeValues),
            'businessTypes' => $this->rankedCounts($profiles->pluck('business_type')),
            'markets' => $this->rankedCounts($profiles->pluck('main_market')),
            'challenges' => $this->rankedCounts($challengeValues),
            'productionInputs' => $this->rankedCounts($productionInputValues),
            'activeAgencyCount' => Agency::query()->where('is_active', true)->count(),
            'reportedAgencyUses' => $agencies->sum('business_profiles_count'),
            'agencies' => $agencies,
        ];
    }

    private function rankedCounts(iterable $values): Collection
    {
        return collect($values)
            ->filter(static fn ($value): bool => \is_string($value) && trim($value) !== '')
            ->countBy()
            ->map(static fn (int $count, string $label): array => [
                'label' => $label,
                'count' => $count,
            ])
            ->sort(static fn (array $first, array $second): int => ($second['count'] <=> $first['count']) ?: strcasecmp($first['label'], $second['label'])
            )
            ->values();
    }
}
