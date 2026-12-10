@extends('layouts.app', ['title' => 'Complete business profile', 'brand' => auth()->user()->business_name, 'mainClass' => 'profile-main'])

@section('head')
    <style>
        main.profile-main { width: min(100% - 32px, 900px); }
        .profile-card { padding: clamp(20px, 4vw, 36px); }
        .profile-section { margin-top: 30px; padding-top: 22px; border-top: 1px solid #d5e0ef; }
        .profile-section h2 { margin: 0 0 4px; font-size: 19px; }
        .profile-section > p { margin: 0 0 14px; font-size: 14px; }
        .profile-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 18px; }
        .profile-grid label, .profile-field-label { display: block; margin: 16px 0 7px; font-size: 14px; font-weight: 650; }
        .profile-grid input, .profile-grid select, .profile-grid textarea, .profile-card input[type="file"], .profile-card textarea, .profile-card select { width: 100%; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; background: #fff; font: inherit; }
        .profile-card textarea { min-height: 100px; resize: vertical; }
        .profile-card input[type="file"] { padding: 8px; }
        .profile-card input[type="checkbox"] { width: auto; margin: 3px 8px 0 0; }
        .check-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 12px; }
        .check-grid label { display: flex; align-items: flex-start; margin: 0; font-weight: 500; }
        .file-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 18px; }
        .file-grid label { display: block; margin: 16px 0 7px; font-size: 14px; font-weight: 650; }
        .file-help { display: block; margin-top: 6px; color: #738096; font-size: 12px; font-weight: 400; }
        .privacy-notice { padding: 16px; border: 1px solid #dfe6f0; border-left: 3px solid var(--msme-gold); border-radius: 10px; background: #f5f8f2; color: #39465b; font-size: 13px; line-height: 1.6; }
        .privacy-notice p { margin: 8px 0; }
        .privacy-notice ul { margin: 8px 0; padding-left: 20px; }
        .privacy-consent { display: flex; align-items: flex-start; gap: 9px; margin-top: 14px; font-size: 14px; line-height: 1.5; }
        .privacy-consent input { flex: none; margin: 4px 0 0; }
        .profile-submit { margin-top: 26px; width: 100%; min-height: 48px; background: var(--msme-green); }
        body.business-owner-portal main.profile-main input:not([type="checkbox"]):focus, body.business-owner-portal main.profile-main select:focus, body.business-owner-portal main.profile-main textarea:focus { border-color: var(--msme-green); outline: 3px solid rgb(19 98 15 / 16%); outline-offset: 1px; }
        @media (max-width: 600px) { .profile-grid, .file-grid, .check-grid { grid-template-columns: 1fr; } }
    </style>
@endsection

@section('content')
    <section class="card profile-card">
        <h1>Complete your business profile</h1>
        <p>Tell us about {{ auth()->user()->business_name }}. You’ll go to your dashboard once your profile is saved.</p>
        <form method="POST" action="{{ route('business-profile.store') }}" enctype="multipart/form-data">
            @csrf

            <section class="profile-section" aria-labelledby="business-details-heading">
                <h2 id="business-details-heading">Asset and Employment Details</h2>
                <div class="profile-grid">
                    <div>
                        <label for="business_type">Business type</label>
                        <select id="business_type" name="business_type" required>
                            <option value="">Select a business type</option>
                            @foreach ($businessTypes as $type)
                                <option value="{{ $type }}" @selected(old('business_type') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="year_established">Year established</label>
                        <input id="year_established" name="year_established" type="date" max="{{ now()->toDateString() }}" value="{{ old('year_established') }}" required aria-describedby="year-help">
                        <span class="file-help" id="year-help">Choose a date in the calendar; only its year will be saved.</span>
                    </div>
                    <div>
                        <label for="total_assets">Total assets</label>
                        <input id="total_assets" name="total_assets" type="number" min="0" step="0.01" value="{{ old('total_assets') }}" required>
                        <span class="file-help">Enterprise size tags are based on total assets excluding land value.</span>
                    </div>
                    <div>
                        <label for="annual_gross_sales">Annual gross sales (last calendar year)</label>
                        <input id="annual_gross_sales" name="annual_gross_sales" type="number" min="0" step="0.01" value="{{ old('annual_gross_sales') }}" required>
                    </div>
                    <div>
                        <label for="employee_count">Number of employees (regular + contractual)</label>
                        <input id="employee_count" name="employee_count" type="number" min="0" step="1" value="{{ old('employee_count') }}" required>
                    </div>
                </div>
            </section>

            <section class="profile-section" aria-labelledby="operations-heading">
                <h2 id="operations-heading">Operations and Growth Info</h2>
                <div class="profile-grid">
                    <div>
                        <label for="business_activity">Business activities</label>
                        <select id="business_activity" name="business_activity" required>
                            <option value="">Select a business activity</option>
                            @foreach ($businessActivities as $activity)
                                <option value="{{ $activity }}" @selected(old('business_activity') === $activity)>{{ $activity }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="business-activity-other-field" @if (old('business_activity') !== 'Other') hidden @endif>
                        <label for="business_activity_other">If Other, please specify</label>
                        <input id="business_activity_other" name="business_activity_other" type="text" value="{{ old('business_activity_other') }}">
                    </div>
                    <div>
                        <label for="main_market">Main markets</label>
                        <select id="main_market" name="main_market" required>
                            <option value="">Select a main market</option>
                            @foreach ($markets as $market)
                                <option value="{{ $market }}" @selected(old('main_market') === $market)>{{ $market }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <span class="profile-field-label">Key challenges</span>
                <div class="check-grid">
                    @foreach ($challenges as $challenge)
                        <label><input type="checkbox" name="challenges[]" value="{{ $challenge }}" @checked(in_array($challenge, (array) old('challenges', []), true))>{{ $challenge }}</label>
                    @endforeach
                </div>
                <div id="challenge-other-field" @if (!in_array('Other', (array) old('challenges', []), true)) hidden @endif>
                    <label for="challenge_other">If Other, please specify</label>
                    <input id="challenge_other" name="challenge_other" type="text" value="{{ old('challenge_other') }}">
                </div>

                <label for="product_service_updates">Product or service updates <span class="muted">(Optional)</span></label>
                <textarea id="product_service_updates" name="product_service_updates" maxlength="5000" placeholder="Describe your current products or services and any updates.">{{ old('product_service_updates') }}</textarea>

                <span class="profile-field-label">Production inputs</span>
                <div class="check-grid">
                    @foreach ($productionInputs as $input)
                        <label><input @if ($input === 'Other') id="production-input-other-checkbox" @endif type="checkbox" name="production_inputs[]" value="{{ $input }}" @checked(in_array($input, (array) old('production_inputs', []), true))>{{ $input }}</label>
                    @endforeach
                </div>
                <div id="production-input-other-field" @if (!in_array('Other', (array) old('production_inputs', []), true)) hidden @endif>
                    <label for="production_input_other">If Other, please specify</label>
                    <input id="production_input_other" name="production_input_other" type="text" value="{{ old('production_input_other') }}">
                </div>

                <span class="profile-field-label">Agencies your business has used <span class="muted">(Optional)</span></span>
                <p class="file-help">Select agencies your business has received support from. This helps the program report service use.</p>
                <div class="check-grid">
                    @foreach ($agencies as $agency)
                        <label><input type="checkbox" name="agency_ids[]" value="{{ $agency->id }}" @checked(in_array((string) $agency->id, (array) old('agency_ids', []), true))>{{ $agency->name }}</label>
                    @endforeach
                </div>
            </section>

            <section class="profile-section" aria-labelledby="documents-heading">
                <h2 id="documents-heading">Business documents</h2>
                <p>Upload PDF or photo files (JPG, JPEG, or PNG). Each file can be up to 10 MB.</p>
                <div class="file-grid">
                    <div>
                        <label for="document_permit">Mayor’s Permit / Barangay Business Clearance <span class="muted">(Optional)</span></label>
                        <input id="document_permit" name="documents[permit]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                    </div>
                    <div>
                        <label for="document_registration">DTI / SEC / CDA Registration <span aria-label="Required">*</span></label>
                        <input id="document_registration" name="documents[registration]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                    </div>
                    <div>
                        <label for="document_owner_id">Valid ID of Business Owner <span aria-label="Required">*</span></label>
                        <input id="document_owner_id" name="documents[owner_id]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                    </div>
                    <div>
                        <label for="document_bmbe">BMBE Certification <span class="muted">(Optional)</span></label>
                        <input id="document_bmbe" name="documents[bmbe]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                    </div>
                    <div>
                        <label for="document_bir">BIR Certificate of Registration <span class="muted">(Optional)</span></label>
                        <input id="document_bir" name="documents[bir]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                    </div>
                    <div>
                        <label for="other_certifications">Other certifications and accreditations <span class="muted">(Optional)</span></label>
                        <input id="other_certifications" name="other_certifications[]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple>
                    </div>
                </div>
            </section>

            <section class="profile-section" aria-labelledby="privacy-heading">
                <h2 id="privacy-heading">Data Privacy Act of 2012 (Republic Act No. 10173)</h2>
                <div class="privacy-notice">
                    <p>The personal information, business information, and documents you provide will be collected and processed by the MSME program administrator to create and manage your business profile, assess business needs, coordinate support, analyze reported agency use in aggregate, prepare reports, and meet legal obligations.</p>
                    <ul>
                        <li>Access is limited to authorized program personnel and service providers who need the information for these purposes. Information may also be disclosed when required by law.</li>
                        <li>Your information will be retained only as long as needed for these purposes or required by applicable retention rules, and will be protected using appropriate safeguards.</li>
                        <li>You may request access to or correction of your information, or raise a privacy concern, by contacting the program administrator.</li>
                    </ul>
                    <p>If you do not consent, we cannot create your business profile.</p>
                </div>
                <label class="privacy-consent" for="privacy_consent">
                    <input id="privacy_consent" name="privacy_consent" type="checkbox" value="1" @checked(old('privacy_consent')) required>
                    <span>I have read this privacy notice and consent to the collection and processing of my information and uploaded documents for the purposes described above.</span>
                </label>
            </section>

            <button class="profile-submit" type="submit">Save business profile</button>
        </form>
    </section>
    <script>
        (() => {
            const activitySelect = document.getElementById('business_activity');
            const otherActivity = document.getElementById('business-activity-other-field');
            const otherActivityInput = document.getElementById('business_activity_other');
            const challengeOtherCheckbox = [...document.querySelectorAll('input[name="challenges[]"]')]
                .find((checkbox) => checkbox.value === 'Other');
            const challengeOtherField = document.getElementById('challenge-other-field');
            const challengeOtherInput = document.getElementById('challenge_other');
            const productionInputOtherCheckbox = document.getElementById('production-input-other-checkbox');
            const productionInputOtherField = document.getElementById('production-input-other-field');
            const productionInputOtherInput = document.getElementById('production_input_other');
            const updateOtherActivity = () => {
                const isOther = activitySelect.value === 'Other';
                otherActivity.hidden = !isOther;
                otherActivityInput.required = isOther;
            };
            const updateOtherChallenge = () => {
                challengeOtherField.hidden = !challengeOtherCheckbox.checked;
                challengeOtherInput.required = challengeOtherCheckbox.checked;
                if (!challengeOtherCheckbox.checked) {
                    challengeOtherInput.value = '';
                }
            };
            const updateOtherProductionInput = () => {
                productionInputOtherField.hidden = !productionInputOtherCheckbox.checked;
                productionInputOtherInput.required = productionInputOtherCheckbox.checked;
                if (!productionInputOtherCheckbox.checked) {
                    productionInputOtherInput.value = '';
                }
            };
            activitySelect.addEventListener('change', updateOtherActivity);
            challengeOtherCheckbox.addEventListener('change', updateOtherChallenge);
            productionInputOtherCheckbox.addEventListener('change', updateOtherProductionInput);
            updateOtherActivity();
            updateOtherChallenge();
            updateOtherProductionInput();
        })();
    </script>
@endsection
