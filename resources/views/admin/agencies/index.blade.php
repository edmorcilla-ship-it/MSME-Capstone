@extends('layouts.app', ['title' => 'Admin · Agencies'])

@section('head')
    <style>
        .page-heading, .table-actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .page-heading p { margin: 4px 0 0; }
        .table-actions { justify-content: flex-start; flex-wrap: wrap; }
        .table-actions .button, .table-actions button { padding: 8px 11px; font-size: 13px; }
        .danger { background: #a32132; }
        .status-pill { display: inline-block; padding: 4px 9px; border-radius: 999px; background: #e9f7ef; color: #17653a; font-size: 12px; }
        .status-pill.inactive { background: #f0f3f8; color: #5e6b80; }
        @media (max-width: 600px) { .page-heading { align-items: flex-start; flex-direction: column; } }
    </style>
@endsection

@section('content')
    <section class="card">
        <div class="page-heading">
            <div>
                <h1>Support agencies</h1>
                <p>Manage organizations and services shown to registered businesses.</p>
            </div>
            <a class="button" href="{{ route('admin.agencies.create') }}">Add agency</a>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Name</th><th>Category</th><th>Website</th><th>Status</th><th>Order</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($agencies as $agency)
                        <tr>
                            <td>
                                {{ $agency->name }}
                                @if ($agency->description)
                                    <div class="muted">{{ $agency->description }}</div>
                                @endif
                            </td>
                            <td>{{ ['training' => 'Training', 'financing' => 'Financing', 'market_access' => 'Market access'][$agency->category] ?? $agency->category }}</td>
                            <td>
                                @if ($agency->website_url)
                                    <a href="{{ $agency->website_url }}" target="_blank" rel="noopener noreferrer">{{ $agency->website_url }}</a>
                                @else
                                    <span class="muted">Not provided</span>
                                @endif
                            </td>
                            <td><span class="status-pill {{ $agency->is_active ? '' : 'inactive' }}">{{ $agency->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>{{ $agency->display_order }}</td>
                            <td>
                                <div class="table-actions">
                                    <a class="button secondary" href="{{ route('admin.agencies.edit', $agency) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.agencies.destroy', $agency) }}" onsubmit="return confirm('Delete this agency from the directory?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No agencies found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="actions">{{ $agencies->links() }}</div>
    </section>
@endsection
