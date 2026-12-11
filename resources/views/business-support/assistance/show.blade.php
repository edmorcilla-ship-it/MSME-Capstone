@extends('layouts.app', ['title' => 'Assistance details', 'mainClass' => 'dashboard-main'])

@section('content')
    <div class="portal-page">
        <header class="portal-page-heading">
            <div><h1>Assistance details</h1><p>{{ $record->service->name }} · {{ $record->agency->name }}</p></div>
            <a class="button secondary" href="{{ route('business-support.assistance.index') }}">Back to history</a>
        </header>
        <section class="card assistance-detail">
            <div><span>Agency</span><strong>{{ $record->agency->name }}</strong></div>
            <div><span>Program</span><strong>{{ $record->service->name }}</strong></div>
            <div><span>Type</span><strong>{{ str($record->type)->title() }}</strong></div>
            <div><span>Date provided</span><strong>{{ $record->provided_at->format('M j, Y') }}</strong></div>
            <div><span>Status</span><strong>{{ str($record->status)->replace('_', ' ')->title() }}</strong></div>
            <div><span>Amount / value</span><strong>{{ $record->amount_value !== null ? number_format((float) $record->amount_value, 2) : 'Not recorded' }}</strong></div>
            <div class="assistance-description"><span>Description</span><p>{{ $record->description }}</p></div>
            @if ($record->notes)
                <div class="assistance-description"><span>Notes</span><p>{{ $record->notes }}</p></div>
            @endif
            @if ($record->documents)
                <div class="assistance-description">
                    <span>Documents</span>
                    <ul>
                        @foreach ($record->documents as $index => $document)
                            <li><a href="{{ route('business-support.assistance-document', [$record, $index]) }}">Download document {{ $index + 1 }}</a></li>
                        @endforeach
                    </ul>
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
        .portal-page-heading p { margin: 0; color: #64738a; font-size: 13px; }
        .assistance-detail { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .assistance-detail > div:not(.assistance-description) { display: grid; gap: 6px; align-content: start; }
        .assistance-detail span { color: #64738a; font-size: 12px; }
        .assistance-detail strong { font-size: 14px; }
        .assistance-description { grid-column: 1 / -1; padding-top: 14px; border-top: 1px solid #e8edf4; }
        .assistance-description p { margin: 7px 0 0; line-height: 1.55; white-space: pre-line; }
        .assistance-description ul { margin: 8px 0 0; padding-left: 20px; }
        @media (max-width: 560px) { .assistance-detail { grid-template-columns: 1fr; } .assistance-description { grid-column: auto; } }
    </style>
@endsection
