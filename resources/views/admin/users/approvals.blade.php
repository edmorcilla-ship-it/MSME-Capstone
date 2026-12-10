@extends('layouts.app', ['title' => 'Admin · Account approvals'])

@section('content')
    <section class="card">
        <h1>Pending account approvals</h1>
        <p>Review new user registrations and approve accounts before they can sign in.</p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Business</th>
                        <th>Registered</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>{{ $account->name }}</td>
                            <td>{{ $account->email }}</td>
                            <td>{{ $account->business_name }}</td>
                            <td>{{ $account->created_at->format('M j, Y') }}</td>
                            <td>
                                <div class="account-review-actions">
                                    <form method="POST" action="{{ route('admin.users.approve', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.reject', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="secondary" type="submit">Reject</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">There are no pending user accounts.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="actions">{{ $accounts->links() }}</div>
    </section>

    <section class="card">
        <h2>Recent registration notifications</h2>
        <div class="notification-list">
            @forelse ($notifications as $notification)
                <article class="notification-item {{ $notification->read_at ? 'is-read' : 'is-unread' }}">
                    <span class="notification-item-indicator" aria-hidden="true"></span>
                    <span class="notification-item-copy">
                        <strong>{{ $notification->data['title'] ?? 'New account registration' }}</strong>
                        <span>{{ $notification->data['message'] ?? '' }}</span>
                        <small>{{ $notification->created_at->diffForHumans() }}</small>
                    </span>
                </article>
            @empty
                <p class="notification-empty">No new account notifications yet.</p>
            @endforelse
        </div>
    </section>
@endsection
