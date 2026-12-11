@extends('layouts.app', ['title' => 'MSME assistance history'])

@section('content')
    <section class="card">
        <a href="{{ route('agency-admin.assistance.index') }}">← Back to assistance records</a>
        <h1>Assistance history</h1>
        <p>{{ $msme->user?->business_name ?: $msme->user?->name }} · {{ $msme->business_type }}</p>
        <div class="table-wrap"><table><thead><tr><th>Date</th><th>Service</th><th>Type</th><th>Description</th><th>Value</th><th>Status</th></tr></thead><tbody>
            @foreach ($records as $record)
                <tr><td>{{ $record->provided_at->format('M j, Y') }}</td><td>{{ $record->service?->name }}</td><td>{{ ucfirst($record->type) }}</td><td>{{ $record->description }}</td><td>{{ $record->amount_value ?? '—' }}</td><td>{{ ucfirst($record->status) }}</td></tr>
            @endforeach
        </tbody></table></div>
    </section>
@endsection
