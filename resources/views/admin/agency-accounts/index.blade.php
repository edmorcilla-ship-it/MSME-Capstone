@extends('layouts.app', ['title' => 'Admin · Agency accounts'])

@section('content')
    <section class="card">
        <div class="page-heading">
            <div><h1>Agency account approvals</h1><p>Review registered agency accounts. Approved accounts can manage their selected agency in the agency portal.</p></div>
            <div class="actions">
                <a class="button" href="{{ route('admin.referrals.create') }}">Assign MSME referral</a>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Agency account</th>
                        <th>Email</th>
                        <th>Agency</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>{{ $account->name }}</td>
                            <td>{{ $account->email }}</td>
                            <td>{{ $account->agency?->name ?? 'Agency unavailable' }}</td>
                            <td>
                                @if ($account->agency_approved_at && ! $account->agency_rejected_at)
                                    {{ $account->agency?->is_active ? 'Approved' : 'Approved · agency inactive' }}
                                @elseif ($account->agency_rejected_at)
                                    Rejected
                                @else
                                    Pending
                                @endif
                            </td>
                            <td>{{ $account->created_at->format('M j, Y') }}</td>
                            <td>
                                <div class="account-review-actions">
                                    <form method="POST" action="{{ route('admin.agency-accounts.approve', $account) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit">Approve</button>
                                    </form>
                                    @if (! $account->agency_rejected_at)
                                        <form method="POST" action="{{ route('admin.agency-accounts.reject', $account) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="secondary" type="submit">Reject</button>
                                        </form>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('admin.users.password-reset', $account) }}">
                                    @csrf
                                    <button class="secondary" type="submit">Send password reset link</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No agency account requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="actions">{{ $accounts->links() }}</div>
    </section>
@endsection

@section('head')
    <style>
        .page-heading, .actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .page-heading p { margin: 4px 0 0; }
    </style>
@endsection
