@extends('layouts.app', ['title' => 'Admin · Users'])

@section('content')
    <section class="card">
        <h1>User administration</h1>
        <p>View accounts and update their access level.</p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Approval status</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>
                                @if ($user->account_approved)
                                    Approved
                                @elseif ($user->account_rejected_at)
                                    Rejected
                                @else
                                    Pending
                                @endif
                            </td>
                            <td>{{ ucfirst($user->role) }}</td>
                            <td>
                                @if ($user->role === 'user' && ! $user->account_approved)
                                    <div class="account-review-actions">
                                        <form method="POST" action="{{ route('admin.users.approve', $user) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit">Approve</button>
                                        </form>
                                        @if (! $user->account_rejected_at)
                                            <form method="POST" action="{{ route('admin.users.reject', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="secondary" type="submit">Reject</button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                                <form class="inline" method="POST" action="{{ route('admin.users.role.update', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" aria-label="Role for {{ $user->name }}">
                                        <option value="user" @selected($user->role === 'user')>User</option>
                                        <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                    </select>
                                    <button type="submit">Save</button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.password-reset', $user) }}">
                                    @csrf
                                    <button class="secondary" type="submit">Send password reset link</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No accounts found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="actions">{{ $users->links() }}</div>
    </section>
@endsection
