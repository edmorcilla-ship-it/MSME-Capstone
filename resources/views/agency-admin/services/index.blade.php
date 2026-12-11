@extends('layouts.app', ['title' => 'Agency services'])

@section('content')
    <section class="card">
        <div class="page-heading">
            <div><h1>Services and programs</h1><p>Manage services offered by your agency.</p></div>
            <a class="button" href="{{ route('agency-admin.services.create') }}">Add service</a>
        </div>
        <form class="filters" method="GET">
            <label for="search">Search services</label>
            <input id="search" name="search" value="{{ request('search') }}" type="search">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                @foreach (['active', 'inactive'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <button type="submit">Filter</button>
        </form>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Service</th><th>Category</th><th>Eligibility criteria</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($services as $service)
                        <tr>
                            <td><strong>{{ $service->name }}</strong><br><span class="muted">{{ $service->description }}</span></td>
                            <td>{{ $service->category }}</td>
                            <td>
                                @forelse ($service->eligibilityRequirements as $requirement)
                                    {{ collect($requirement->criteria)->filter()->join(' · ') }}@if (!$loop->last)<br>@endif
                                @empty
                                    <span class="muted">No criteria set</span>
                                @endforelse
                            </td>
                            <td><span class="status-badge status-{{ $service->status }}">{{ ucfirst($service->status) }}</span></td>
                            <td class="table-actions">
                                <a class="button secondary" href="{{ route('agency-admin.services.edit', $service) }}">Edit</a>
                                @if ($service->status === 'active')
                                    <form method="POST" action="{{ route('agency-admin.services.deactivate', $service) }}" onsubmit="return confirm('Deactivate this service? Existing referrals will be retained.');">
                                        @csrf
                                        @method('PATCH')
                                        <button class="danger" type="submit">Deactivate</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No services match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="actions">{{ $services->links() }}</div>
    </section>
@endsection

@section('head')
    <style>
        .page-heading, .filters, .table-actions { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; }
        .page-heading { justify-content: space-between; align-items: center; }
        .filters { margin-top: 20px; }
        .filters label { margin: 0; }
        .filters input, .filters select { width: auto; min-width: 150px; }
        .table-actions { align-items: center; }
        .table-actions .button, .table-actions button { padding: 8px 11px; font-size: 13px; }
        .danger { background: #a32132; }
        .status-badge { display: inline-block; padding: 4px 9px; border-radius: 999px; background: #e8edf4; font-size: 12px; font-weight: 700; }
        .status-active { background: #e9f7ef; color: #17653a; }
        .status-inactive { background: #fce8e9; color: #a32132; }
    </style>
@endsection
