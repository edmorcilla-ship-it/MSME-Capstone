@extends('layouts.app', ['title' => 'Agency Support', 'brand' => auth()->user()->business_name, 'mainClass' => 'dashboard-main'])

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .portal-agency-form { display: grid; gap: 14px; }
        .portal-agency-form h2, .portal-agency-group h2 { margin: 0; font-size: 17px; }
        .portal-agency-form p, .portal-agency-group > p { margin: 5px 0 0; font-size: 12px; }
        .agency-selection-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; }
        .agency-selection-grid label { display: flex; align-items: flex-start; gap: 8px; margin: 0; color: #34425a; font-size: 13px; font-weight: 500; }
        .agency-selection-grid input { width: auto; margin: 3px 0 0; }
        .portal-agency-groups { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .portal-agency-group { min-width: 0; }
        .portal-agency-list { display: grid; gap: 9px; margin: 14px 0 0; padding: 0; list-style: none; }
        .portal-agency-list li { padding-top: 9px; border-top: 1px solid #edf0f5; font-size: 13px; }
        .portal-agency-list a { font-weight: 650; }
        .portal-agency-list small { display: block; margin-top: 4px; color: #748096; font-size: 11px; line-height: 1.5; }
        .portal-empty { margin: 0; color: #748096; font-size: 13px; }
        @media (max-width: 820px) { .portal-agency-groups { grid-template-columns: 1fr; } }
        @media (max-width: 560px) { .agency-selection-grid { grid-template-columns: 1fr; } }
    </style>
@endsection

@section('content')
    @php
        $usedAgencyIds = $profile->usedAgencies->pluck('id')->map(static fn ($id): string => (string) $id)->all();
        $agencyCategories = [
            'training' => 'Training opportunities',
            'financing' => 'Financing options',
            'market_access' => 'Market access',
        ];
    @endphp
    <div class="portal-page">
        <section class="portal-page-heading">
            <h1>Agency Support</h1>
            <p>Report agencies your business has received support from and browse active support providers.</p>
        </section>

        <section class="card portal-agency-form" aria-labelledby="agency-usage-heading">
            <div>
                <h2 id="agency-usage-heading">Agencies your business has used</h2>
                <p>These selections contribute to aggregate program reports. This does not submit an assistance request.</p>
            </div>
            @if ($agencyUsageOptions->isNotEmpty())
                <form method="POST" action="{{ route('business-profile.agency-usage.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="agency-selection-grid">
                        @foreach ($agencyUsageOptions as $agency)
                            <label><input type="checkbox" name="agency_ids[]" value="{{ $agency->id }}" @checked(in_array((string) $agency->id, $usedAgencyIds, true))>{{ $agency->name }}@unless ($agency->is_active) (inactive)@endunless</label>
                        @endforeach
                    </div>
                    <button type="submit">Save reported agency use</button>
                </form>
            @else
                <p class="portal-empty">No agencies are currently available to report.</p>
            @endif
        </section>

        <section class="portal-agency-groups" aria-label="Available support providers">
            @foreach ($agencyCategories as $category => $heading)
                <article class="card portal-agency-group">
                    <h2>{{ $heading }}</h2>
                    @if ($agencies->get($category, collect())->isNotEmpty())
                        <ul class="portal-agency-list">
                            @foreach ($agencies->get($category, collect()) as $agency)
                                <li>
                                    @if ($agency->website_url)
                                        <a href="{{ $agency->website_url }}" target="_blank" rel="noopener noreferrer">{{ $agency->name }}</a>
                                    @else
                                        <strong>{{ $agency->name }}</strong>
                                    @endif
                                    @if ($agency->description)<small>{{ $agency->description }}</small>@endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="portal-empty">No active providers listed.</p>
                    @endif
                </article>
            @endforeach
        </section>
    </div>
@endsection
