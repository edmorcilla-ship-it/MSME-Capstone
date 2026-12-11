@extends('layouts.app', ['title' => 'Agency reports'])

@section('content')
    <section class="card">
        <div class="page-heading"><div><h1>Agency reports</h1><p>All metrics are limited to your agency.</p></div>
            <a class="button" href="{{ route('agency-admin.reports.export', request()->query()) }}">Export CSV</a>
        </div>
        <form class="filters" method="GET">
            <label>From<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
            <label>To<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
            <label>Service<select name="service_id"><option value="">All services</option>@foreach ($services as $service)<option value="{{ $service->id }}" @selected((string) ($filters['service_id'] ?? '') === (string) $service->id)>{{ $service->name }}</option>@endforeach</select></label>
            <button type="submit">Apply filters</button>
        </form>
        <div class="report-metrics"><article><span>Total referrals</span><strong>{{ $totalReferrals }}</strong></article><article><span>Completion rate</span><strong>{{ $completedRate }}%</strong></article></div>
        <div class="report-grid">
            <section><h2>Referrals by status</h2><table><thead><tr><th>Status</th><th>Total</th></tr></thead><tbody>
                @forelse ($statusCounts as $status => $total)<tr><td>{{ str($status)->replace('_', ' ')->title() }}</td><td>{{ $total }}</td></tr>@empty<tr><td colspan="2">No data.</td></tr>@endforelse
            </tbody></table></section>
            <section><h2>Most requested services</h2><table><thead><tr><th>Service</th><th>Total</th></tr></thead><tbody>
                @forelse ($popularServices as $item)<tr><td>{{ $item->service?->name }}</td><td>{{ $item->total }}</td></tr>@empty<tr><td colspan="2">No data.</td></tr>@endforelse
            </tbody></table></section>
            <section><h2>Assistance by type and period</h2><table><thead><tr><th>Type</th><th>Records</th><th>Value</th></tr></thead><tbody>
                @forelse ($assistanceByType as $item)<tr><td>{{ ucfirst($item->type) }}</td><td>{{ $item->total }}</td><td>{{ $item->amount ?? '—' }}</td></tr>@empty<tr><td colspan="3">No data.</td></tr>@endforelse
            </tbody></table></section>
        </div>
    </section>
@endsection

@section('head')
    <style>
        .page-heading, .filters { display: flex; align-items: end; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .filters { justify-content: flex-start; margin: 20px 0; }
        .filters label { margin: 0; }
        .filters input, .filters select { display: block; margin-top: 6px; }
        .report-metrics, .report-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
        .report-metrics article { display: grid; gap: 8px; padding: 18px; border: 1px solid #e3e9f2; border-radius: 12px; }
        .report-metrics strong { font-size: 28px; color: var(--msme-green); }
        .report-grid section { min-width: 0; }
        .report-grid h2 { min-height: 2.5em; font-size: clamp(18px, 1.5vw, 22px); line-height: 1.25; }
        .admin-main .report-grid table { min-width: 0; table-layout: fixed; }
        .report-grid th, .report-grid td { padding-right: 8px; padding-left: 8px; overflow-wrap: anywhere; }
        .report-grid section:nth-child(1) th:last-child, .report-grid section:nth-child(1) td:last-child,
        .report-grid section:nth-child(2) th:last-child, .report-grid section:nth-child(2) td:last-child { width: 24%; }
        .report-grid section:nth-child(3) th:first-child, .report-grid section:nth-child(3) td:first-child { width: 40%; }
        .report-grid section:nth-child(3) th:nth-child(2), .report-grid section:nth-child(3) td:nth-child(2) { width: 30%; }
        @media (max-width: 620px) { .filters label { flex: 1 1 100%; } }
    </style>
@endsection
