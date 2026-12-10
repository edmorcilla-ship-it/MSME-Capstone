@extends('layouts.app', ['title' => 'Admin · Send notification'])

@section('content')
    <section class="card narrow">
        <h1>Send a business owner announcement</h1>
        <p>This notification will be delivered to all {{ number_format($recipientCount) }} registered business owners with a business profile.</p>
        <form method="POST" action="{{ route('admin.notifications.store') }}">
            @csrf
            <label for="title">Title</label>
            <input id="title" name="title" type="text" value="{{ old('title') }}" maxlength="150" required>

            <label for="message">Message</label>
            <textarea id="message" name="message" rows="6" maxlength="3000" required>{{ old('message') }}</textarea>

            <div class="actions"><button type="submit">Send to business owners</button></div>
        </form>
    </section>
@endsection
