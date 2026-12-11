@extends('layouts.app', ['title' => 'Assistance records'])

@section('content')
    <section class="card">
        <div class="page-heading"><div><h1>Assistance records</h1><p>Track assistance delivered by your agency.</p></div>
            <a class="button" href="{{ route('agency-admin.assistance.create') }}">Record assistance</a>
        </div>
        <form class="filters" method="GET">
            <label>MSME search<input type="search" name="search" value="{{ request('search') }}"></label>
            <label>Type<select name="type"><option value="">All types</option>@foreach ($types as $type)<option value="{{ $type }}" @selected(request('type') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></label>
            <label>Status<select name="status"><option value="">All statuses</option>@foreach ($statuses as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
            <button type="submit">Filter</button>
        </form>
        <div class="table-wrap"><table><thead><tr><th>MSME</th><th>Service</th><th>Type</th><th>Description</th><th>Value</th><th>Provided</th><th>Status</th><th></th></tr></thead><tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $record->msme?->user?->business_name ?: $record->msme?->user?->name }}</td>
                    <td>{{ $record->service?->name }}</td>
                    <td>{{ ucfirst($record->type) }}</td>
                    <td>{{ $record->description }}</td>
                    <td>{{ $record->amount_value ?? '—' }}</td>
                    <td>{{ $record->provided_at->format('M j, Y') }}</td>
                    <td>{{ ucfirst($record->status) }}</td>
                    <td><a href="{{ route('agency-admin.assistance.edit', $record) }}">Edit</a><br><a href="{{ route('agency-admin.assistance.history', $record->msme_id) }}">MSME history</a></td>
                </tr>
            @empty
                <tr><td colspan="8">No assistance records found.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="actions">{{ $records->links() }}</div>
    </section>
@endsection

@section('head')
    <style>
        .page-heading, .filters { display: flex; align-items: end; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .filters { justify-content: flex-start; margin: 20px 0; }
        .filters label { margin: 0; }
        .filters input, .filters select { display: block; margin-top: 6px; }
    </style>
@endsection
