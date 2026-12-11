@extends('layouts.app', ['title' => 'Agency dashboard'])

@section('content')
    <section class="card">
        <h1>{{ $agency->name }} dashboard</h1>
        <p>Agency-scoped services, referrals, and assistance activity.</p>
        <div class="agency-metrics">
            <article><span>Total referrals</span><strong>{{ $totalReferrals }}</strong></article>
            <article><span>Active services</span><strong>{{ $activeServices }}</strong></article>
            <article><span>Completion rate</span><strong>{{ $completedRate }}%</strong></article>
        </div>
        <h2>Referrals by status</h2>
        <div class="status-counts">
            @forelse ($statusCounts as $status => $total)
                <span>{{ str($status)->replace('_', ' ')->title() }} <strong>{{ $total }}</strong></span>
            @empty
                <p>No referrals yet.</p>
            @endforelse
        </div>
        @if ($notifications->isNotEmpty())
            <h2>Unread notifications</h2>
            <ul>@foreach ($notifications as $notification)<li>{{ $notification->data['title'] ?? 'Referral update' }} — {{ $notification->data['message'] ?? '' }}</li>@endforeach</ul>
        @endif
        <h2>Most requested services</h2>
        <div class="table-wrap">
            <table><thead><tr><th>Service</th><th>Referrals</th></tr></thead><tbody>
                @forelse ($popularServices as $service)
                    <tr><td>{{ $service->name }}</td><td>{{ $service->referrals_count }}</td></tr>
                @empty
                    <tr><td colspan="2">No services available.</td></tr>
                @endforelse
            </tbody></table>
        </div>
        <h2>Recent referrals</h2>
        <div class="table-wrap">
            <table><thead><tr><th>MSME</th><th>Service</th><th>Status</th><th>Received</th><th></th></tr></thead><tbody>
                @forelse ($recentReferrals as $referral)
                    <tr>
                        <td>{{ $referral->msme?->user?->business_name ?: $referral->msme?->user?->name }}</td>
                        <td>{{ $referral->service?->name }}</td>
                        <td>{{ str($referral->status)->replace('_', ' ')->title() }}</td>
                        <td>{{ $referral->created_at->format('M j, Y') }}</td>
                        <td><a href="{{ route('agency-admin.referrals.show', $referral) }}">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No referrals yet.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    </section>
@endsection

@section('head')
    <style>
        .agency-metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin: 22px 0; }
        .agency-metrics article { display: grid; gap: 8px; padding: 18px; border: 1px solid #e3e9f2; border-radius: 12px; }
        .agency-metrics strong { font-size: 28px; color: var(--msme-green); }
        .status-counts { display: flex; flex-wrap: wrap; gap: 10px; }
        .status-counts span { padding: 8px 12px; background: #edf6ec; border-radius: 8px; text-transform: capitalize; }
    </style>
@endsection
