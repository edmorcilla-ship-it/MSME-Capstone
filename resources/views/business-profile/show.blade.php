@extends('layouts.app', ['title' => 'My Business Profile', 'brand' => auth()->user()->business_name, 'mainClass' => 'dashboard-main'])

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .profile-hero { position: relative; isolation: isolate; display: flex; min-height: 158px; align-items: center; justify-content: space-between; gap: 24px; overflow: hidden; padding: 28px 30px; border: 1px solid #d8e6d9; border-left: 4px solid #28743a; border-radius: 18px; background: linear-gradient(112deg, #edf7ee 0%, #fff 56%, #f0f5ff 100%); box-shadow: 0 12px 30px rgb(22 39 74 / 6%); }
        .profile-hero::after { position: absolute; z-index: -1; top: -105px; right: 20%; width: 245px; height: 245px; border: 1px solid rgb(19 98 15 / 9%); border-radius: 50%; box-shadow: 0 0 0 26px rgb(19 98 15 / 2%), 0 0 0 54px rgb(19 98 15 / 2%); content: ""; }
        .profile-hero-copy { min-width: 0; }
        .profile-eyebrow { display: flex; align-items: center; gap: 9px; margin-bottom: 9px; color: #28643a; font-size: 11px; font-weight: 750; letter-spacing: .1em; text-transform: uppercase; }
        .profile-eyebrow::before { width: 8px; height: 8px; border-radius: 50%; background: #34864a; box-shadow: 0 0 0 4px #dceedd; content: ""; }
        .profile-hero h1 { margin: 0 0 6px; color: #172033; font-size: clamp(25px, 3vw, 32px); letter-spacing: -.035em; }
        .profile-hero p { margin: 0; color: #56667c; font-size: 14px; line-height: 1.55; }
        .profile-hero-actions { display: flex; flex: none; align-items: center; gap: 10px; }
        .profile-enterprise-tag { padding: 9px 13px; border: 1px solid #d6e5d8; border-radius: 999px; background: rgb(255 255 255 / 88%); color: #28623a; font-size: 12px; font-weight: 700; white-space: nowrap; }
        .profile-edit-button { display: inline-flex; align-items: center; gap: 8px; padding: 12px 16px; border-radius: 10px; box-shadow: 0 5px 13px rgb(19 98 15 / 18%); white-space: nowrap; }
        .profile-edit-button svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .profile-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .profile-stat { position: relative; display: grid; grid-template-columns: auto minmax(0, 1fr); align-items: center; gap: 14px; min-width: 0; overflow: hidden; padding: 18px 20px; border: 1px solid #e3eaf1; border-radius: 15px; background: #fff; box-shadow: 0 5px 16px rgb(22 39 74 / 4%); transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease; }
        .profile-stat:hover { transform: translateY(-2px); border-color: #d3e2d5; box-shadow: 0 10px 22px rgb(22 39 74 / 8%); }
        .profile-stat-icon { display: grid; width: 42px; height: 42px; place-items: center; border-radius: 13px; background: #edf6ec; color: #28743a; }
        .profile-stat:nth-child(1) .profile-stat-icon { background: #eef3ff; color: #4666a7; }
        .profile-stat:nth-child(3) .profile-stat-icon { background: #fff5e7; color: #a76a1b; }
        .profile-stat-icon svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.7; }
        .profile-stat-copy { display: grid; min-width: 0; gap: 4px; }
        .profile-stat-label { color: #58677d; font-size: 12px; font-weight: 600; }
        .profile-stat-value { color: #172033; font-size: clamp(18px, 2vw, 22px); font-weight: 750; letter-spacing: -.02em; overflow-wrap: anywhere; }
        .profile-stat-note { color: #66758a; font-size: 11px; }
        .profile-details-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .profile-panel { display: flex; min-width: 0; flex-direction: column; overflow: hidden; padding: 0; border: 1px solid #e3eaf1; border-radius: 16px; background: #fff; box-shadow: 0 8px 22px rgb(22 39 74 / 5%); }
        .profile-panel[aria-labelledby="profile-location-heading"] { border-color: #dbe9dc; background: linear-gradient(145deg, #f7fbf6, #fff 75%); }
        .profile-panel--feature { display: flex; flex-direction: column; overflow: hidden; padding: 0; border-color: #dbe8dd; }
        .profile-feature-heading { display: flex; min-height: 78px; align-items: center; gap: 12px; padding: 14px 18px; background: linear-gradient(110deg, #064d16, #0d671f); color: #fff; }
        .profile-feature-icon { display: grid; width: 40px; height: 40px; flex: none; place-items: center; border: 1px solid rgb(255 255 255 / 22%); border-radius: 12px; background: rgb(255 255 255 / 10%); }
        .profile-feature-icon svg { width: 21px; height: 21px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .profile-feature-title { min-width: 0; }
        .profile-feature-title h2 { margin: 0; color: #fff; font-size: 16px; }
        .profile-feature-title p { margin: 4px 0 0; color: #d2e7d4; font-size: 12px; }
        .profile-feature-content { display: grid; flex: 1; align-content: start; gap: 16px; padding: 18px 20px 20px; }
        .profile-panel--feature[aria-labelledby="profile-challenges-heading"] .profile-feature-content { align-content: space-between; }
        .profile-feature-row { display: grid; gap: 8px; }
        .profile-feature-label { color: #526277; font-size: 12px; font-weight: 700; }
        .profile-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .profile-chip { display: inline-flex; min-height: 30px; align-items: center; gap: 7px; padding: 6px 10px; border: 1px solid #deebdf; border-radius: 999px; background: #eff7ef; color: #245d31; font-size: 12px; font-weight: 650; line-height: 1.35; }
        .profile-chip::before { width: 7px; height: 7px; flex: none; border-radius: 50%; background: #40834c; content: ""; }
        .profile-empty-value { color: #66758a; font-size: 13px; }
        .profile-updates-card, .profile-support-note { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 14px; padding: 14px 16px; border: 1px solid #dcebdd; border-radius: 12px; background: linear-gradient(110deg, #f1f8f1, #f8fbf6); }
        .profile-updates-copy, .profile-support-copy { display: grid; gap: 5px; }
        .profile-updates-copy > span { color: #526277; font-size: 11px; font-weight: 700; }
        .profile-updates-copy strong, .profile-support-copy strong { color: #263248; font-size: 13px; line-height: 1.5; overflow-wrap: anywhere; }
        .profile-support-copy p { margin: 0; color: #66758a; font-size: 12px; line-height: 1.5; }
        .profile-feature-content-icon { width: 38px; height: 38px; color: #378347; }
        .profile-feature-content-icon svg { width: 100%; height: 100%; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.7; }
        .profile-panel-heading { display: flex; min-height: 78px; align-items: center; gap: 12px; margin: 0; padding: 14px 18px; background: linear-gradient(110deg, #064d16, #0d671f); color: #fff; }
        .profile-panel-icon { display: grid; width: 40px; height: 40px; flex: none; place-items: center; border: 1px solid rgb(255 255 255 / 22%); border-radius: 12px; background: rgb(255 255 255 / 10%); color: #fff; }
        .profile-panel-icon svg { width: 21px; height: 21px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .profile-panel-heading h2 { margin: 0; color: #fff; font-size: 16px; letter-spacing: -.01em; }
        .profile-panel-heading p { margin: 4px 0 0; color: #d2e7d4; font-size: 12px; }
        .profile-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .profile-fields--business, .profile-fields--location { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .profile-panel:not(.profile-panel--feature) .profile-fields { padding: 18px 20px 20px; }
        .profile-field { display: grid; align-content: start; gap: 6px; min-width: 0; padding: 14px; border: 1px solid #edf0f5; border-radius: 11px; background: #f8fafd; transition: background-color .16s ease, border-color .16s ease; }
        .profile-field:hover { border-color: #d9e7dc; background: #f3f8f3; }
        .profile-field span { color: #58677d; font-size: 12px; line-height: 1.45; }
        .profile-field strong { color: #202c40; font-size: 14px; line-height: 1.55; overflow-wrap: anywhere; }
        .profile-field--wide { grid-column: 1 / -1; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-hero { border-color: #2d4b3b; border-left-color: #5da86b; background: linear-gradient(112deg, #193126 0%, #142135 58%, #17253a 100%); }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-eyebrow { color: #a7ddb0; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-eyebrow::before { background: #79bd84; box-shadow: 0 0 0 4px #274633; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-hero h1,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-stat-value,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-panel-heading h2,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-field strong { color: #edf2fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-hero p,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-panel-heading p,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-stat-label,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-stat-note,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-field span { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-enterprise-tag,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-stat,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-panel { border-color: #293950; background: #142135; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-panel--feature { border-color: #2d4b3b; background: #142135; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-panel[aria-labelledby="profile-location-heading"] { border-color: #2d4b3b; background: linear-gradient(145deg, #193126, #142135 75%); }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-panel-heading { background: linear-gradient(110deg, #064d16, #0d671f); }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-chip { border-color: #2d4b3b; background: #203d2c; color: #c2e9c8; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-chip::before { background: #85c98e; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-feature-label,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-updates-copy > span { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-empty-value { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-updates-card,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-support-note { border-color: #2d4b3b; background: linear-gradient(110deg, #193126, #17253a); }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-updates-copy strong,
        html[data-portal-theme="dark"] body.business-owner-portal .profile-support-copy strong { color: #edf2fb; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-support-copy p { color: #b6c2d4; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-feature-content-icon { color: #8bc896; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-field { border-color: #293950; background: #0e1a2b; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-enterprise-tag { color: #b7e5bf; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-stat-icon { background: #203d2c; color: #a7ddb0; }
        html[data-portal-theme="dark"] body.business-owner-portal .profile-panel-icon { background: rgb(255 255 255 / 10%); color: #fff; }
        @media (max-width: 760px) {
            .profile-hero { align-items: flex-start; flex-direction: column; padding: 23px; }
            .profile-hero-actions { flex-wrap: wrap; }
            .profile-stats { gap: 10px; }
            .profile-stat { padding: 14px; }
            .profile-fields--business, .profile-fields--location { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .profile-feature-heading { flex-wrap: wrap; }
        }
        @media (max-width: 560px) {
            .profile-stats, .profile-details-grid { grid-template-columns: 1fr; }
            .profile-fields, .profile-fields--business, .profile-fields--location { grid-template-columns: 1fr; }
            .profile-panel-heading { padding: 13px; }
            .profile-panel:not(.profile-panel--feature) .profile-fields { padding: 14px; }
            .profile-feature-heading { gap: 10px; padding: 13px; }
            .profile-feature-content { padding: 15px; }
            .profile-field--wide { grid-column: auto; }
        }
    </style>
@endsection

@section('content')
    <div class="portal-page">
        <header class="profile-hero">
            <div class="profile-hero-copy">
                <span class="profile-eyebrow">Your business at a glance</span>
                <h1>My Business Profile</h1>
                <p>Keep your business information up to date with the MSME program.</p>
            </div>
            <div class="profile-hero-actions">
                <span class="profile-enterprise-tag">{{ $profile->enterpriseSize() }}</span>
                <a class="button profile-edit-button" href="{{ route('business-profile.edit') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z"/></svg>
                    <span>Edit profile</span>
                </a>
            </div>
        </header>

        <section class="profile-stats" aria-label="Business at a glance">
            <article class="profile-stat">
                <span class="profile-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7.5h16v12H4zM4 10h16M8 7.5V5h8v2.5M8 14h3"/></svg></span>
                <span class="profile-stat-copy">
                    <span class="profile-stat-label">Total assets</span>
                    <strong class="profile-stat-value">{{ number_format((float) $profile->total_assets, 2) }}</strong>
                    <span class="profile-stat-note">Registered business assets</span>
                </span>
            </article>
            <article class="profile-stat">
                <span class="profile-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5M4 19h17M8 15l4-4 3 2 5-7"/><path d="M17 6h3v3"/></svg></span>
                <span class="profile-stat-copy">
                    <span class="profile-stat-label">Annual gross sales</span>
                    <strong class="profile-stat-value">{{ number_format((float) $profile->annual_gross_sales, 2) }}</strong>
                    <span class="profile-stat-note">Last calendar year</span>
                </span>
            </article>
            <article class="profile-stat">
                <span class="profile-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 8v6M23 11h-6"/></svg></span>
                <span class="profile-stat-copy">
                    <span class="profile-stat-label">Employees</span>
                    <strong class="profile-stat-value">{{ number_format($profile->employee_count) }}</strong>
                    <span class="profile-stat-note">Regular and contractual</span>
                </span>
            </article>
        </section>

        <div class="profile-details-grid">
            <section class="profile-panel" aria-labelledby="profile-business-heading">
                <div class="profile-panel-heading">
                    <span class="profile-panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-4h4v4"/></svg></span>
                    <div><h2 id="profile-business-heading">Business details</h2><p>The essentials about your business</p></div>
                </div>
                <div class="profile-fields profile-fields--business">
                    <div class="profile-field"><span>Business name</span><strong>{{ auth()->user()->business_name }}</strong></div>
                    <div class="profile-field"><span>Business type</span><strong>{{ $profile->business_type }}</strong></div>
                    <div class="profile-field"><span>Year established</span><strong>{{ $profile->established_year }}</strong></div>
                    <div class="profile-field profile-field--wide"><span>Business activity</span><strong>{{ $profile->business_activity === 'Other' ? ($profile->business_activity_other ?: 'Other') : $profile->business_activity }}</strong></div>
                </div>
            </section>

            <section class="profile-panel" aria-labelledby="profile-location-heading">
                <div class="profile-panel-heading">
                    <span class="profile-panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                    <div><h2 id="profile-location-heading">Business location</h2><p>Your registered address</p></div>
                </div>
                <div class="profile-fields profile-fields--location">
                    <div class="profile-field profile-field--wide"><span>Barangay</span><strong>{{ auth()->user()->barangay ?: 'Not specified' }}</strong></div>
                    <div class="profile-field"><span>Municipality</span><strong>{{ auth()->user()->municipality ?: 'Not specified' }}</strong></div>
                    <div class="profile-field"><span>Province</span><strong>{{ auth()->user()->province ?: 'Not specified' }}</strong></div>
                </div>
            </section>

            <section class="profile-panel" aria-labelledby="profile-contact-heading">
                <div class="profile-panel-heading">
                    <span class="profile-panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h16v14H4z"/><path d="m4 7 8 6 8-6M7 3v2m10-2v2"/></svg></span>
                    <div><h2 id="profile-contact-heading">Contact details</h2><p>How agencies can reach you</p></div>
                </div>
                <div class="profile-fields">
                    <div class="profile-field"><span>Email address</span><strong>{{ auth()->user()->email }}</strong></div>
                    <div class="profile-field"><span>Mobile number</span><strong>{{ auth()->user()->mobile_number ?: 'Not specified' }}</strong></div>
                </div>
            </section>

            <section class="profile-panel profile-panel--feature" aria-labelledby="profile-market-heading">
                <div class="profile-feature-heading">
                    <span class="profile-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 7h18l-2 4H5L3 7ZM5 11v9h14v-9M9 20v-5h6v5M8 7l1-4h6l1 4"/></svg></span>
                    <div class="profile-feature-title"><h2 id="profile-market-heading">Markets &amp; operations</h2><p>Products, customers, and production inputs</p></div>
                </div>
                <div class="profile-feature-content">
                    <div class="profile-feature-row">
                        <span class="profile-feature-label">Main market</span>
                        <div class="profile-chips">
                            @if ($profile->main_market)
                                <span class="profile-chip">{{ $profile->main_market }}</span>
                            @else
                                <span class="profile-empty-value">Not specified</span>
                            @endif
                        </div>
                    </div>
                    <div class="profile-feature-row">
                        <span class="profile-feature-label">Production inputs</span>
                        <div class="profile-chips">
                            @forelse ($profile->production_inputs ?: [] as $input)
                                <span class="profile-chip">{{ $input }}</span>
                            @empty
                                @if (! $profile->production_input_other)
                                    <span class="profile-empty-value">Not specified</span>
                                @endif
                            @endforelse
                            @if ($profile->production_input_other)
                                <span class="profile-chip">{{ $profile->production_input_other }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="profile-updates-card">
                        <div class="profile-updates-copy"><span>Product or service updates</span><strong>{{ $profile->product_service_updates ?: 'Not specified' }}</strong></div>
                        <span class="profile-feature-content-icon" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M4 34h32M8 28h5v6H8zM18 22h5v12h-5zM28 15h5v19h-5zM6 22l10-9 7 3 10-10"/><path d="M27 6h6v6"/></svg></span>
                    </div>
                </div>
            </section>

            <section class="profile-panel profile-panel--feature" aria-labelledby="profile-challenges-heading">
                <div class="profile-feature-heading">
                    <span class="profile-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 20h18M5 17l5-5 4 3 6-8"/><path d="M15 7h5v5"/></svg></span>
                    <div class="profile-feature-title"><h2 id="profile-challenges-heading">Growth needs</h2><p>Challenges where support can help</p></div>
                </div>
                <div class="profile-feature-content">
                    <div class="profile-feature-row">
                        <span class="profile-feature-label">Key challenges</span>
                        <div class="profile-chips">
                            @forelse ($profile->key_challenges ?: [] as $challenge)
                                <span class="profile-chip">{{ $challenge }}</span>
                            @empty
                                @if (! $profile->challenge_other)
                                    <span class="profile-empty-value">Not specified</span>
                                @endif
                            @endforelse
                            @if ($profile->challenge_other)
                                <span class="profile-chip">{{ $profile->challenge_other }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="profile-support-note">
                        <div class="profile-support-copy"><strong>Find support that fits your business</strong><p>Explore programs that can help with your challenges, market, and operations.</p></div>
                        <span class="profile-feature-content-icon" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M4 34h32M7 29h5v5H7zM16 24h5v10h-5zM25 18h5v16h-5zM34 11v23"/><path d="m6 22 9-8 7 3 12-10M28 7h6v6"/></svg></span>
                    </div>
                </div>
            </section>
        </div>

        <section class="profile-panel" aria-labelledby="profile-documents-heading">
            <div class="profile-panel-heading">
                <span class="profile-panel-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6zM14 3v5h5M9 13h6M9 17h6"/></svg></span>
                <div><h2 id="profile-documents-heading">Business document verification</h2><p>Review status and administrator feedback</p></div>
            </div>
            <div class="profile-fields">
                @forelse ($profile->documentVerifications->where('is_current', true) as $verification)
                    <div class="profile-field">
                        <span>{{ $verification->label() }}@if ($verification->document_category === 'other_certification') · {{ $verification->original_name }}@endif</span>
                        <strong>{{ $verification->statusLabel() }}@if ($verification->resubmission_requested_at) — resubmission requested @endif</strong>
                        <span>{{ $verification->feedback ?: 'Awaiting document assessment and administrator review.' }}</span>
                        <a href="{{ route('business-profile.documents.file', $verification) }}">View uploaded document</a>
                    </div>
                @empty
                    <div class="profile-field"><span>No verification records yet.</span><strong>Documents will appear here after upload.</strong></div>
                @endforelse
            </div>
            <p class="profile-feature-content"><a class="button secondary" href="{{ route('business-profile.edit') }}">Upload or resubmit documents</a></p>
        </section>
    </div>
@endsection
