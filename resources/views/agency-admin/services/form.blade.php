@php
    $editing = $service->exists;
    $criteria = old('eligibility_requirements', $editing
        ? $service->eligibilityRequirements->map(fn ($requirement) => $requirement->criteria)->all()
        : [[]]);
    if ($criteria === []) $criteria = [[]];
@endphp

@extends('layouts.app', ['title' => $editing ? 'Edit service' : 'Add service'])

@section('content')
    <section class="card agency-form">
        <h1>{{ $editing ? 'Edit service' : 'Add service' }}</h1>
        <p>Changes apply only to services managed by your agency and are recorded in the audit log.</p>
        <form method="POST" action="{{ $editing ? route('agency-admin.services.update', $service) : route('agency-admin.services.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif
            <label for="name">Service name</label>
            <input id="name" name="name" value="{{ old('name', $service->name) }}" maxlength="255" required>

            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4" maxlength="5000" required>{{ old('description', $service->description) }}</textarea>

            <label for="category">Category</label>
            <input id="category" name="category" value="{{ old('category', $service->category) }}" maxlength="100" required>

            <label for="required_documents">Required documents <span class="muted">(one per line)</span></label>
            <textarea id="required_documents" name="required_documents" rows="4">{{ old('required_documents', implode("\n", $service->required_documents ?? [])) }}</textarea>

            <label for="application_process">Application process</label>
            <textarea id="application_process" name="application_process" rows="4">{{ old('application_process', $service->application_process) }}</textarea>

            <label for="contact_person">Contact person</label>
            <input id="contact_person" name="contact_person" value="{{ old('contact_person', $service->contact_person) }}" maxlength="255">

            <h2>Eligibility requirements</h2>
            <p class="muted">Add structured criteria. Blank rows are ignored.</p>
            <div id="eligibility-rows">
                @foreach ($criteria as $index => $item)
                    <fieldset class="criteria-row">
                        <legend>Criteria {{ $loop->iteration }}</legend>
                        <label>Business size<input name="eligibility_requirements[{{ $index }}][business_size]" value="{{ $item['business_size'] ?? '' }}" maxlength="100"></label>
                        <label>Sector<input name="eligibility_requirements[{{ $index }}][sector]" value="{{ $item['sector'] ?? '' }}" maxlength="100"></label>
                        <label>Location<input name="eligibility_requirements[{{ $index }}][location]" value="{{ $item['location'] ?? '' }}" maxlength="255"></label>
                        <label>Minimum years in operation<input type="number" min="0" max="200" name="eligibility_requirements[{{ $index }}][min_years]" value="{{ $item['min_years'] ?? '' }}"></label>
                        <label>Maximum years in operation<input type="number" min="0" max="200" name="eligibility_requirements[{{ $index }}][max_years]" value="{{ $item['max_years'] ?? '' }}"></label>
                    </fieldset>
                @endforeach
            </div>
            <button class="secondary" type="button" id="add-criteria">Add eligibility criteria</button>
            <template id="criteria-template">
                <fieldset class="criteria-row">
                    <legend>Additional criteria</legend>
                    <label>Business size<input data-name="business_size" maxlength="100"></label>
                    <label>Sector<input data-name="sector" maxlength="100"></label>
                    <label>Location<input data-name="location" maxlength="255"></label>
                    <label>Minimum years in operation<input data-name="min_years" type="number" min="0" max="200"></label>
                    <label>Maximum years in operation<input data-name="max_years" type="number" min="0" max="200"></label>
                    <button class="secondary remove-criteria" type="button">Remove criteria</button>
                </fieldset>
            </template>
            <div class="actions">
                <button type="submit">Save service</button>
                <a class="button secondary" href="{{ route('agency-admin.services.index') }}">Cancel</a>
            </div>
        </form>
    </section>
    <script>
        (() => {
            const rows = document.getElementById('eligibility-rows');
            const template = document.getElementById('criteria-template');
            let nextIndex = rows.querySelectorAll('.criteria-row').length;
            document.getElementById('add-criteria').addEventListener('click', () => {
                const fragment = template.content.cloneNode(true);
                fragment.querySelectorAll('[data-name]').forEach((input) => {
                    input.name = `eligibility_requirements[${nextIndex}][${input.dataset.name}]`;
                });
                rows.append(fragment);
                nextIndex += 1;
            });
            rows.addEventListener('click', (event) => {
                const button = event.target.closest('.remove-criteria');
                if (button) button.closest('.criteria-row').remove();
            });
        })();
    </script>
@endsection

@section('head')
    <style>
        .agency-form { max-width: 860px; margin: auto; }
        .agency-form textarea { width: 100%; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; font: inherit; }
        .criteria-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; margin: 12px 0; padding: 16px; border: 1px solid #dfe6ef; border-radius: 10px; }
        .criteria-row label { margin: 0; }
        .criteria-row input { margin-top: 6px; }
        .actions { display: flex; gap: 10px; }
    </style>
@endsection
