@extends('layouts.app', ['title' => 'Recommended Programs', 'brand' => auth()->user()->business_name, 'mainClass' => 'dashboard-main'])

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .program-filters { display: grid; grid-template-columns: minmax(180px, 1.5fr) repeat(2, minmax(145px, 1fr)) auto auto; align-items: end; gap: 12px; }
        .program-filters label { margin: 0; font-size: 12px; }
        .program-filters input, .program-filters select { display: block; width: 100%; margin-top: 5px; }
        .program-list { display: grid; gap: 13px; margin-top: 18px; }
        .program-card { display: grid; gap: 12px; padding: 17px; border: 1px solid #e3e9f2; border-radius: 12px; }
        .program-card-heading { display: flex; justify-content: space-between; gap: 16px; }
        .program-card h2 { margin: 0; font-size: 17px; }
        .program-card p { margin: 6px 0 0; color: #64738a; font-size: 12px; line-height: 1.5; }
        .program-agency { color: #17653a; font-size: 12px; font-weight: 700; }
        .program-reasons { display: flex; flex-wrap: wrap; gap: 8px; margin: 0; padding: 0; list-style: none; }
        .program-reasons li { padding: 6px 9px; border-radius: 999px; background: #edf6ec; color: #245d31; font-size: 11px; }
        .program-card-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .status-badge { display: inline-flex; height: fit-content; padding: 5px 9px; border-radius: 999px; background: #edf1f7; color: #34425a; font-size: 11px; font-weight: 700; }
        .owner-empty-state { padding: 28px 16px; text-align: center; }
        .owner-empty-state h2 { margin: 0; font-size: 18px; }
        .owner-empty-state p { margin: 8px 0 16px; color: #64738a; font-size: 13px; }
        .growth-journey { margin: 0; color: #64738a; font-size: 12px; line-height: 1.6; }
        @media (max-width: 760px) { .program-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 520px) { .program-filters { grid-template-columns: 1fr; } .program-card-heading { flex-direction: column; } }
    </style>
@endsection

@section('content')
    <div class="portal-page">
        <section class="portal-page-heading">
            <h1>Recommended Programs</h1>
            <p>Active programs are matched to your business profile and open needs. Recommendations are not a guarantee of eligibility.</p>
        </section>

        <section class="card">
            <form class="program-filters" method="GET">
                <label>Search programs<input name="search" type="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="Program name"></label>
                <label>Category
                    <select name="category"><option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ str($category)->replace('_', ' ')->title() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Agency
                    <select name="agency_id"><option value="">All agencies</option>
                        @foreach ($agencies as $agency)
                            <option value="{{ $agency->id }}" @selected((string) ($filters['agency_id'] ?? '') === (string) $agency->id)>{{ $agency->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit">Apply filters</button>
                @if ($filters)
                    <a class="button secondary" href="{{ route('business-support.recommendations') }}">Clear</a>
                @endif
            </form>

            @if ($recommendations->isNotEmpty())
                <div class="program-list">
                    @foreach ($recommendations as $recommendation)
                        <article class="program-card">
                            <div class="program-card-heading">
                                <div>
                                    <h2>{{ $recommendation['service']->name }}</h2>
                                    <span class="program-agency">{{ $recommendation['service']->agency->name }}</span>
                                    <p>{{ \Illuminate\Support\Str::limit($recommendation['service']->description, 240) }}</p>
                                </div>
                                <span class="status-badge">{{ str($recommendation['service']->category)->replace('_', ' ')->title() }}</span>
                            </div>
                            <ul class="program-reasons">
                                @foreach ($recommendation['reasons'] as $reason)
                                    <li>{{ $reason }}</li>
                                @endforeach
                            </ul>
                            <div class="program-card-actions">
                                <a class="button secondary" href="{{ route('business-support.service', $recommendation['service']) }}">View details</a>
                                <form method="POST" action="{{ route('business-support.referral-request', $recommendation['service']) }}" onsubmit="return confirm('Send a referral request to this agency?');">
                                    @csrf
                                    <button type="submit">Request referral</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="owner-empty-state">
                    <h2>No matching programs found</h2>
                    <p>Add an open business need or update your profile so we can find programs that match your business.</p>
                    <a class="button" href="{{ route('business-needs.create') }}">Add a business need</a>
                    <a class="button secondary" href="{{ route('business-profile.edit') }}">Update profile</a>
                </div>
            @endif
        </section>

        <section class="card">
            <h2>Business growth journey</h2>
            <p class="growth-journey">Incubation Stage: develop and validate an idea. Launching Stage: start operations and reach initial customers. Growth/Maintenance: strengthen operations and plan sustainable growth. This general guide is not an assessment of your current stage.</p>
        </section>
    </div>
@endsection
