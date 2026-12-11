@extends('layouts.app', ['title' => 'Business needs', 'mainClass' => 'dashboard-main'])

@section('content')
    <div class="portal-page">
        <header class="portal-page-heading">
            <div><h1>Business needs</h1><p>Keep track of the support your business is looking for.</p></div>
            <a class="button" href="{{ route('business-needs.create') }}">Add a business need</a>
        </header>

        <section class="card">
            <form class="need-filters" method="GET">
                <label>Category
                    <select name="category">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ str($category)->replace('_', ' ')->title() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Status
                    <select name="status">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit">Filter</button>
                @if ($filters)
                    <a class="button secondary" href="{{ route('business-needs.index') }}">Clear</a>
                @endif
            </form>

            @if ($needs->isNotEmpty())
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Need</th><th>Priority</th><th>Preferred timeline</th><th>Status</th><th>Updated</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($needs as $need)
                                <tr>
                                    <td><strong>{{ str($need->category)->replace('_', ' ')->title() }}</strong><br><span class="muted">{{ \Illuminate\Support\Str::limit($need->description, 90) }}</span></td>
                                    <td>{{ str($need->priority)->title() }}</td>
                                    <td>{{ $need->preferred_timeline ?: 'Not specified' }}</td>
                                    <td><span class="status-badge status-{{ $need->status }}">{{ str($need->status)->replace('_', ' ')->title() }}</span></td>
                                    <td>{{ $need->updated_at->format('M j, Y') }}</td>
                                    <td><a href="{{ route('business-needs.show', $need) }}">View</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="actions">{{ $needs->links() }}</div>
            @else
                <div class="owner-empty-state">
                    <h2>No business needs yet</h2>
                    <p>Add the kind of support you need. We’ll use open needs to recommend relevant programs.</p>
                    <a class="button" href="{{ route('business-needs.create') }}">Add your first need</a>
                </div>
            @endif
        </section>
    </div>
@endsection

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading, .need-filters { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .need-filters { justify-content: flex-start; margin-bottom: 18px; }
        .need-filters label { margin: 0; font-size: 12px; }
        .need-filters select { display: block; min-width: 175px; margin-top: 5px; }
        .owner-empty-state { padding: 30px 16px; text-align: center; }
        .owner-empty-state h2 { margin: 0; font-size: 18px; }
        .owner-empty-state p { margin: 8px 0 16px; color: #64738a; font-size: 13px; }
        .status-badge { display: inline-flex; padding: 5px 9px; border-radius: 999px; background: #edf1f7; color: #34425a; font-size: 11px; font-weight: 700; text-transform: capitalize; }
        .status-open { background: #e8f7ef; color: #17653a; }
        .status-in_progress { background: #eaf0ff; color: #28479f; }
        .status-fulfilled { background: #e5f4ed; color: #17653a; }
        .status-closed { background: #f0f2f5; color: #667085; }
        @media (max-width: 560px) { .portal-page-heading { align-items: flex-start; flex-direction: column; } }
    </style>
@endsection
