@php($editing = $agency->exists)

@extends('layouts.app', ['title' => $editing ? 'Edit agency' : 'Add agency'])

@section('head')
    <style>
        .admin-form { max-width: 720px; margin: 0 auto; }
        .admin-form textarea { width: 100%; min-height: 110px; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; font: inherit; resize: vertical; }
        .admin-form input[type="checkbox"] { width: auto; margin-right: 8px; }
        .form-actions { display: flex; gap: 10px; margin-top: 24px; }
    </style>
@endsection

@section('content')
    <section class="card admin-form">
        <h1>{{ $editing ? 'Edit agency' : 'Add agency' }}</h1>
        <p>Active agencies and services appear on registered businesses’ dashboards.</p>

        <form method="POST" action="{{ $editing ? route('admin.agencies.update', $agency) : route('admin.agencies.store') }}">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <label for="name">Name</label>
            <input id="name" name="name" type="text" maxlength="255" value="{{ old('name', $agency->name) }}" required>

            <label for="category">Category</label>
            <select id="category" name="category" required>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(old('category', $agency->category) === $category)>
                        {{ ['training' => 'Training opportunities', 'financing' => 'Financing options', 'market_access' => 'Market access'][$category] }}
                    </option>
                @endforeach
            </select>

            <label for="description">Description <span class="muted">(Optional)</span></label>
            <textarea id="description" name="description" maxlength="2000">{{ old('description', $agency->description) }}</textarea>

            <label for="website_url">Website URL <span class="muted">(Optional, HTTPS only)</span></label>
            <input id="website_url" name="website_url" type="url" maxlength="2048" value="{{ old('website_url', $agency->website_url) }}">

            <label for="logo_url">Logo image URL <span class="muted">(Optional, HTTPS only)</span></label>
            <input id="logo_url" name="logo_url" type="url" maxlength="2048" value="{{ old('logo_url', $agency->logo_url) }}">

            <label for="display_order">Display order</label>
            <input id="display_order" name="display_order" type="number" min="0" max="100000" value="{{ old('display_order', $agency->display_order ?? 0) }}" required>

            <input type="hidden" name="is_active" value="0">
            <label for="is_active">
                <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $agency->is_active))>
                Show in business dashboard
            </label>

            <div class="form-actions">
                <button type="submit">{{ $editing ? 'Save changes' : 'Create agency' }}</button>
                <a class="button secondary" href="{{ route('admin.agencies.index') }}">Cancel</a>
            </div>
        </form>
    </section>
@endsection
