@extends('layouts.app', ['title' => $need->exists ? 'Edit business need' : 'Add business need', 'mainClass' => 'dashboard-main'])

@section('content')
    <div class="portal-page">
        <header class="portal-page-heading">
            <div>
                <h1>{{ $need->exists ? 'Update business need' : 'Add a business need' }}</h1>
                <p>Tell us what kind of support could help your business.</p>
            </div>
        </header>
        <section class="card">
            <form class="need-form" method="POST" action="{{ $need->exists ? route('business-needs.update', $need) : route('business-needs.store') }}">
                @csrf
                @if ($need->exists)
                    @method('PUT')
                @endif
                <label for="category">Need category</label>
                <select id="category" name="category" required>
                    <option value="">Choose a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(old('category', $need->category) === $category)>{{ str($category)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>

                <label for="description">Describe what your business needs</label>
                <textarea id="description" name="description" rows="5" maxlength="3000" required>{{ old('description', $need->description) }}</textarea>
                <small>Include a few details that may help an agency understand your request.</small>

                <div class="need-form-grid">
                    <div>
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority" required>
                            @foreach ($priorities as $priority)
                                <option value="{{ $priority }}" @selected(old('priority', $need->priority ?: 'normal') === $priority)>{{ str($priority)->title() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="preferred_timeline">Preferred timeline <span class="muted">(Optional)</span></label>
                        <input id="preferred_timeline" name="preferred_timeline" type="text" maxlength="100" placeholder="For example, within 3 months" value="{{ old('preferred_timeline', $need->preferred_timeline) }}">
                    </div>
                </div>

                @if ($need->exists)
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', $need->status) === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                        @endforeach
                    </select>
                @endif

                <div class="form-actions">
                    <button class="button" type="submit">{{ $need->exists ? 'Save changes' : 'Submit need' }}</button>
                    <a class="button secondary" href="{{ $need->exists ? route('business-needs.show', $need) : route('business-needs.index') }}">Cancel</a>
                </div>
            </form>
        </section>
    </div>
@endsection

@section('head')
    <style>
        .portal-page { display: grid; gap: 18px; }
        .portal-page-heading h1 { margin-bottom: 5px; }
        .portal-page-heading p { margin: 0; font-size: 13px; }
        .need-form { display: grid; gap: 9px; max-width: 780px; }
        .need-form label { margin: 8px 0 0; font-size: 13px; font-weight: 650; }
        .need-form input, .need-form select, .need-form textarea { width: 100%; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; background: #fff; font: inherit; }
        .need-form textarea { resize: vertical; }
        .need-form small { color: #738096; font-size: 11px; }
        .need-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .need-form-grid > div { display: grid; gap: 9px; }
        .form-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px; }
        @media (max-width: 560px) { .need-form-grid { grid-template-columns: 1fr; } }
    </style>
@endsection
