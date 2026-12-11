@extends('layouts.app', ['title' => 'My referrals', 'mainClass' => 'dashboard-main'])

@section('content')
    <div class="portal-page">
        <header class="portal-page-heading">
            <div><h1>My referrals</h1><p>Check the latest status of programs you requested.</p></div>
            <a class="button secondary" href="{{ route('business-support.recommendations') }}">Find programs</a>
        </header>
        <section class="card">
            <form class="referral-filter" method="GET">
                <label>Status
                    <select name="status"><option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit">Filter</button>
                @if ($filters)
                    <a class="button secondary" href="{{ route('business-support.referrals.index') }}">Clear</a>
                @endif
            </form>

            @if ($referrals->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Program</th><th>Agency</th><th>Requested</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($referrals as $referral)
                                <tr>
                                    <td>{{ $referral->service->name }}</td>
                                    <td>{{ $referral->agency->name }}</td>
                                    <td>{{ $referral->created_at->format('M j, Y') }}</td>
                                    <td><span class="referral-status status-{{ $referral->status }}">{{ str($referral->status)->replace('_', ' ')->title() }}</span></td>
                                    <td><a href="{{ route('business-support.referral', $referral) }}">View timeline</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="actions">{{ $referrals->links() }}</div>
            @else
                <div class="owner-empty-state">
                    <h2>No referrals yet</h2>
                    <p>Browse recommended programs and request a referral when you find a service that fits your business.</p>
                    <a class="button" href="{{ route('business-support.recommendations') }}">Explore programs</a>
                </div>
            @endif
        </section>
    </div>
@endsection

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .referral-filter { display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; }
        .referral-filter label { margin: 0; font-size: 12px; }
        .referral-filter select { display: block; min-width: 190px; margin-top: 5px; }
        .referral-status { display: inline-flex; padding: 5px 9px; border-radius: 999px; background: #eaf0ff; color: #28479f; font-size: 11px; font-weight: 700; text-transform: capitalize; }
        .status-completed { background: #e8f7ef; color: #17653a; }
        .status-rejected, .status-referred_back { background: #fff0ef; color: #a32132; }
        .owner-empty-state { padding: 28px 16px; text-align: center; }
        .owner-empty-state h2 { margin: 0; font-size: 18px; }
        .owner-empty-state p { margin: 8px 0 16px; color: #64738a; font-size: 13px; }
    </style>
@endsection
