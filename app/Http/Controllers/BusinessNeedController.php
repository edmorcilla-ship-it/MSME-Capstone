<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BusinessNeed;
use App\Models\BusinessProfile;
use App\Services\BusinessServiceRecommender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessNeedController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $this->profile($request);
        $filters = $request->validate([
            'status' => ['nullable', 'in:'.implode(',', BusinessNeed::STATUSES)],
            'category' => ['nullable', 'in:'.implode(',', BusinessNeed::CATEGORIES)],
        ]);

        return view('business-needs.index', [
            'profile' => $profile,
            'needs' => $profile->businessNeeds()
                ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'categories' => BusinessNeed::CATEGORIES,
            'statuses' => BusinessNeed::STATUSES,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        return view('business-needs.form', [
            'profile' => $this->profile($request),
            'need' => new BusinessNeed,
            'categories' => BusinessNeed::CATEGORIES,
            'priorities' => BusinessNeed::PRIORITIES,
            'statuses' => BusinessNeed::STATUSES,
        ]);
    }

    public function store(Request $request, BusinessServiceRecommender $recommender): RedirectResponse
    {
        $profile = $this->profile($request);
        $previousRecommendations = $recommender->recommendedIds($profile);
        $validated = $this->validated($request, false);
        $need = $profile->businessNeeds()->create($validated + ['status' => 'open']);

        $this->audit($request, $need, 'msme.need_created', [
            'after' => $need->only(['category', 'description', 'priority', 'preferred_timeline', 'status']),
        ]);
        $recommender->notifyNewRecommendations($request->user(), $profile, $previousRecommendations);

        return redirect()->route('business-needs.show', $need)->with('status', 'Your business need was submitted.');
    }

    public function show(Request $request, int $need): View
    {
        return view('business-needs.show', [
            'profile' => $this->profile($request),
            'need' => $this->ownedNeed($request, $need),
        ]);
    }

    public function edit(Request $request, int $need): View
    {
        return view('business-needs.form', [
            'profile' => $this->profile($request),
            'need' => $this->ownedNeed($request, $need),
            'categories' => BusinessNeed::CATEGORIES,
            'priorities' => BusinessNeed::PRIORITIES,
            'statuses' => BusinessNeed::STATUSES,
        ]);
    }

    public function update(Request $request, int $need, BusinessServiceRecommender $recommender): RedirectResponse
    {
        $profile = $this->profile($request);
        $need = $this->ownedNeed($request, $need);
        $previousRecommendations = $recommender->recommendedIds($profile);
        $before = $need->only(['category', 'description', 'priority', 'preferred_timeline', 'status']);
        $need->update($this->validated($request, true));

        $this->audit($request, $need, 'msme.need_updated', [
            'before' => $before,
            'after' => $need->fresh()->only(array_keys($before)),
        ]);
        $recommender->notifyNewRecommendations($request->user(), $profile, $previousRecommendations);

        return redirect()->route('business-needs.show', $need)->with('status', 'Your business need was updated.');
    }

    private function profile(Request $request): BusinessProfile
    {
        return $request->user()->businessProfile()->firstOrFail();
    }

    private function ownedNeed(Request $request, int $needId): BusinessNeed
    {
        $need = BusinessNeed::query()->findOrFail($needId);
        abort_unless((int) $need->msme_id === (int) $this->profile($request)->id, 403);

        return $need;
    }

    private function validated(Request $request, bool $updating): array
    {
        $rules = [
            'category' => ['required', 'in:'.implode(',', BusinessNeed::CATEGORIES)],
            'description' => ['required', 'string', 'max:3000'],
            'priority' => ['required', 'in:'.implode(',', BusinessNeed::PRIORITIES)],
            'preferred_timeline' => ['nullable', 'string', 'max:100'],
        ];
        if ($updating) {
            $rules['status'] = ['required', 'in:'.implode(',', BusinessNeed::STATUSES)];
        }

        return $request->validate($rules);
    }

    private function audit(Request $request, BusinessNeed $need, string $action, array $changes): void
    {
        AuditLog::query()->create([
            'agency_id' => null,
            'user_id' => $request->user()->id,
            'entity_type' => BusinessNeed::class,
            'entity_id' => $need->id,
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
