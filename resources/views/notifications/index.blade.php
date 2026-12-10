@extends('layouts.app', ['title' => 'Notifications'])

@section('content')
    <section class="card notification-page">
        <div class="notification-page-heading">
            <div>
                <h1>Notifications</h1>
                <p>Updates from the MSME Portal and its partner agencies.</p>
            </div>
            @if ($notifications->contains(fn ($notification) => $notification->read_at === null))
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button class="secondary" type="submit">Mark all as read</button>
                </form>
            @endif
        </div>

        <div class="notification-list">
            @forelse ($notifications as $notification)
                <a class="notification-item {{ $notification->read_at ? 'is-read' : 'is-unread' }}" href="{{ route('notifications.open', $notification->id) }}">
                    <span class="notification-item-indicator" aria-hidden="true"></span>
                    <span class="notification-item-copy">
                        @if (($notification->data['message_type'] ?? 'notification') === 'announcement')
                            <small>Announcement</small>
                        @endif
                        <strong>{{ $notification->data['title'] ?? 'Portal notification' }}</strong>
                        <span>{{ $notification->data['message'] ?? '' }}</span>
                        <small>{{ $notification->data['source_name'] ?? 'MSME Portal' }} · {{ $notification->created_at->diffForHumans() }}</small>
                    </span>
                </a>
            @empty
                <p class="notification-empty">You don't have any notifications yet.</p>
            @endforelse
        </div>
        <div class="actions">{{ $notifications->links() }}</div>
    </section>
@endsection
