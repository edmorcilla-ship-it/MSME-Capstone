@extends('layouts.app', ['title' => 'Admin · Document review'])

@section('head')
    <style>
        .verification-list { display: grid; gap: 16px; }
        .verification-card { overflow: hidden; border: 1px solid #e3e9f2; border-radius: 12px; }
        .verification-heading { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 16px; background: #f7f9fc; }
        .verification-heading h2 { margin: 0 0 4px; font-size: 16px; }
        .verification-heading p { margin: 0; color: #64748b; font-size: 12px; }
        .verification-status { display: inline-flex; align-items: center; padding: 5px 9px; border-radius: 999px; background: #edf2f7; color: #344054; font-size: 11px; font-weight: 750; }
        .verification-status--verified { background: #e8f6ed; color: #17653a; }
        .verification-status--rejected, .verification-status--expired { background: #fff0ef; color: #a32132; }
        .verification-status--needs_review, .verification-status--processing { background: #fff7e6; color: #8a5a00; }
        .verification-body { display: grid; grid-template-columns: minmax(0, 1fr) minmax(250px, .8fr); gap: 18px; padding: 16px; }
        .verification-preview { min-height: 220px; overflow: hidden; border: 1px solid #e3e9f2; border-radius: 9px; background: #f7f9fc; }
        .verification-preview img { display: block; width: 100%; max-height: 520px; object-fit: contain; }
        .verification-preview iframe { display: block; width: 100%; height: 420px; border: 0; }
        .verification-data { display: grid; align-content: start; gap: 12px; }
        .verification-data h3 { margin: 0 0 7px; font-size: 13px; }
        .verification-data dl { display: grid; grid-template-columns: minmax(110px, .7fr) minmax(0, 1.3fr); gap: 7px 10px; margin: 0; font-size: 12px; }
        .verification-data dt { color: #64748b; }
        .verification-data dd { margin: 0; overflow-wrap: anywhere; }
        .verification-data ul { margin: 0; padding-left: 18px; font-size: 12px; line-height: 1.5; }
        .verification-data details { font-size: 12px; }
        .verification-data pre { max-height: 240px; overflow: auto; white-space: pre-wrap; overflow-wrap: anywhere; }
        .verification-review { display: grid; gap: 9px; padding: 16px; border-top: 1px solid #e3e9f2; }
        .verification-review textarea { min-height: 72px; }
        .verification-review-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .verification-review-actions button { padding: 9px 12px; font-size: 12px; }
        .verification-history { padding: 0 16px 16px; }
        .verification-history ol { margin: 8px 0 0; padding-left: 20px; font-size: 12px; }
        @media (max-width: 760px) { .verification-body { grid-template-columns: 1fr; } }
    </style>
@endsection

@section('content')
    <section class="card">
        <h1>Business document verification</h1>
        <p><strong>{{ $businessProfile->user->business_name }}</strong> · {{ $businessProfile->user->name }} · {{ $businessProfile->user->email }}</p>
        <p>Automated OCR and image checks are advisory only. Review each document yourself; these checks do not prove authenticity.</p>
        <p><a class="button secondary" href="{{ route('admin.businesses.edit', $businessProfile) }}">Back to business profile</a></p>

        <div class="verification-list">
            @forelse ($verifications as $verification)
                <article class="verification-card">
                    <header class="verification-heading">
                        <div>
                            <h2>{{ $verification->label() }}@if ($verification->document_category === 'other_certification') <span class="muted">· {{ $verification->original_name }}</span>@endif</h2>
                            <p>{{ $verification->original_name }} · Uploaded {{ $verification->created_at->format('M j, Y g:i A') }}@unless ($verification->is_current) · Replaced {{ $verification->replaced_at?->format('M j, Y') }}@endunless</p>
                        </div>
                        <span class="verification-status verification-status--{{ $verification->status }}">{{ $verification->statusLabel() }}</span>
                    </header>

                    <div class="verification-body">
                        <div class="verification-preview">
                            @if (str_starts_with($verification->mime_type, 'image/'))
                                <img src="{{ route('admin.document-verifications.file', $verification) }}" alt="Preview of {{ $verification->original_name }}">
                            @else
                                <iframe src="{{ route('admin.document-verifications.file', $verification) }}" title="Preview of {{ $verification->original_name }}"></iframe>
                            @endif
                        </div>
                        <div class="verification-data">
                            <section>
                                <h3>Extracted information</h3>
                                @if ($verification->extracted_data)
                                    <dl>
                                        @foreach ([
                                            'business_name' => 'Business name',
                                            'owner_name' => 'Owner name',
                                            'registration_number' => 'Registration number',
                                            'certificate_number' => 'Certificate number',
                                            'issue_date' => 'Issue date',
                                            'expiration_date' => 'Expiration date',
                                        ] as $key => $label)
                                            <dt>{{ $label }}</dt><dd>{{ $verification->extracted_data[$key] ?? 'Not detected' }}</dd>
                                        @endforeach
                                    </dl>
                                @else
                                    <p>No extracted information is available. The file may still be reviewed manually.</p>
                                @endif
                            </section>
                            <section>
                                <h3>Automated assessment · advisory</h3>
                                @if ($verification->assessment)
                                    <dl>
                                        @foreach ([
                                            'detected_category' => 'Detected category',
                                            'category_match' => 'Category match',
                                            'image_quality' => 'Image quality',
                                            'blur_score' => 'Blur score',
                                            'document_boundary_detected' => 'Boundary detected',
                                            'expiry_status' => 'Expiry check',
                                            'ocr_confidence' => 'OCR confidence',
                                        ] as $key => $label)
                                            <dt>{{ $label }}</dt>
                                            <dd>{{ is_bool($verification->assessment[$key] ?? null) ? (($verification->assessment[$key] ?? false) ? 'Yes' : 'No') : ($verification->assessment[$key] ?? 'Unknown') }}</dd>
                                        @endforeach
                                    </dl>
                                    @if (!empty($verification->assessment['discrepancies']))
                                        <h3>Possible discrepancies</h3>
                                        <ul>@foreach ($verification->assessment['discrepancies'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                                    @endif
                                    @if (!empty($verification->assessment['possible_alteration_indicators']))
                                        <h3>Possible alteration indicators</h3>
                                        <ul>@foreach ($verification->assessment['possible_alteration_indicators'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                                    @endif
                                @else
                                    <p>{{ $verification->feedback ?: 'Automated processing is pending.' }}</p>
                                @endif
                                <details><summary>OCR text</summary><pre>{{ $verification->extracted_text ?: 'No OCR text available.' }}</pre></details>
                            </section>
                            @if ($verification->feedback)
                                <p><strong>Owner feedback:</strong> {{ $verification->feedback }}</p>
                            @endif
                        </div>
                    </div>

                    @if ($verification->is_current)
                        <form class="verification-review" method="POST" action="{{ route('admin.document-verifications.review', $verification) }}">
                            @csrf
                            @method('PATCH')
                            <label for="reason-{{ $verification->id }}">Reason or note <span class="muted">(required for rejection or resubmission request)</span></label>
                            <textarea id="reason-{{ $verification->id }}" name="reason" maxlength="2000" placeholder="Explain what needs correction or what you reviewed."></textarea>
                            <div class="verification-review-actions">
                                <button type="submit" name="action" value="approve">Approve / Verify</button>
                                <button class="secondary" type="submit" name="action" value="request_resubmission">Request resubmission</button>
                                <button class="danger" type="submit" name="action" value="reject">Reject</button>
                            </div>
                        </form>
                    @endif

                    <details class="verification-history">
                        <summary>Verification history</summary>
                        <ol>
                            @forelse ($verification->history as $event)
                                <li>{{ str_replace('_', ' ', ucfirst($event->action)) }} · {{ $event->created_at->format('M j, Y g:i A') }}@if ($event->actor) · {{ $event->actor->name }}@endif @if ($event->reason) — {{ $event->reason }}@endif</li>
                            @empty
                                <li>No history available.</li>
                            @endforelse
                        </ol>
                    </details>
                </article>
            @empty
                <p>No business documents have been uploaded for this profile yet.</p>
            @endforelse
        </div>
        <div class="actions">{{ $verifications->links() }}</div>
    </section>
@endsection
