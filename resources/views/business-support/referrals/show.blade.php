@extends('layouts.app', ['title' => 'Referral timeline', 'mainClass' => 'dashboard-main'])

@section('content')
    <div class="portal-page">
        <header class="portal-page-heading">
            <div>
                <h1>{{ $referral->service->name }}</h1>
                <p>{{ $referral->agency->name }} · Requested {{ $referral->created_at->format('M j, Y') }}</p>
            </div>
            <a class="button secondary" href="{{ route('business-support.referrals.index') }}">Back to referrals</a>
        </header>

        <section class="card referral-summary">
            <div><span>Current status</span><strong class="referral-status status-{{ $referral->status }}">{{ str($referral->status)->replace('_', ' ')->title() }}</strong></div>
            <div><span>Agency</span><strong>{{ $referral->agency->name }}</strong></div>
            <div><span>Program</span><strong>{{ $referral->service->name }}</strong></div>
            <div><span>Latest agency remark</span><p>{{ $referral->remark ?: 'No remark has been provided.' }}</p></div>
        </section>

        <section class="card">
            <h2>Status timeline</h2>
            <ol class="referral-timeline">
                @foreach ($referral->statusLogs as $log)
                    <li>
                        <span class="timeline-marker" aria-hidden="true"></span>
                        <div>
                            <strong>{{ str($log->to_status)->replace('_', ' ')->title() }}</strong>
                            <span class="timeline-meta">{{ $log->user?->role === 'user' ? 'Referral submitted by you' : $referral->agency->name }} · {{ $log->created_at->format('M j, Y · g:i A') }}</span>
                            @if ($log->remark)
                                <p>{{ $log->remark }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; color: #64738a; font-size: 13px; }
        .referral-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .referral-summary > div { display: grid; align-content: start; gap: 7px; }
        .referral-summary > div > span { color: #64738a; font-size: 12px; }
        .referral-summary > div > strong { font-size: 14px; }
        .referral-summary > div:last-child { grid-column: 1 / -1; padding-top: 14px; border-top: 1px solid #e8edf4; }
        .referral-summary p { margin: 0; line-height: 1.55; }
        .referral-status { display: inline-flex; width: fit-content; padding: 5px 9px; border-radius: 999px; background: #eaf0ff; color: #28479f; font-size: 11px; font-weight: 700; text-transform: capitalize; }
        .status-completed { background: #e8f7ef; color: #17653a; }
        .status-rejected, .status-referred_back { background: #fff0ef; color: #a32132; }
        .referral-timeline { display: grid; gap: 0; margin: 18px 0 0; padding: 0; list-style: none; }
        .referral-timeline li { position: relative; display: grid; grid-template-columns: 18px minmax(0, 1fr); gap: 12px; padding: 0 0 22px; }
        .referral-timeline li:not(:last-child)::before { position: absolute; top: 13px; bottom: 0; left: 6px; width: 2px; background: #dce5ef; content: ""; }
        .timeline-marker { z-index: 1; width: 14px; height: 14px; margin-top: 2px; border: 3px solid #e8f2e9; border-radius: 50%; background: #28743a; }
        .referral-timeline li > div { display: grid; gap: 5px; }
        .referral-timeline li strong { font-size: 14px; text-transform: capitalize; }
        .timeline-meta { color: #64738a; font-size: 11px; }
        .referral-timeline p { margin: 4px 0 0; line-height: 1.5; white-space: pre-line; }
        @media (max-width: 620px) { .referral-summary { grid-template-columns: 1fr; } .referral-summary > div:last-child { grid-column: auto; } }
    </style>
@endsection
