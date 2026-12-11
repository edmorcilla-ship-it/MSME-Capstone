@extends('layouts.app', ['title' => $service->name, 'mainClass' => 'dashboard-main'])

@section('content')
    <div class="portal-page">
        <header class="portal-page-heading">
            <div><h1>{{ $service->name }}</h1><p>{{ $service->agency->name }} · {{ str($service->category)->replace('_', ' ')->title() }}</p></div>
            <a class="button secondary" href="{{ route('business-support.recommendations') }}">Back to programs</a>
        </header>

        <section class="card service-detail">
            <div>
                <h2>About this program</h2>
                <p class="service-description">{{ $service->description }}</p>
            </div>
            <div>
                <h2>Why it may fit your business</h2>
                <ul>@foreach ($reasons as $reason)<li>{{ $reason }}</li>@endforeach</ul>
            </div>
            <div>
                <h2>Eligibility requirements</h2>
                @forelse ($service->eligibilityRequirements as $requirement)
                    <ul>
                        @foreach ($requirement->criteria as $key => $value)
                            <li><strong>{{ str($key)->replace('_', ' ')->title() }}:</strong> {{ $value }}</li>
                        @endforeach
                    </ul>
                @empty
                    <p>The agency has not listed structured eligibility criteria. Contact the agency to confirm eligibility.</p>
                @endforelse
            </div>
            <div>
                <h2>Documents to prepare</h2>
                @if ($service->required_documents)
                    <ul>@foreach ($service->required_documents as $document)<li>{{ $document }}</li>@endforeach</ul>
                @else
                    <p>Contact the agency to confirm which documents are needed.</p>
                @endif
            </div>
            <div>
                <h2>Application process</h2>
                <p class="service-description">{{ $service->application_process ?: 'Contact the agency for application instructions.' }}</p>
            </div>
            <div>
                <h2>Agency contact</h2>
                <p>{{ $service->contact_person ?: 'Contact the agency directly for assistance.' }}</p>
            </div>
            <div class="service-actions">
                <form method="POST" action="{{ route('business-support.referral-request', $service) }}" onsubmit="return confirm('Send a referral request to this agency?');">
                    @csrf
                    <button class="button" type="submit">Request a referral</button>
                </form>
                <a class="button secondary" href="{{ route('business-support.referrals.index') }}">View my referrals</a>
            </div>
        </section>
    </div>
@endsection

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; color: #64738a; font-size: 13px; }
        .service-detail { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 23px; }
        .service-detail h2 { margin: 0 0 9px; font-size: 16px; }
        .service-detail p, .service-detail li { color: #526277; font-size: 13px; line-height: 1.6; }
        .service-detail p { margin: 0; }
        .service-detail ul { margin: 0; padding-left: 19px; }
        .service-description { white-space: pre-line; }
        .service-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; grid-column: 1 / -1; padding-top: 16px; border-top: 1px solid #e8edf4; }
        @media (max-width: 600px) { .service-detail { grid-template-columns: 1fr; } .service-actions { grid-column: auto; } }
    </style>
@endsection
