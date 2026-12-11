@extends('layouts.app', ['title' => 'Edit Business Profile', 'brand' => auth()->user()->business_name, 'mainClass' => 'dashboard-main'])

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .edit-profile-form { display: grid; gap: 22px; }
        .edit-profile-section { padding-top: 20px; border-top: 1px solid #e8edf4; }
        .edit-profile-section:first-child { padding-top: 0; border-top: 0; }
        .edit-profile-section h2 { margin: 0 0 5px; font-size: 17px; }
        .edit-profile-section > p { margin: 0 0 12px; font-size: 12px; }
        .edit-profile-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 18px; }
        .edit-profile-grid label, .edit-profile-label { display: block; margin: 15px 0 7px; font-size: 13px; font-weight: 650; }
        .edit-profile-form input:not([type="checkbox"]):not([type="file"]), .edit-profile-form select, .edit-profile-form textarea { width: 100%; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; background: #fff; font: inherit; }
        .edit-profile-form textarea { min-height: 100px; resize: vertical; }
        .edit-profile-form input[type="file"] { width: 100%; padding: 8px; border: 1px solid #cbd4e2; border-radius: 8px; background: #fff; font: inherit; }
        .edit-profile-help { display: block; margin-top: 6px; color: #738096; font-size: 11px; line-height: 1.5; }
        .edit-check-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; margin-top: 10px; }
        .edit-check-grid label { display: flex; align-items: flex-start; gap: 8px; margin: 0; font-size: 13px; font-weight: 500; }
        .edit-check-grid input { width: auto; flex: none; margin: 3px 0 0; padding: 0; border: 0; border-radius: 0; background: transparent; }
        .image-upload-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 14px; }
        .image-upload-card { display: grid; align-content: start; gap: 10px; min-width: 0; padding: 14px; border: 1px solid #e3e9f2; border-radius: 11px; background: #fbfcfe; }
        .image-upload-card h3 { margin: 0; font-size: 14px; }
        .image-preview { display: grid; min-height: 130px; place-items: center; overflow: hidden; border: 1px dashed #cbd4e2; border-radius: 9px; background: #f0f4fa; color: #738096; font-size: 12px; }
        .image-preview img { display: block; width: 100%; max-height: 210px; object-fit: cover; }
        .image-preview img[hidden] { display: none; }
        .image-preview.profile-preview { width: 130px; height: 130px; min-height: 0; justify-self: center; border-radius: 50%; }
        .image-preview.profile-preview img { width: 100%; height: 100%; }
        .image-picker-button { justify-self: start; }
        .image-picker-button[hidden] { display: none; }
        .image-upload-card input[type="file"][hidden], .image-upload-card label[hidden] { display: none; }
        .image-crop-dialog { width: min(760px, calc(100vw - 28px)); max-height: 90vh; overflow-y: auto; padding: 22px; border: 0; border-radius: 16px; box-shadow: 0 22px 70px rgb(10 25 48 / 35%); color: #172033; }
        .image-crop-dialog::backdrop { background: rgb(10 25 48 / 68%); }
        .image-crop-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; }
        .image-crop-heading h2 { margin: 0; font-size: 20px; }
        .image-crop-heading p { margin: 5px 0 16px; font-size: 13px; }
        .image-crop-heading button { padding: 8px 11px; }
        .image-crop-stage { position: relative; display: grid; width: 100%; aspect-ratio: 2.8 / 1; place-items: center; overflow: hidden; border: 1px solid #253b5a; border-radius: 10px; background: #0e1e33; cursor: grab; touch-action: none; }
        .image-crop-stage.is-profile { width: min(100%, 340px); aspect-ratio: 1; margin: 0 auto; border-radius: 50%; }
        .image-crop-stage:active { cursor: grabbing; }
        .image-crop-stage img { position: absolute; top: 0; left: 0; max-width: none; max-height: none; user-select: none; pointer-events: none; }
        .image-crop-controls { display: grid; gap: 8px; margin-top: 16px; }
        .image-crop-controls label { margin: 0; font-size: 13px; }
        .image-crop-controls input[type="range"] { width: 100%; padding: 0; border: 0; background: transparent; }
        .image-crop-nudges { display: flex; justify-content: center; gap: 8px; }
        .image-crop-nudges button { padding: 7px 10px; background: #e9eef8; color: #263b69; font-size: 12px; }
        .image-crop-status { min-height: 20px; margin: 10px 0 0; color: #a32132; font-size: 12px; }
        .image-crop-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px; }
        .edit-profile-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .edit-profile-actions .button { width: fit-content; }
        .edit-profile-section > .edit-profile-help { margin: 8px 0 0; }
        @media (max-width: 700px) { .image-upload-grid { grid-template-columns: 1fr; } }
        @media (max-width: 560px) { .portal-page-heading { flex-direction: column; } .edit-profile-grid, .edit-check-grid { grid-template-columns: 1fr; } }
    </style>
@endsection

@section('content')
    <div class="portal-page">
        <section class="portal-page-heading">
            <div>
                <h1>Edit Business Profile</h1>
                <p>Update your registered business information and the images shown on your dashboard.</p>
            </div>
        </section>

        <section class="card">
            <form class="edit-profile-form" method="POST" action="{{ route('business-profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <section class="edit-profile-section" aria-labelledby="edit-owner-details-heading">
                    <h2 id="edit-owner-details-heading">Business owner details</h2>
                    <p class="edit-profile-help">Your name and profile images are shown in your account and updated in the admin business record.</p>
                    <div class="edit-profile-grid">
                        <div>
                            <label for="given_name">Given name</label>
                            <input id="given_name" name="given_name" type="text" maxlength="255" value="{{ old('given_name', auth()->user()->given_name) }}" autocomplete="given-name" required>
                        </div>
                        <div>
                            <label for="last_name">Last name</label>
                            <input id="last_name" name="last_name" type="text" maxlength="255" value="{{ old('last_name', auth()->user()->last_name) }}" autocomplete="family-name" required>
                        </div>
                        <div>
                            <label for="suffix">Suffix <span class="muted">(Optional)</span></label>
                            <select id="suffix" name="suffix">
                                <option value="">None</option>
                                @foreach (['Jr.', 'Sr.', 'II', 'III', 'IV', 'V'] as $suffix)
                                    <option value="{{ $suffix }}" @selected(old('suffix', auth()->user()->suffix) === $suffix)>{{ $suffix }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                <section class="edit-profile-section" aria-labelledby="edit-contact-location-heading">
                    <h2 id="edit-contact-location-heading">Contact and location</h2>
                    <p class="edit-profile-help">Keep your account contact details and business address current so agencies can reach you and match local programs.</p>
                    <div class="edit-profile-grid">
                        <div>
                            <label for="email">Email address</label>
                            <input id="email" name="email" type="email" maxlength="255" value="{{ old('email', auth()->user()->email) }}" autocomplete="email" required>
                        </div>
                        <div>
                            <label for="mobile_number">Mobile number</label>
                            <input id="mobile_number" name="mobile_number" type="tel" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" value="{{ old('mobile_number', auth()->user()->mobile_number) }}" autocomplete="tel" required>
                        </div>
                        <div>
                            <label for="province">Province</label>
                            <input id="province" name="province" type="text" maxlength="255" value="{{ old('province', auth()->user()->province) }}" required>
                        </div>
                        <div>
                            <label for="municipality">Municipality / City</label>
                            <input id="municipality" name="municipality" type="text" maxlength="255" value="{{ old('municipality', auth()->user()->municipality) }}" required>
                        </div>
                        <div>
                            <label for="barangay">Barangay</label>
                            <input id="barangay" name="barangay" type="text" maxlength="255" value="{{ old('barangay', auth()->user()->barangay) }}" required>
                        </div>
                        <div>
                            <label for="latitude">Latitude <span class="muted">(Optional)</span></label>
                            <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', auth()->user()->latitude) }}">
                        </div>
                        <div>
                            <label for="longitude">Longitude <span class="muted">(Optional)</span></label>
                            <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', auth()->user()->longitude) }}">
                        </div>
                    </div>
                </section>

                <section class="edit-profile-section" aria-labelledby="edit-business-details-heading">
                    <h2 id="edit-business-details-heading">Business details</h2>
                    <div class="edit-profile-grid">
                        <div>
                            <label for="business_name">Business name</label>
                            <input id="business_name" name="business_name" type="text" maxlength="255" value="{{ old('business_name', auth()->user()->business_name) }}" required>
                        </div>
                        <div>
                            <label for="business_type">Business type</label>
                            <select id="business_type" name="business_type" required>
                                @foreach ($businessTypes as $type)
                                    <option value="{{ $type }}" @selected(old('business_type', $profile->business_type) === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="year_established">Year established</label>
                            <input id="year_established" name="year_established" type="number" min="1" max="{{ now()->year }}" step="1" value="{{ old('year_established', $profile->established_year) }}" required>
                        </div>
                        <div>
                            <label for="total_assets">Total assets</label>
                            <input id="total_assets" name="total_assets" type="number" min="0" step="0.01" value="{{ old('total_assets', $profile->total_assets) }}" required>
                            <span class="edit-profile-help">Enterprise size is based on total assets, excluding land value.</span>
                        </div>
                        <div>
                            <label for="annual_gross_sales">Annual gross sales (last calendar year)</label>
                            <input id="annual_gross_sales" name="annual_gross_sales" type="number" min="0" step="0.01" value="{{ old('annual_gross_sales', $profile->annual_gross_sales) }}" required>
                        </div>
                        <div>
                            <label for="employee_count">Employees (regular + contractual)</label>
                            <input id="employee_count" name="employee_count" type="number" min="0" step="1" value="{{ old('employee_count', $profile->employee_count) }}" required>
                        </div>
                        <div>
                            <label for="business_activity">Business activity</label>
                            <select id="business_activity" name="business_activity" required>
                                @foreach ($businessActivities as $activity)
                                    <option value="{{ $activity }}" @selected(old('business_activity', $profile->business_activity) === $activity)>{{ $activity }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="business-activity-other-field">
                            <label for="business_activity_other">If Other, please specify</label>
                            <input id="business_activity_other" name="business_activity_other" type="text" maxlength="255" value="{{ old('business_activity_other', $profile->business_activity_other) }}">
                        </div>
                        <div>
                            <label for="main_market">Main market</label>
                            <select id="main_market" name="main_market" required>
                                @foreach ($markets as $market)
                                    <option value="{{ $market }}" @selected(old('main_market', $profile->main_market) === $market)>{{ $market }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <span class="edit-profile-label">Key challenges</span>
                    <div class="edit-check-grid">
                        @foreach ($challenges as $challenge)
                            <label><input type="checkbox" name="challenges[]" value="{{ $challenge }}" @checked(in_array($challenge, (array) old('challenges', $profile->key_challenges ?? []), true))>{{ $challenge }}</label>
                        @endforeach
                    </div>
                    <div id="challenge-other-field">
                        <label for="challenge_other">If Other, please specify</label>
                        <input id="challenge_other" name="challenge_other" type="text" maxlength="255" value="{{ old('challenge_other', $profile->challenge_other) }}">
                    </div>

                    <label for="product_service_updates">Product or service updates <span class="muted">(Optional)</span></label>
                    <textarea id="product_service_updates" name="product_service_updates" maxlength="5000">{{ old('product_service_updates', $profile->product_service_updates) }}</textarea>

                    <span class="edit-profile-label">Production inputs</span>
                    <div class="edit-check-grid">
                        @foreach ($productionInputs as $input)
                            <label><input type="checkbox" name="production_inputs[]" value="{{ $input }}" @checked(in_array($input, (array) old('production_inputs', $profile->production_inputs ?? []), true))>{{ $input }}</label>
                        @endforeach
                    </div>
                    <div id="production-input-other-field">
                        <label for="production_input_other">If Other, please specify</label>
                        <input id="production_input_other" name="production_input_other" type="text" maxlength="255" value="{{ old('production_input_other', $profile->production_input_other) }}">
                    </div>
                </section>

                <section class="edit-profile-section" aria-labelledby="edit-documents-heading">
                    <h2 id="edit-documents-heading">Business documents and verification</h2>
                    <p class="edit-profile-help">Upload a replacement document if resubmission was requested. PDF, JPG, JPEG, and PNG files up to 10 MB per file are accepted. Each upload is processed separately and must still be reviewed by an administrator.</p>
                    @if ($profile->documentVerifications->isNotEmpty())
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Document</th><th>Status</th><th>Feedback</th><th>File</th></tr></thead>
                                <tbody>
                                    @foreach ($profile->documentVerifications as $verification)
                                        <tr>
                                            <td>{{ $verification->label() }}@if ($verification->document_category === 'other_certification') · {{ $verification->original_name }}@endif</td>
                                            <td>{{ $verification->statusLabel() }}@if ($verification->resubmission_requested_at) · Resubmission requested @endif</td>
                                            <td>{{ $verification->feedback ?: 'Awaiting administrator review.' }}</td>
                                            <td><a href="{{ route('business-profile.documents.file', $verification) }}">View document</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    <div class="edit-profile-grid">
                        @foreach ([
                            'permit' => 'Mayor’s Permit / Barangay Business Clearance',
                            'registration' => 'DTI / SEC / CDA Registration',
                            'owner_id' => 'Valid ID of Business Owner',
                            'bmbe' => 'BMBE Certificate',
                            'bir' => 'BIR Certificate of Registration',
                        ] as $documentKey => $documentLabel)
                            <div>
                                <label for="document_{{ $documentKey }}">{{ $documentLabel }} <span class="muted">(Replacement optional)</span></label>
                                <input id="document_{{ $documentKey }}" name="documents[{{ $documentKey }}]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                            </div>
                        @endforeach
                        <div>
                            <label for="other_certifications">Other Certifications and Accreditations <span class="muted">(Optional, multiple files)</span></label>
                            <input id="other_certifications" name="other_certifications[]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple>
                        </div>
                    </div>
                </section>

                <section class="edit-profile-section" aria-labelledby="profile-images-heading">
                    <h2 id="profile-images-heading">Profile and dashboard images</h2>
                    <p>Choose JPG, PNG, or WebP images up to 5 MB. Preview and crop each photo before saving. Your profile picture appears in the account avatar; your background picture appears behind the dashboard welcome message.</p>
                    <div class="image-upload-grid">
                        <article class="image-upload-card">
                            <h3>Profile picture</h3>
                            <div class="image-preview profile-preview" id="profile-picture-preview">
                                @if (auth()->user()->profile_picture_path)
                                    <img data-image-preview src="{{ route('business-profile.image', ['imageType' => 'profile']) }}" alt="Current profile picture">
                                    <span data-image-empty hidden>No profile picture uploaded</span>
                                @else
                                    <img data-image-preview alt="Selected profile picture" hidden>
                                    <span data-image-empty>No profile picture uploaded</span>
                                @endif
                            </div>
                            <button class="button secondary image-picker-button" data-image-picker type="button" hidden>Choose profile picture</button>
                            <label for="profile_picture">Upload or replace profile picture</label>
                            <input id="profile_picture" name="profile_picture" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-input="profile">
                            <span class="edit-profile-help" data-image-status role="status" aria-live="polite"></span>
                        </article>
                        <article class="image-upload-card">
                            <h3>Welcome background picture</h3>
                            <div class="image-preview" id="background-picture-preview">
                                @if (auth()->user()->profile_background_path)
                                    <img data-image-preview src="{{ route('business-profile.image', ['imageType' => 'background']) }}" alt="Current dashboard welcome background">
                                    <span data-image-empty hidden>No background picture uploaded</span>
                                @else
                                    <img data-image-preview alt="Selected welcome background picture" hidden>
                                    <span data-image-empty>No background picture uploaded</span>
                                @endif
                            </div>
                            <button class="button secondary image-picker-button" data-image-picker type="button" hidden>Choose welcome background</button>
                            <label for="background_picture">Upload or replace welcome background</label>
                            <input id="background_picture" name="background_picture" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-input="background">
                            <span class="edit-profile-help" data-image-status role="status" aria-live="polite"></span>
                        </article>
                    </div>
                </section>

                <div class="edit-profile-actions">
                    <button class="button" type="submit">Save changes</button>
                    <a class="button secondary" href="{{ route('business-profile.show') }}">Cancel</a>
                </div>
            </form>
        </section>

        <dialog class="image-crop-dialog" id="image-crop-dialog" aria-labelledby="image-crop-title">
            <div class="image-crop-heading">
                <div>
                    <h2 id="image-crop-title">Adjust photo</h2>
                    <p id="image-crop-instructions">Drag the photo to reposition it, or use the zoom and arrow controls.</p>
                </div>
                <button class="secondary" id="image-crop-close" type="button">Cancel</button>
            </div>
            <div class="image-crop-stage" id="image-crop-stage" aria-label="Photo crop area" aria-describedby="image-crop-instructions">
                <img id="image-crop-source" alt="">
            </div>
            <div class="image-crop-controls">
                <label for="image-crop-zoom">Zoom</label>
                <input id="image-crop-zoom" type="range" min="1" max="3" value="1" step="0.01">
                <div class="image-crop-nudges" aria-label="Move photo within crop">
                    <button type="button" data-image-nudge="left">Move left</button>
                    <button type="button" data-image-nudge="up">Move up</button>
                    <button type="button" data-image-nudge="down">Move down</button>
                    <button type="button" data-image-nudge="right">Move right</button>
                </div>
            </div>
            <p class="image-crop-status" id="image-crop-status" role="status" aria-live="polite"></p>
            <div class="image-crop-actions">
                <button class="secondary" id="image-crop-cancel" type="button">Cancel</button>
                <button id="image-crop-apply" type="button">Use photo</button>
            </div>
        </dialog>
    </div>

    <script>
        (() => {
            const activitySelect = document.getElementById('business_activity');
            const otherActivity = document.getElementById('business-activity-other-field');
            const otherActivityInput = document.getElementById('business_activity_other');
            const otherChallengeCheckbox = [...document.querySelectorAll('input[name="challenges[]"]')]
                .find((checkbox) => checkbox.value === 'Other');
            const otherChallengeField = document.getElementById('challenge-other-field');
            const otherChallengeInput = document.getElementById('challenge_other');
            const otherProductionInputCheckbox = [...document.querySelectorAll('input[name="production_inputs[]"]')]
                .find((checkbox) => checkbox.value === 'Other');
            const otherProductionInputField = document.getElementById('production-input-other-field');
            const otherProductionInput = document.getElementById('production_input_other');
            const updateOtherActivity = () => {
                const isOther = activitySelect.value === 'Other';
                otherActivity.hidden = !isOther;
                otherActivityInput.required = isOther;
            };
            const updateOtherChallenge = () => {
                otherChallengeField.hidden = !otherChallengeCheckbox.checked;
                otherChallengeInput.required = otherChallengeCheckbox.checked;
                if (!otherChallengeCheckbox.checked) otherChallengeInput.value = '';
            };
            const updateOtherProductionInput = () => {
                otherProductionInputField.hidden = !otherProductionInputCheckbox.checked;
                otherProductionInput.required = otherProductionInputCheckbox.checked;
                if (!otherProductionInputCheckbox.checked) otherProductionInput.value = '';
            };
            activitySelect.addEventListener('change', updateOtherActivity);
            otherChallengeCheckbox.addEventListener('change', updateOtherChallenge);
            otherProductionInputCheckbox.addEventListener('change', updateOtherProductionInput);
            updateOtherActivity();
            updateOtherChallenge();
            updateOtherProductionInput();

            const cropDialog = document.getElementById('image-crop-dialog');
            const cropStage = document.getElementById('image-crop-stage');
            const cropSource = document.getElementById('image-crop-source');
            const cropTitle = document.getElementById('image-crop-title');
            const cropZoom = document.getElementById('image-crop-zoom');
            const cropStatus = document.getElementById('image-crop-status');
            const cropApply = document.getElementById('image-crop-apply');
            const imageConfigs = [...document.querySelectorAll('[data-image-input]')].map((input) => {
                const card = input.closest('.image-upload-card');

                return {
                    input,
                    type: input.dataset.imageInput,
                    button: card.querySelector('[data-image-picker]'),
                    label: card.querySelector(`label[for="${input.id}"]`),
                    preview: card.querySelector('[data-image-preview]'),
                    emptyMessage: card.querySelector('[data-image-empty]'),
                    status: card.querySelector('[data-image-status]'),
                    committedFile: null,
                    committedPreviewUrl: null,
                };
            });
            let cropState = null;
            let dragStart = null;

            const assignFile = (input, file) => {
                try {
                    const transfer = new DataTransfer();
                    if (file) transfer.items.add(file);
                    input.files = transfer.files;
                    return true;
                } catch {
                    return false;
                }
            };

            const clampCropPosition = () => {
                if (!cropState) return;
                const stageWidth = cropStage.clientWidth;
                const stageHeight = cropStage.clientHeight;
                const imageWidth = cropSource.naturalWidth * cropState.scale;
                const imageHeight = cropSource.naturalHeight * cropState.scale;
                cropState.x = Math.min(0, Math.max(stageWidth - imageWidth, cropState.x));
                cropState.y = Math.min(0, Math.max(stageHeight - imageHeight, cropState.y));
            };

            const renderCrop = () => {
                if (!cropState) return;
                clampCropPosition();
                cropSource.style.width = `${cropSource.naturalWidth * cropState.scale}px`;
                cropSource.style.height = `${cropSource.naturalHeight * cropState.scale}px`;
                cropSource.style.left = `${cropState.x}px`;
                cropSource.style.top = `${cropState.y}px`;
            };

            const layoutCrop = (preserveCenter = false) => {
                if (!cropState || !cropSource.naturalWidth) return;

                const oldWidth = cropState.stageWidth;
                const oldHeight = cropState.stageHeight;
                const oldScale = cropState.scale;
                const hasPreviousLayout = preserveCenter && oldScale && oldWidth && oldHeight;
                const sourceCenterX = hasPreviousLayout
                    ? (oldWidth / 2 - cropState.x) / oldScale
                    : cropSource.naturalWidth / 2;
                const sourceCenterY = hasPreviousLayout
                    ? (oldHeight / 2 - cropState.y) / oldScale
                    : cropSource.naturalHeight / 2;

                cropState.stageWidth = cropStage.clientWidth;
                cropState.stageHeight = cropStage.clientHeight;
                cropState.baseScale = Math.max(
                    cropState.stageWidth / cropSource.naturalWidth,
                    cropState.stageHeight / cropSource.naturalHeight
                );
                cropState.scale = cropState.baseScale * cropState.zoom;
                cropState.x = cropState.stageWidth / 2 - sourceCenterX * cropState.scale;
                cropState.y = cropState.stageHeight / 2 - sourceCenterY * cropState.scale;
                renderCrop();
            };

            const finishCrop = (file, previewUrl, message) => {
                const state = cropState;
                if (!state) return;

                const config = state.config;
                config.committedFile = file;
                if (config.committedPreviewUrl && config.committedPreviewUrl !== state.sourceUrl) {
                    URL.revokeObjectURL(config.committedPreviewUrl);
                }
                config.committedPreviewUrl = previewUrl;
                config.preview.src = previewUrl;
                config.preview.hidden = false;
                config.emptyMessage.hidden = true;
                config.status.textContent = message;

                cropState = null;
                if (previewUrl !== state.sourceUrl) URL.revokeObjectURL(state.sourceUrl);
                cropDialog.close();
            };

            const cancelCrop = () => {
                if (!cropState) return;
                const state = cropState;
                cropState = null;
                if (!assignFile(state.config.input, state.config.committedFile)) {
                    state.config.input.value = '';
                }
                state.config.status.textContent = 'Photo selection cancelled. Your current picture is unchanged.';
                URL.revokeObjectURL(state.sourceUrl);
                cropDialog.close();
            };

            const startCrop = (config, file) => {
                if (file.size > 5 * 1024 * 1024) {
                    if (!assignFile(config.input, config.committedFile)) config.input.value = '';
                    config.status.textContent = 'Choose an image no larger than 5 MB.';
                    return;
                }

                if (cropState) cancelCrop();

                const sourceUrl = URL.createObjectURL(file);
                cropState = {
                    config,
                    file,
                    sourceUrl,
                    aspect: config.type === 'profile' ? 1 : 2.8,
                    zoom: 1,
                    baseScale: 1,
                    scale: 1,
                    x: 0,
                    y: 0,
                    stageWidth: 0,
                    stageHeight: 0,
                };
                cropSource.onload = () => {
                    if (!cropState || cropState.sourceUrl !== sourceUrl) return;
                    cropTitle.textContent = config.type === 'profile'
                        ? 'Adjust profile picture'
                        : 'Adjust welcome background';
                    cropStage.classList.toggle('is-profile', config.type === 'profile');
                    cropStatus.textContent = '';
                    cropZoom.value = '1';
                    cropDialog.showModal();
                    requestAnimationFrame(() => layoutCrop());
                };
                cropSource.onerror = () => {
                    if (!cropState || cropState.sourceUrl !== sourceUrl) return;
                    cancelCrop();
                    config.status.textContent = 'This image could not be opened. Choose a JPG, PNG, or WebP image.';
                };
                cropSource.src = sourceUrl;
            };

            if (cropDialog && typeof cropDialog.showModal === 'function') {
                imageConfigs.forEach((config) => {
                    config.button.hidden = false;
                    config.input.hidden = true;
                    config.label.hidden = true;
                    config.button.addEventListener('click', () => config.input.click());
                    config.input.addEventListener('change', () => {
                        config.status.textContent = '';
                        const file = config.input.files && config.input.files[0];
                        if (file) startCrop(config, file);
                    });
                });

                cropStage.addEventListener('pointerdown', (event) => {
                    if (!cropState) return;
                    dragStart = {
                        pointerId: event.pointerId,
                        clientX: event.clientX,
                        clientY: event.clientY,
                        x: cropState.x,
                        y: cropState.y,
                    };
                    cropStage.setPointerCapture(event.pointerId);
                });
                cropStage.addEventListener('pointermove', (event) => {
                    if (!cropState || !dragStart || dragStart.pointerId !== event.pointerId) return;
                    cropState.x = dragStart.x + event.clientX - dragStart.clientX;
                    cropState.y = dragStart.y + event.clientY - dragStart.clientY;
                    renderCrop();
                });
                ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((eventName) => {
                    cropStage.addEventListener(eventName, () => {
                        dragStart = null;
                    });
                });

                cropZoom.addEventListener('input', () => {
                    if (!cropState) return;
                    const sourceCenterX = (cropState.stageWidth / 2 - cropState.x) / cropState.scale;
                    const sourceCenterY = (cropState.stageHeight / 2 - cropState.y) / cropState.scale;
                    cropState.zoom = Number(cropZoom.value);
                    cropState.scale = cropState.baseScale * cropState.zoom;
                    cropState.x = cropState.stageWidth / 2 - sourceCenterX * cropState.scale;
                    cropState.y = cropState.stageHeight / 2 - sourceCenterY * cropState.scale;
                    renderCrop();
                });

                cropDialog.querySelectorAll('[data-image-nudge]').forEach((button) => {
                    button.addEventListener('click', () => {
                        if (!cropState) return;
                        const step = 18;
                        if (button.dataset.imageNudge === 'left') cropState.x -= step;
                        if (button.dataset.imageNudge === 'right') cropState.x += step;
                        if (button.dataset.imageNudge === 'up') cropState.y -= step;
                        if (button.dataset.imageNudge === 'down') cropState.y += step;
                        renderCrop();
                    });
                });

                document.getElementById('image-crop-close').addEventListener('click', cancelCrop);
                document.getElementById('image-crop-cancel').addEventListener('click', cancelCrop);
                cropDialog.addEventListener('cancel', (event) => {
                    event.preventDefault();
                    cancelCrop();
                });
                window.addEventListener('resize', () => layoutCrop(true));

                cropApply.addEventListener('click', async () => {
                    if (!cropState) return;
                    const state = cropState;
                    cropApply.disabled = true;
                    cropStatus.textContent = 'Preparing your photo…';

                    try {
                        const sourceWidth = cropStage.clientWidth / state.scale;
                        const sourceHeight = cropStage.clientHeight / state.scale;
                        const sourceX = -state.x / state.scale;
                        const sourceY = -state.y / state.scale;
                        const maxWidth = state.config.type === 'profile' ? 1200 : 1800;
                        const outputWidth = Math.max(1, Math.min(maxWidth, Math.round(sourceWidth)));
                        const outputHeight = Math.max(1, Math.round(outputWidth / state.aspect));
                        const canvas = document.createElement('canvas');
                        canvas.width = outputWidth;
                        canvas.height = outputHeight;
                        const context = canvas.getContext('2d');
                        if (!context) throw new Error('Photo editing is not available in this browser.');

                        context.imageSmoothingEnabled = true;
                        context.imageSmoothingQuality = 'high';
                        context.drawImage(
                            cropSource,
                            sourceX,
                            sourceY,
                            sourceWidth,
                            sourceHeight,
                            0,
                            0,
                            outputWidth,
                            outputHeight
                        );

                        const encode = quality => new Promise(resolve => {
                            canvas.toBlob(resolve, 'image/jpeg', quality);
                        });
                        let blob = await encode(0.88);
                        if (blob && blob.size > 5 * 1024 * 1024) blob = await encode(0.72);
                        if (!blob || blob.size > 5 * 1024 * 1024) {
                            throw new Error('The cropped photo is still larger than 5 MB. Zoom in or choose another image.');
                        }

                        const baseName = state.file.name.replace(/\.[^.]+$/, '') || state.config.type;
                        const croppedFile = new File([blob], `${baseName}-cropped.jpg`, {
                            type: 'image/jpeg',
                            lastModified: Date.now(),
                        });
                        const previewUrl = URL.createObjectURL(croppedFile);

                        if (assignFile(state.config.input, croppedFile)) {
                            finishCrop(croppedFile, previewUrl, 'Crop ready. Select Save changes to upload your photo.');
                        } else {
                            URL.revokeObjectURL(previewUrl);
                            finishCrop(state.file, state.sourceUrl, 'Your browser cannot apply the crop, so the original selected image will be uploaded.');
                        }
                    } catch (error) {
                        cropStatus.textContent = error instanceof Error
                            ? error.message
                            : 'Could not prepare this photo. Please choose another image.';
                    } finally {
                        cropApply.disabled = false;
                    }
                });
            }
        })();
    </script>
@endsection
