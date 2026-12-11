@extends('layouts.app', ['title' => 'Referral details'])

@section('content')
    <section class="card referral-detail">
        <a href="{{ route('agency-admin.referrals.index') }}">← Back to referrals</a>
        <h1>Referral #{{ $referral->id }}</h1>
        <div class="detail-grid">
            <p><strong>MSME</strong><br>{{ $referral->msme?->user?->business_name ?: $referral->msme?->user?->name }}</p>
            <p><strong>Business type</strong><br>{{ $referral->msme?->business_type }}</p>
            <p><strong>Service requested</strong><br>{{ $referral->service?->name }}</p>
            <p><strong>Referring party</strong><br>{{ $referral->referring_party ?: ($referral->referredBy?->name ?? 'Not specified') }}</p>
            <p><strong>Location</strong><br>{{ $referral->msme?->user?->municipality ?? 'Not specified' }}</p>
            <p><strong>Business activity</strong><br>{{ $referral->msme?->business_activity }}{{ $referral->msme?->business_activity_other ? ' · '.$referral->msme->business_activity_other : '' }}</p>
            <p><strong>Employees</strong><br>{{ $referral->msme?->employee_count }}</p>
            <p><strong>Total assets</strong><br>{{ $referral->msme?->total_assets }}</p>
            <p><strong>Annual gross sales</strong><br>{{ $referral->msme?->annual_gross_sales }}</p>
            <p><strong>Main market</strong><br>{{ $referral->msme?->main_market }}</p>
            <p><strong>Established</strong><br>{{ $referral->msme?->established_year }}</p>
            <p><strong>Status</strong><br>{{ str($referral->status)->replace('_', ' ')->title() }}</p>
        </div>
        @if ($referral->msme?->key_challenges)
            <p><strong>Business challenges:</strong> {{ collect($referral->msme->key_challenges)->join(', ') }}</p>
        @endif
        @if ($referral->remark)<p><strong>Latest remark:</strong> {{ $referral->remark }}</p>@endif

        <section class="status-update" aria-labelledby="status-update-heading">
            <h2 id="status-update-heading">Update referral status</h2>
            <form method="POST" action="{{ route('agency-admin.referrals.status', $referral) }}" id="referral-status-form">
                @csrf
                @method('PATCH')
                <label for="status">New status</label>
                <select id="status" name="status" required>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(old('status', $referral->status) === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
                <label for="remark">Remark <span class="muted">(required when rejecting or referring back)</span></label>
                <textarea id="remark" name="remark" rows="3" maxlength="3000">{{ old('remark') }}</textarea>
                <div class="actions"><button type="submit">Save status</button></div>
            </form>
        </section>

        <h2>Status timeline</h2>
        <ol class="timeline">
            @foreach ($referral->statusLogs as $log)
                <li><strong>{{ str($log->to_status)->replace('_', ' ')->title() }}</strong>
                    <span>{{ $log->created_at->format('M j, Y g:i A') }} · {{ $log->user?->name ?? 'System' }}</span>
                    @if ($log->remark)<p>{{ $log->remark }}</p>@endif
                </li>
            @endforeach
        </ol>
        <h2>Assistance history</h2>
        <div class="table-wrap"><table><thead><tr><th>Type</th><th>Description</th><th>Value</th><th>Date</th><th>Status</th></tr></thead><tbody>
            @forelse ($referral->assistanceRecords as $record)
                <tr><td>{{ ucfirst($record->type) }}</td><td>{{ $record->description }}</td><td>{{ $record->amount_value ?? '—' }}</td><td>{{ $record->provided_at->format('M j, Y') }}</td><td>{{ ucfirst($record->status) }}</td></tr>
            @empty
                <tr><td colspan="5">No assistance recorded yet.</td></tr>
            @endforelse
        </tbody></table></div>
        <p><a class="button" href="{{ route('agency-admin.assistance.create', ['referral_id' => $referral->id]) }}">Record assistance</a></p>
    </section>
    <script>
        document.getElementById('referral-status-form').addEventListener('submit', (event) => {
            if (document.getElementById('status').value === 'rejected'
                && ! window.confirm('Reject this referral? The decision will be added to its permanent timeline.')) {
                event.preventDefault();
            }
        });
    </script>
@endsection

@section('head')
    <style>
        .referral-detail { max-width: 1000px; margin: auto; }
        .detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 8px 18px; }
        .status-update { margin: 28px 0; padding: 18px; border: 1px solid #e3e9f2; border-radius: 10px; }
        .status-update select, .status-update textarea { width: 100%; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; font: inherit; }
        .timeline { display: grid; gap: 14px; padding-left: 22px; }
        .timeline li span { display: block; color: #738096; font-size: 13px; }
    </style>
@endsection
