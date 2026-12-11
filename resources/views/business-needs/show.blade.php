@extends('layouts.app', ['title' => 'Business need details', 'mainClass' => 'dashboard-main'])

@section('content')
    <div class="portal-page">
        <header class="portal-page-heading">
            <div><h1>Business need</h1><p>Review or update the support your business is seeking.</p></div>
            <a class="button" href="{{ route('business-needs.edit', $need) }}">Edit need</a>
        </header>
        <section class="card need-detail">
            <div><span>Category</span><strong>{{ str($need->category)->replace('_', ' ')->title() }}</strong></div>
            <div><span>Priority</span><strong>{{ str($need->priority)->title() }}</strong></div>
            <div><span>Preferred timeline</span><strong>{{ $need->preferred_timeline ?: 'Not specified' }}</strong></div>
            <div><span>Status</span><strong class="status-badge status-{{ $need->status }}">{{ str($need->status)->replace('_', ' ')->title() }}</strong></div>
            <div class="need-description"><span>Description</span><p>{{ $need->description }}</p></div>
            <div class="form-actions">
                <a class="button secondary" href="{{ route('business-needs.index') }}">Back to needs</a>
                <a class="button secondary" href="{{ route('business-support.recommendations') }}">Find matching programs</a>
            </div>
        </section>
    </div>
@endsection

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .need-detail { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .need-detail > div:not(.form-actions) { display: grid; gap: 6px; align-content: start; }
        .need-detail > div > span { color: #64738a; font-size: 12px; }
        .need-detail > div > strong { font-size: 14px; }
        .need-description { grid-column: 1 / -1; padding-top: 16px; border-top: 1px solid #e8edf4; }
        .need-description p { margin: 0; line-height: 1.6; white-space: pre-line; }
        .form-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .status-badge { display: inline-flex; width: fit-content; padding: 5px 9px; border-radius: 999px; background: #edf1f7; font-size: 11px; }
        .status-open, .status-fulfilled { background: #e8f7ef; color: #17653a; }
        .status-in_progress { background: #eaf0ff; color: #28479f; }
        @media (max-width: 560px) { .need-detail { grid-template-columns: 1fr; } .need-description { grid-column: auto; } }
    </style>
@endsection
