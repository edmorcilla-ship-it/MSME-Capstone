@php
    $editing = $businessProfile->exists;
    $selectedChallenges = (array) old('challenges', $businessProfile->key_challenges ?? []);
    $selectedInputs = (array) old('production_inputs', $businessProfile->production_inputs ?? []);
    $selectedAgencyIds = array_map('strval', (array) old('agency_ids', $businessProfile->usedAgencies->pluck('id')->all()));
@endphp

@extends('layouts.app', ['title' => $editing ? 'Edit business' : 'Add business'])

@section('head')
    <style>
        .admin-form { max-width: 900px; margin: 0 auto; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 18px; }
        .form-grid .wide { grid-column: 1 / -1; }
        .admin-form textarea { width: 100%; min-height: 100px; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; font: inherit; resize: vertical; }
        .check-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 10px; }
        .check-grid label { display: flex; align-items: center; gap: 7px; margin: 0; font-weight: 500; }
        .check-grid input { width: auto; }
        .form-actions { display: flex; gap: 10px; margin-top: 24px; }
        .field-help { color: #738096; font-size: 12px; }
        .document-list { margin: 8px 0 0; padding-left: 20px; font-size: 13px; }
        .owner-record { margin: 18px 0 24px; padding: 18px; border: 1px solid #e3e9f2; border-radius: 10px; background: #fbfcfe; }
        .owner-record h2 { margin: 0 0 4px; font-size: 16px; }
        .owner-record > p { margin: 0; }
        .owner-image-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 14px; }
        .owner-image-card { min-width: 0; margin: 0; }
        .owner-image-card figcaption { margin-bottom: 7px; font-size: 12px; font-weight: 650; }
        .owner-image-preview { display: grid; height: 130px; place-items: center; overflow: hidden; border: 1px dashed #cbd4e2; border-radius: 8px; background: #f0f4fa; color: #738096; font-size: 12px; }
        .owner-image-preview img { width: 100%; height: 100%; object-fit: cover; }
        .consent-confirmation { display: flex; align-items: flex-start; gap: 9px; margin-top: 18px; font-weight: 500; }
        .consent-confirmation input { flex: none; width: auto; margin: 4px 0 0; }
        @media (max-width: 620px) { .form-grid, .check-grid, .owner-image-grid { grid-template-columns: 1fr; } .form-grid .wide { grid-column: auto; } }
    </style>
@endsection

@section('content')
    <section class="card admin-form">
        <h1>{{ $editing ? 'Edit business profile' : 'Add a business profile' }}</h1>
        <p>Manage registration details and support information for the business.</p>

        @if ($editing && $businessProfile->user)
            <section class="owner-record" aria-labelledby="owner-record-heading">
                <h2 id="owner-record-heading">Business owner account</h2>
                <p><strong>{{ $businessProfile->user->name }}</strong> <span class="muted">· {{ $businessProfile->user->email }}</span></p>
                <p><a class="button secondary" href="{{ route('admin.businesses.document-verifications', $businessProfile) }}">Review document verification</a></p>
                <div class="owner-image-grid">
                    <figure class="owner-image-card">
                        <figcaption>Profile picture</figcaption>
                        <div class="owner-image-preview">
                            @if ($businessProfile->user->profile_picture_path)
                                <img src="{{ route('admin.users.image', ['user' => $businessProfile->user, 'imageType' => 'profile']) }}" alt="Profile picture of {{ $businessProfile->user->name }}">
                            @else
                                <span>No profile picture uploaded</span>
                            @endif
                        </div>
                    </figure>
                    <figure class="owner-image-card">
                        <figcaption>Welcome background picture</figcaption>
                        <div class="owner-image-preview">
                            @if ($businessProfile->user->profile_background_path)
                                <img src="{{ route('admin.users.image', ['user' => $businessProfile->user, 'imageType' => 'background']) }}" alt="Welcome background uploaded by {{ $businessProfile->user->name }}">
                            @else
                                <span>No background picture uploaded</span>
                            @endif
                        </div>
                    </figure>
                </div>
            </section>
        @endif

        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.businesses.update', $businessProfile) : route('admin.businesses.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            @unless ($editing)
                <label for="user_id">Link existing account <span class="field-help">(optional)</span></label>
                <select id="user_id" name="user_id">
                    <option value="">Create a new owner login instead</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) old('user_id') === (string) $user->id)>
                            {{ $user->business_name }} — {{ $user->name }} ({{ $user->email }})
                        </option>
                    @endforeach
                </select>
                @if ($users->isNotEmpty())
                    <p class="field-help">Choose an existing account to attach this profile, or leave this blank to create a new owner login.</p>
                @else
                    <p class="field-help">No existing accounts are available. Enter new owner login details below.</p>
                @endif
                <div class="form-grid">
                    <div class="wide">
                        <h2>Create owner login</h2>
                        <p class="field-help">Required when no existing account is selected. The new account will be approved and ready to use.</p>
                    </div>
                    <div>
                        <label for="owner_given_name">Given name</label>
                        <input id="owner_given_name" name="owner_given_name" type="text" maxlength="255" value="{{ old('owner_given_name') }}" autocomplete="given-name">
                    </div>
                    <div>
                        <label for="owner_last_name">Last name</label>
                        <input id="owner_last_name" name="owner_last_name" type="text" maxlength="255" value="{{ old('owner_last_name') }}" autocomplete="family-name">
                    </div>
                    <div>
                        <label for="email">Owner email</label>
                        <input id="email" name="email" type="email" maxlength="255" value="{{ old('email') }}" autocomplete="email">
                    </div>
                    <div>
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password">
                    </div>
                    <div>
                        <label for="password_confirmation">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password">
                    </div>
                </div>
            @endunless

            <div class="form-grid">
                <div class="wide">
                    <label for="business_name">Business name</label>
                    <input id="business_name" name="business_name" type="text" maxlength="255" value="{{ old('business_name', $businessProfile->user?->business_name) }}" required>
                </div>
                <div>
                    <label for="business_type">Business type</label>
                    <select id="business_type" name="business_type" required>
                        <option value="">Select a business type</option>
                        @foreach ($businessTypes as $type)
                            <option value="{{ $type }}" @selected(old('business_type', $businessProfile->business_type) === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="established_year">Year established</label>
                    <input id="established_year" name="established_year" type="number" min="1800" max="{{ now()->year }}" value="{{ old('established_year', $businessProfile->established_year) }}" required>
                </div>
                <div>
                    <label for="total_assets">Total assets</label>
                    <input id="total_assets" name="total_assets" type="number" min="0" step="0.01" value="{{ old('total_assets', $businessProfile->total_assets) }}" required>
                </div>
                <div>
                    <label for="annual_gross_sales">Annual gross sales (last calendar year)</label>
                    <input id="annual_gross_sales" name="annual_gross_sales" type="number" min="0" step="0.01" value="{{ old('annual_gross_sales', $businessProfile->annual_gross_sales) }}" required>
                </div>
                <div>
                    <label for="employee_count">Number of employees</label>
                    <input id="employee_count" name="employee_count" type="number" min="0" step="1" value="{{ old('employee_count', $businessProfile->employee_count) }}" required>
                </div>
                <div>
                    <label for="business_activity">Business activity</label>
                    <select id="business_activity" name="business_activity" required>
                        <option value="">Select an activity</option>
                        @foreach ($businessActivities as $activity)
                            <option value="{{ $activity }}" @selected(old('business_activity', $businessProfile->business_activity) === $activity)>{{ $activity }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="business-activity-other-field" @if (old('business_activity', $businessProfile->business_activity) !== 'Other') hidden @endif>
                    <label for="business_activity_other">Specify other activity</label>
                    <input id="business_activity_other" name="business_activity_other" type="text" maxlength="255" value="{{ old('business_activity_other', $businessProfile->business_activity_other) }}">
                </div>
                <div>
                    <label for="main_market">Main market</label>
                    <select id="main_market" name="main_market" required>
                        <option value="">Select a market</option>
                        @foreach (['Local', 'Regional', 'Export'] as $market)
                            <option value="{{ $market }}" @selected(old('main_market', $businessProfile->main_market) === $market)>{{ $market }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="wide">
                    <label>Key challenges</label>
                    <div class="check-grid">
                        @foreach ($challenges as $challenge)
                            <label><input type="checkbox" name="challenges[]" value="{{ $challenge }}" @checked(in_array($challenge, $selectedChallenges, true))>{{ $challenge }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="wide">
                    <label for="challenge_other">If Other, specify challenge</label>
                    <input id="challenge_other" name="challenge_other" type="text" maxlength="255" value="{{ old('challenge_other', $businessProfile->challenge_other) }}">
                </div>
                <div class="wide">
                    <label for="product_service_updates">Product or service updates</label>
                    <textarea id="product_service_updates" name="product_service_updates" maxlength="5000">{{ old('product_service_updates', $businessProfile->product_service_updates) }}</textarea>
                </div>
                <div class="wide">
                    <label>Production inputs</label>
                    <div class="check-grid">
                        @foreach ($productionInputs as $input)
                            <label><input type="checkbox" name="production_inputs[]" value="{{ $input }}" @checked(in_array($input, $selectedInputs, true))>{{ $input }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="wide">
                    <label for="production_input_other">If Other, specify production input</label>
                    <input id="production_input_other" name="production_input_other" type="text" maxlength="255" value="{{ old('production_input_other', $businessProfile->production_input_other) }}">
                </div>
                <div class="wide">
                    <label>Agencies the business has used <span class="field-help">(Optional)</span></label>
                    <div class="check-grid">
                        @foreach ($agencies as $agency)
                            <label><input type="checkbox" name="agency_ids[]" value="{{ $agency->id }}" @checked(in_array((string) $agency->id, $selectedAgencyIds, true))>{{ $agency->name }}@unless ($agency->is_active) (inactive)@endunless</label>
                        @endforeach
                    </div>
                </div>
                <div class="wide">
                    <label>Business documents</label>
                    <p class="field-help">PDF or image files (JPG, JPEG, PNG), up to 10 MB per file. Adding a replacement keeps the latest file.</p>
                    @if ($editing)
                        @php($currentDocuments = $businessProfile->documents ?? [])
                        <ul class="document-list">
                            @foreach (['permit' => 'Business permit', 'registration' => 'DTI / SEC / CDA registration', 'owner_id' => 'Owner ID', 'bmbe' => 'BMBE certification', 'bir' => 'BIR registration'] as $documentKey => $documentLabel)
                                @if (!empty($currentDocuments[$documentKey]))
                                    <li><a href="{{ route('admin.businesses.documents.download', [$businessProfile, $documentKey]) }}">{{ $documentLabel }}</a></li>
                                @endif
                            @endforeach
                            @foreach (($currentDocuments['other_certifications'] ?? []) as $index => $path)
                                <li><a href="{{ route('admin.businesses.documents.download', [$businessProfile, 'other_certification_'.$index]) }}">Other certification {{ $index + 1 }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="form-grid">
                        @foreach ([
                            'permit' => ['Business permit / clearance', false],
                            'registration' => ['DTI / SEC / CDA registration', ! $editing],
                            'owner_id' => ['Valid ID of business owner', ! $editing],
                            'bmbe' => ['BMBE certification', false],
                            'bir' => ['BIR certificate of registration', false],
                        ] as $documentKey => [$documentLabel, $required])
                            <div>
                                <label for="document_{{ $documentKey }}">{{ $documentLabel }} @if ($required)<span aria-label="Required">*</span>@endif</label>
                                <input id="document_{{ $documentKey }}" name="documents[{{ $documentKey }}]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" @required($required)>
                            </div>
                        @endforeach
                        <div>
                            <label for="other_certifications">Other certifications</label>
                            <input id="other_certifications" name="other_certifications[]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple>
                        </div>
                    </div>
                </div>
            </div>

            @unless ($editing)
                <label class="consent-confirmation" for="privacy_consent">
                    <input id="privacy_consent" name="privacy_consent" type="checkbox" value="1" @checked(old('privacy_consent')) required>
                    <span>I confirm the business owner has reviewed the privacy notice and consented to the collection and processing of their information and documents.</span>
                </label>
            @endunless

            <div class="form-actions">
                <button type="submit">{{ $editing ? 'Save changes' : 'Create business profile' }}</button>
                <a class="button secondary" href="{{ route('admin.businesses.index') }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
