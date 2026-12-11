@php($editing = $record->exists)
@extends('layouts.app', ['title' => $editing ? 'Edit assistance' : 'Record assistance'])

@section('content')
    <section class="card assistance-form">
        <h1>{{ $editing ? 'Edit assistance record' : 'Record assistance' }}</h1>
        <p>Assistance is linked to a referral belonging to your agency.</p>
        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('agency-admin.assistance.update', $record) : route('agency-admin.assistance.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif
            <label for="referral_id">Referral / MSME / service</label>
            <select id="referral_id" name="referral_id" required @disabled($editing)>
                @foreach ($referrals as $referral)
                    <option value="{{ $referral->id }}" @selected((string) old('referral_id', $selectedReferral?->id) === (string) $referral->id)>
                        #{{ $referral->id }} — {{ $referral->msme?->user?->business_name ?: $referral->msme?->user?->name }} — {{ $referral->service?->name }}
                    </option>
                @endforeach
            </select>
            @if ($editing)<input type="hidden" name="referral_id" value="{{ $record->referral_id }}">@endif

            <label for="type">Assistance type</label>
            <select id="type" name="type" required>@foreach ($types as $type)<option value="{{ $type }}" @selected(old('type', $record->type) === $type)>{{ ucfirst($type) }}</option>@endforeach</select>

            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4" maxlength="5000" required>{{ old('description', $record->description) }}</textarea>

            <label for="amount_value">Amount / value <span class="muted">(optional)</span></label>
            <input id="amount_value" type="number" name="amount_value" min="0" step="0.01" value="{{ old('amount_value', $record->amount_value) }}">

            <label for="provided_at">Date provided</label>
            <input id="provided_at" type="date" name="provided_at" value="{{ old('provided_at', $record->provided_at?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>

            <label for="status">Status</label>
            <select id="status" name="status" required>@foreach ($statuses as $status)<option value="{{ $status }}" @selected(old('status', $record->status ?? 'provided') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>

            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes', $record->notes) }}</textarea>

            @if ($editing && $record->documents)
                <p>Existing documents:
                    @foreach ($record->documents as $index => $path)
                        <a href="{{ route('agency-admin.assistance.document', [$record, $index]) }}">{{ basename($path) }}</a>@unless ($loop->last), @endunless
                    @endforeach
                </p>
            @endif
            <label for="documents">Supporting documents <span class="muted">(PDF/JPG/PNG, up to 10 MB each)</span></label>
            <input id="documents" type="file" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">

            <div class="actions"><button type="submit">Save assistance record</button> <a class="button secondary" href="{{ route('agency-admin.assistance.index') }}">Cancel</a></div>
        </form>
    </section>
@endsection

@section('head')
    <style>
        .assistance-form { max-width: 760px; margin: auto; }
        .assistance-form textarea { width: 100%; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; font: inherit; }
        .actions { display: flex; gap: 10px; align-items: center; }
    </style>
@endsection
