<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\BusinessProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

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

    public function recommendations(Request $request): View
    {
        return view('business-support.recommendations', [
            'profile' => $this->userProfile($request),
        ]);
    }

    public function reports(Request $request): View
    {
        return view('business-support.reports', [
            'profile' => $this->userProfile($request),
        ]);
    }

    private function userProfile(Request $request): BusinessProfile
    {
        abort_if($request->user()->isAdmin(), 404);

        return $request->user()->businessProfile()->firstOrFail();
    }
}
