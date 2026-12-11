<?php

namespace App\Services;

use App\Models\BusinessNeed;
use App\Models\BusinessProfile;
use App\Models\Service;
use App\Models\User;
use App\Notifications\BusinessRecommendationNotification;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class BusinessServiceRecommender
{
    /**
     * @return Collection<int, array{service: Service, reasons: list<string>}>
     */
    public function recommendations(BusinessProfile $profile, array $filters = []): Collection
    {
        $profile->loadMissing('user');
        $openNeeds = $profile->businessNeeds()->where('status', 'open')->get();
        /** @var EloquentCollection<int, Service> $services */
        $services = Service::query()
            ->where('status', Service::STATUS_ACTIVE)
            ->whereHas('agency', fn ($query) => $query->where('is_active', true))
            ->with(['agency', 'eligibilityRequirements'])
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->when($filters['agency_id'] ?? null, fn ($query, int $agencyId) => $query->where('agency_id', $agencyId))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();

        return $services
            ->map(function (Service $service) use ($profile, $openNeeds): ?array {
                $profileReasons = $this->matchingEligibilityReasons($service, $profile);
                if ($profileReasons === null) {
                    return null;
                }

                $needReasons = $this->matchingNeedReasons($service, $openNeeds);
                if ($service->eligibilityRequirements->isEmpty() && $needReasons === []) {
                    return null;
                }

                $reasons = array_values(array_unique(array_merge($profileReasons, $needReasons)));
                if ($reasons === []) {
                    $reasons[] = 'Your business meets this program\'s listed eligibility criteria.';
                }

                return ['service' => $service, 'reasons' => $reasons];
            })
            ->filter()
            ->values();
    }

    /**
     * @return list<int>
     */
    public function recommendedIds(BusinessProfile $profile): array
    {
        return $this->recommendations($profile)
            ->map(static fn (array $recommendation): int => (int) $recommendation['service']->id)
            ->all();
    }

    /**
     * @param  list<int>  $previousServiceIds
     */
    public function notifyNewRecommendations(User $user, BusinessProfile $profile, array $previousServiceIds = []): void
    {
        foreach ($this->recommendations($profile) as $recommendation) {
            $service = $recommendation['service'];
            if (\in_array($service->id, $previousServiceIds, true)) {
                continue;
            }

            $user->notify(new BusinessRecommendationNotification(
                $service->id,
                $service->name,
                $service->agency->name,
            ));
        }
    }

    /**
     * @return list<string>|null Null means the service does not match the profile criteria.
     */
    private function matchingEligibilityReasons(Service $service, BusinessProfile $profile): ?array
    {
        if ($service->eligibilityRequirements->isEmpty()) {
            return [];
        }

        foreach ($service->eligibilityRequirements as $requirement) {
            $criteria = $requirement->criteria ?? [];
            $reasons = [];
            $matches = true;

            if (filled($criteria['business_size'] ?? null)) {
                $expected = $this->normalized((string) $criteria['business_size']);
                $expected = explode(' ', preg_replace('/\s+enterprise$/', '', $expected))[0] ?? $expected;
                $actual = $this->normalized($profile->enterpriseSize());
                $actual = explode(' ', $actual)[0] ?? $actual;
                if ($actual !== $expected) {
                    $matches = false;
                } else {
                    $reasons[] = 'Matches your business size ('.$profile->enterpriseSize().').';
                }
            }

            if (filled($criteria['sector'] ?? null)) {
                $sector = $profile->business_activity === 'Other'
                    ? (string) ($profile->business_activity_other ?: 'Other')
                    : (string) $profile->business_activity;
                if (! $this->textMatches((string) $criteria['sector'], $sector)) {
                    $matches = false;
                } else {
                    $reasons[] = 'Matches your sector ('.$sector.').';
                }
            }

            if (filled($criteria['location'] ?? null)) {
                $location = implode(' ', array_filter([
                    $profile->user?->barangay,
                    $profile->user?->municipality,
                    $profile->user?->province,
                ]));
                if (! $this->textMatches((string) $criteria['location'], $location)) {
                    $matches = false;
                } else {
                    $locality = $profile->user?->municipality ?: $profile->user?->province ?: 'your area';
                    $reasons[] = 'Available in your location ('.$locality.').';
                }
            }

            $years = max(0, now()->year - (int) $profile->established_year);
            if (isset($criteria['min_years']) && $years < (int) $criteria['min_years']) {
                $matches = false;
            } elseif (isset($criteria['min_years'])) {
                $reasons[] = 'Meets the minimum years in operation.';
            }
            if (isset($criteria['max_years']) && $years > (int) $criteria['max_years']) {
                $matches = false;
            } elseif (isset($criteria['max_years'])) {
                $reasons[] = 'Within the program\'s maximum years in operation.';
            }

            if ($matches && $reasons !== []) {
                return $reasons;
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, BusinessNeed>  $openNeeds
     * @return list<string>
     */
    private function matchingNeedReasons(Service $service, Collection $openNeeds): array
    {
        $serviceCategory = $this->normalized($service->category);

        foreach ($openNeeds as $need) {
            $needCategory = match ($need->category) {
                'technical_assistance' => ['technical', 'technical assistance'],
                'marketing' => ['marketing', 'market access'],
                'permits_compliance' => ['permits', 'compliance'],
                default => [$this->normalized($need->category)],
            };
            foreach ($needCategory as $category) {
                if ($this->textMatches($category, $serviceCategory)) {
                    return ['Addresses your open need for '.str_replace('_', ' ', $need->category).'.'];
                }
            }
        }

        return [];
    }

    private function textMatches(string $expected, string $actual): bool
    {
        $expected = $this->normalized($expected);
        $actual = $this->normalized($actual);

        return $expected !== ''
            && $actual !== ''
            && ($expected === $actual || str_contains($actual, $expected) || str_contains($expected, $actual));
    }

    private function normalized(string $value): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/i', ' ', mb_strtolower($value)));
    }
}
