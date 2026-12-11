@extends('layouts.app', ['title' => 'Agency referrals'])

@section('content')
    <section class="card">
        <h1>MSME referrals</h1>
        <p>Only referrals assigned to your agency are shown.</p>
        <form class="filters" method="GET">
            <label>Search MSME or business type<input name="search" value="{{ request('search') }}" type="search"></label>
            <label>Status<select name="status"><option value="">All statuses</option>@foreach ($statuses as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>@endforeach</select></label>
            <label>Service<select name="service_id"><option value="">All services</option>@foreach ($services as $service)<option value="{{ $service->id }}" @selected((string) request('service_id') === (string) $service->id)>{{ $service->name }}</option>@endforeach</select></label>
            <label>From<input type="date" name="date_from" value="{{ request('date_from') }}"></label>
            <label>To<input type="date" name="date_to" value="{{ request('date_to') }}"></label>
            <button type="submit">Apply filters</button>
        </form>
        <div class="table-wrap"><table>
            <thead><tr><th>MSME</th><th>Business type</th><th>Service</th><th>Status</th><th>Referring party</th><th>Received</th><th></th></tr></thead>
            <tbody>
                @forelse ($referrals as $referral)
                    <tr>
                        <td>{{ $referral->msme?->user?->business_name ?: $referral->msme?->user?->name }}</td>
                        <td>{{ $referral->msme?->business_type }}</td>
                        <td>{{ $referral->service?->name }}</td>
                        <td><span class="status-badge">{{ str($referral->status)->replace('_', ' ')->title() }}</span></td>
                        <td>{{ $referral->referring_party ?: ($referral->referredBy?->name ?? 'Not specified') }}</td>
                        <td>{{ $referral->created_at->format('M j, Y') }}</td>
                        <td><a class="button secondary" href="{{ route('agency-admin.referrals.show', $referral) }}">Details</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7">No referrals match these filters.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="actions">{{ $referrals->links() }}</div>
    </section>
@endsection

@section('head')
    <style>
        .filters { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; margin-top: 20px; }
        .filters label { min-width: 140px; margin: 0; }
        .filters input, .filters select { display: block; margin-top: 6px; }
        .status-badge { padding: 5px 9px; border-radius: 999px; background: #edf6ec; text-transform: capitalize; }
        @media (max-width: 620px) { .filters label { flex: 1 1 100%; } }
    </style>
@endsection
