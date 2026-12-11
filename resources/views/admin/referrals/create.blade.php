@extends('layouts.app', ['title' => 'Assign MSME referral'])

@section('content')
    <section class="card narrow">
        <h1>Assign MSME referral</h1>
        <p>The referral is assigned to the agency that owns the selected service.</p>
        <form method="POST" action="{{ route('admin.referrals.store') }}">
            @csrf
            <label for="msme_id">MSME</label>
            <select id="msme_id" name="msme_id" required>
                <option value="">Select an MSME</option>
                @foreach ($msmes as $msme)
                    <option value="{{ $msme->id }}" @selected((string) old('msme_id') === (string) $msme->id)>
                        {{ $msme->user?->business_name ?: $msme->user?->name }} — {{ $msme->business_type }}
                    </option>
                @endforeach
            </select>
            <label for="service_id">Service</label>
            <select id="service_id" name="service_id" required>
                <option value="">Select a service</option>
                @foreach ($services as $service)
                    <option value="{{ $service->id }}" @selected((string) old('service_id') === (string) $service->id)>
                        {{ $service->name }} — {{ $service->agency?->name }}
                    </option>
                @endforeach
            </select>
            <label for="referring_party">Referring party</label>
            <input id="referring_party" name="referring_party" maxlength="255" value="{{ old('referring_party') }}">
            <label for="remark">Initial remark</label>
            <textarea id="remark" name="remark" rows="3" maxlength="3000">{{ old('remark') }}</textarea>
            <div class="actions"><button type="submit">Assign referral</button><a class="button secondary" href="{{ route('admin.agency-accounts.index') }}">Cancel</a></div>
        </form>
    </section>
@endsection
