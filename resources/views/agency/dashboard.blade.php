@extends('layouts.app', ['title' => 'Agency portal'])

@section('content')
    <section class="card agency-dashboard-card">
        <div class="agency-dashboard-heading">
            <div>
                <h1>{{ $agency->name }} portal</h1>
                <p>Share announcements and support opportunities with registered user accounts.</p>
            </div>
            <span class="agency-approved-label">Approved agency</span>
        </div>

        <section class="agency-message-panel" aria-labelledby="agency-message-heading">
            <h2 id="agency-message-heading">Send a notification or announcement</h2>
            <p>Send an update to every user account or choose specific accounts. Recipients will see it in their notification center.</p>
            <form method="POST" action="{{ route('agency.notifications.store') }}">
                @csrf
                <label for="message_type">Message type</label>
                <select id="message_type" name="message_type" required>
                    <option value="notification" @selected(old('message_type', 'notification') === 'notification')>Notification</option>
                    <option value="announcement" @selected(old('message_type') === 'announcement')>Announcement</option>
                </select>

                <label for="title">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" maxlength="150" required>

                <label for="message">Message</label>
                <textarea id="message" name="message" rows="6" maxlength="3000" required>{{ old('message') }}</textarea>

                <label for="recipient_mode">Recipients</label>
                <select id="recipient_mode" name="recipient_mode" required>
                    <option value="all" @selected(old('recipient_mode', 'all') === 'all')>All user accounts ({{ $recipients->count() }})</option>
                    <option value="selected" @selected(old('recipient_mode') === 'selected')>Selected accounts</option>
                </select>

                <label for="user_ids">Choose accounts (only used for selected accounts)</label>
                <select id="user_ids" name="user_ids[]" multiple size="8" aria-describedby="recipient-help">
                    @foreach ($recipients as $recipient)
                        <option value="{{ $recipient->id }}" @selected(in_array((string) $recipient->id, (array) old('user_ids', []), true))>
                            {{ $recipient->business_name ?: $recipient->name }} — {{ $recipient->name }}{{ $recipient->municipality ? ', '.$recipient->municipality : '' }}
                        </option>
                    @endforeach
                </select>
                <small id="recipient-help">Hold Ctrl (Windows) or Command (Mac) to select multiple accounts.</small>

                <div class="actions"><button type="submit">Send message</button></div>
            </form>
        </section>
    </section>
@endsection
