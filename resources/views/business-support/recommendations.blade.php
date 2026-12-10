@extends('layouts.app', ['title' => 'Recommended Services', 'brand' => auth()->user()->business_name, 'mainClass' => 'dashboard-main'])

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .portal-recommendation-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .portal-recommendation-grid h2 { margin: 0; font-size: 17px; }
        .portal-recommendation-grid p { margin: 7px 0 0; font-size: 13px; }
        .portal-stage-list { display: grid; gap: 10px; margin: 16px 0 0; padding: 0; list-style: none; }
        .portal-stage-list li { display: grid; grid-template-columns: 29px minmax(0, 1fr); align-items: start; gap: 10px; padding: 11px; border: 1px solid #e3e9f2; border-radius: 10px; }
        .portal-stage-list strong { font-size: 13px; }
        .portal-stage-list small { display: block; margin-top: 4px; color: #6b778b; font-size: 12px; line-height: 1.45; }
        .portal-stage-number { display: grid; width: 27px; height: 27px; place-items: center; border-radius: 50%; background: #eef3fb; color: #3158a0; font-size: 12px; font-weight: 750; }
        .portal-coming-soon { display: inline-flex; margin-top: 14px; padding: 7px 10px; border-radius: 999px; background: #fff3dc; color: #865a12; font-size: 12px; font-weight: 700; }
        .portal-direction-list { display: flex; flex-wrap: wrap; gap: 8px; margin: 14px 0 0; padding: 0; list-style: none; }
        .portal-direction-list li { padding: 7px 10px; border-radius: 999px; background: #eaf0ff; color: #28479f; font-size: 12px; font-weight: 650; }
        .portal-qualification-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 14px 0 0; padding: 0; list-style: none; }
        .portal-qualification-list li { padding: 12px; border: 1px solid #e3e9f2; border-radius: 9px; color: #34425a; font-size: 12px; line-height: 1.5; }
        .portal-note { padding: 14px; border-left: 3px solid #6884dc; border-radius: 8px; background: #f5f7fc; color: #4a566a; font-size: 13px; line-height: 1.5; }
        @media (max-width: 760px) { .portal-recommendation-grid, .portal-qualification-list { grid-template-columns: 1fr; } }
    </style>
@endsection

@section('content')
    <div class="portal-page">
        <section class="portal-page-heading">
            <h1>Recommended Services</h1>
            <p>Explore potential development directions and qualification opportunities for your business.</p>
        </section>

        <section class="portal-note" role="note">
            Personalized service recommendations are not assigned yet. The options below are general program information and do not guarantee eligibility.
        </section>

        <div class="portal-recommendation-grid">
            <section class="card">
                <h2>Business growth journey</h2>
                <p>A roadmap of common stages, not an assessment of your current stage.</p>
                <ol class="portal-stage-list">
                    <li><span class="portal-stage-number">1</span><span><strong>Incubation Stage</strong><small>Develop and validate the business idea.</small></span></li>
                    <li><span class="portal-stage-number">2</span><span><strong>Launching Stage</strong><small>Start operations and reach initial customers.</small></span></li>
                    <li><span class="portal-stage-number">3</span><span><strong>Growth/Maintenance</strong><small>Strengthen operations and plan sustainable growth.</small></span></li>
                </ol>
            </section>

            <section class="card">
                <h2>Self-evaluation tool</h2>
                <p>A self-evaluation can help identify business needs and guide relevant service recommendations.</p>
                <span class="portal-coming-soon">Coming soon</span>
            </section>
        </div>

        <section class="card">
            <h2 style="margin: 0; font-size: 17px;">Potential development directions</h2>
            <ul class="portal-direction-list">
                <li>Expansion to large</li>
                <li>Greening</li>
                <li>Export</li>
                <li>Food</li>
                <li>Halal</li>
            </ul>
        </section>

        <section class="card">
            <h2 style="margin: 0; font-size: 17px;">Possible next-level opportunities</h2>
            <ul class="portal-qualification-list">
                <li><strong>Export mentoring:</strong> Businesses planning export expansion may be considered for mentoring after agency review.</li>
                <li><strong>Innovation grants:</strong> Product or service updates, technology needs, or modernization plans may be considered for agency review.</li>
            </ul>
        </section>
    </div>
@endsection
