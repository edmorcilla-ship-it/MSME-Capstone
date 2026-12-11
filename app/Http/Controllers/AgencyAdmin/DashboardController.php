<?php

namespace App\Http\Controllers\AgencyAdmin;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $agencyId = (int) $request->user()->agency_id;
        $referrals = Referral::query()->where('agency_id', $agencyId);
        $totalReferrals = (clone $referrals)->count();

        return view('agency-admin.dashboard', [
            'agency' => $request->user()->agency,
            'totalReferrals' => $totalReferrals,
            'statusCounts' => (clone $referrals)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'activeServices' => Service::query()->where('agency_id', $agencyId)->where('status', Service::STATUS_ACTIVE)->count(),
            'completedRate' => $totalReferrals === 0
                ? 0
                : (int) round(((clone $referrals)->where('status', 'completed')->count() / $totalReferrals) * 100),
            'popularServices' => Service::query()
                ->where('agency_id', $agencyId)
                ->withCount(['referrals' => fn ($query) => $query->where('agency_id', $agencyId)])
                ->orderByDesc('referrals_count')
                ->limit(5)
                ->get(),
            'recentReferrals' => (clone $referrals)->with(['msme.user', 'service'])->latest()->limit(8)->get(),
            'notifications' => $request->user()->unreadNotifications()->latest()->limit(5)->get(),
        ]);
    }
}
