@extends('layouts.app', ['title' => 'Assistance history', 'mainClass' => 'dashboard-main'])

@section('content')
    <div class="portal-page">
        <header class="portal-page-heading">
            <div><h1>Assistance history</h1><p>Review support recorded for your business by partner agencies.</p></div>
        </header>

        @if ($summary->isNotEmpty())
            <section class="assistance-summary" aria-label="Assistance totals by type">
                @foreach ($summary as $item)
                    <article class="card">
                        <span>{{ str($item->type)->title() }} assistance</span>
                        <strong>{{ number_format((int) $item->total) }} {{ (int) $item->total === 1 ? 'record' : 'records' }}</strong>
                        @if ((float) $item->total_value > 0)
                            <small>Total value: {{ number_format((float) $item->total_value, 2) }}</small>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif

        <section class="card">
            <form class="assistance-filters" method="GET">
                <label>Type
                    <select name="type"><option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ str($type)->title() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Agency
                    <select name="agency_id"><option value="">All agencies</option>
                        @foreach ($agencies as $agency)
                            <option value="{{ $agency->id }}" @selected((string) ($filters['agency_id'] ?? '') === (string) $agency->id)>{{ $agency->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>From<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
                <label>To<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
                <button type="submit">Apply filters</button>
                @if ($filters)
                    <a class="button secondary" href="{{ route('business-support.assistance.index') }}">Clear</a>
                @endif
            </form>

            @if ($records->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Type</th><th>Agency</th><th>Program</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($records as $record)
                                <tr>
                                    <td>{{ $record->provided_at->format('M j, Y') }}</td>
                                    <td>{{ str($record->type)->title() }}</td>
                                    <td>{{ $record->agency->name }}</td>
                                    <td>{{ $record->service->name }}</td>
                                    <td>{{ str($record->status)->replace('_', ' ')->title() }}</td>
                                    <td><a href="{{ route('business-support.assistance-detail', $record) }}">Details</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="actions">{{ $records->links() }}</div>
            @else
                <div class="owner-empty-state">
                    <h2>No assistance records yet</h2>
                    <p>When an agency records support provided to your business, it will appear here.</p>
                    <a class="button secondary" href="{{ route('business-support.referrals.index') }}">Check referral status</a>
                </div>
            @endif
        </section>
    </div>
@endsection

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .assistance-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; }
        .assistance-summary article { display: grid; gap: 7px; }
        .assistance-summary span, .assistance-summary small { color: #64738a; font-size: 12px; }
        .assistance-summary strong { font-size: 20px; }
        .assistance-filters { display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; }
        .assistance-filters label { margin: 0; font-size: 12px; }
        .assistance-filters select, .assistance-filters input { display: block; min-width: 140px; margin-top: 5px; }
        .owner-empty-state { padding: 28px 16px; text-align: center; }
        .owner-empty-state h2 { margin: 0; font-size: 18px; }
        .owner-empty-state p { margin: 8px 0 16px; color: #64738a; font-size: 13px; }
    </style>
@endsection
