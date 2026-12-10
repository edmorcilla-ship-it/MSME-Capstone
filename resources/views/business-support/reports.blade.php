@extends('layouts.app', ['title' => 'Reports & Certifications', 'brand' => auth()->user()->business_name, 'mainClass' => 'dashboard-main'])

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .portal-report-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .portal-report-card { display: grid; align-content: start; gap: 10px; }
        .portal-report-card h2 { margin: 0; font-size: 16px; }
        .portal-report-card p { margin: 0; font-size: 13px; line-height: 1.5; }
        .portal-report-format { display: flex; gap: 16px; align-items: center; margin: 5px 0; }
        .portal-report-format label { display: inline-flex; align-items: center; gap: 6px; margin: 0; font-size: 12px; font-weight: 500; }
        .portal-report-format input { width: auto; margin: 0; accent-color: var(--msme-green); }
        .portal-report-card .button { width: fit-content; }
        @media (max-width: 640px) { .portal-report-grid { grid-template-columns: 1fr; } }
    </style>
@endsection

@section('content')
    <div class="portal-page">
        <section class="portal-page-heading">
            <h1>Reports &amp; Certifications</h1>
            <p>Generate a report of your current profile or download your digital MSME profile certificate.</p>
        </section>

        <div class="portal-report-grid">
            <article class="card portal-report-card">
                <h2>Business Progress Report</h2>
                <p>Generate a report of your current MSME profile and business progress.</p>
                <form action="{{ route('reports.business-progress') }}" method="GET">
                    <div class="portal-report-format" aria-label="Business progress report format">
                        <label><input type="radio" name="format" value="pdf" checked> PDF</label>
                        <label><input type="radio" name="format" value="csv"> CSV</label>
                    </div>
                    <button type="submit">Generate report</button>
                </form>
            </article>
            <article class="card portal-report-card">
                <h2>Digital MSME Profile Certificate</h2>
                <p>Download a certificate that may support grant applications, private loans, or recognition programs.</p>
                <a class="button" href="{{ route('reports.digital-certificate') }}">Download certificate</a>
            </article>
        </div>
    </div>
@endsection
