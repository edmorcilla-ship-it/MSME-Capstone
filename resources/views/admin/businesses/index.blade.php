@extends('layouts.app', ['title' => 'Admin · Businesses'])

@section('content')
    <section class="card">
        <div class="page-heading">
            <div>
                <h1>Registered businesses</h1>
                <p>Deleting a business also permanently removes its owner account and associated data.</p>
            </div>
            <a class="button" href="{{ route('admin.businesses.create') }}">Add business</a>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Business</th>
                        <th>Owner</th>
                        <th>Email</th>
                        <th>Business type</th>
                        <th>Enterprise size</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($businesses as $businessProfile)
                        <tr>
                            <td>{{ $businessProfile->user->business_name }}</td>
                            <td>{{ $businessProfile->user->name }}</td>
                            <td>{{ $businessProfile->user->email }}</td>
                            <td>{{ $businessProfile->business_type }}</td>
                            <td>{{ $businessProfile->enterpriseSize() }}</td>
                            <td>{{ $businessProfile->updated_at->format('M j, Y') }}</td>
                            <td>
                                <div class="table-actions">
                                    <a class="button secondary" href="{{ route('admin.businesses.document-verifications', $businessProfile) }}">Documents</a>
                                    <a class="button secondary" href="{{ route('admin.businesses.edit', $businessProfile) }}">Edit</a>
                                    <button
                                        class="danger"
                                        type="button"
                                        data-open-delete-dialog="confirm-business-{{ $businessProfile->id }}"
                                        aria-haspopup="dialog"
                                        aria-controls="confirm-business-{{ $businessProfile->id }}"
                                    >Delete</button>
                                    <dialog
                                        id="confirm-business-{{ $businessProfile->id }}"
                                        class="delete-dialog"
                                        aria-labelledby="confirm-business-title-{{ $businessProfile->id }}"
                                    >
                                        <h2 id="confirm-business-title-{{ $businessProfile->id }}">Confirm owner account deletion</h2>
                                        <p>
                                            Are you sure you want to permanently delete the owner account for
                                            <strong>{{ $businessProfile->user->business_name }}</strong>, including its business
                                            profile, uploaded documents, and profile pictures? This action cannot be undone.
                                        </p>
                                        <div class="delete-dialog-actions">
                                            <button
                                                class="danger"
                                                type="button"
                                                data-continue-delete="delete-business-{{ $businessProfile->id }}"
                                            >Yes, delete account</button>
                                            <button class="secondary" type="button" data-close-delete-dialog>No, cancel</button>
                                        </div>
                                    </dialog>
                                    <dialog
                                        id="delete-business-{{ $businessProfile->id }}"
                                        class="delete-dialog"
                                        aria-labelledby="delete-business-title-{{ $businessProfile->id }}"
                                    >
                                        <h2 id="delete-business-title-{{ $businessProfile->id }}">Enter administrator password</h2>
                                        <p>Enter your current administrator password to permanently delete this account and its data.</p>
                                        <form method="POST" action="{{ route('admin.businesses.destroy', $businessProfile) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="delete_profile_id" value="{{ $businessProfile->id }}">
                                            <label for="delete-admin-password-{{ $businessProfile->id }}">Administrator password</label>
                                            <input
                                                id="delete-admin-password-{{ $businessProfile->id }}"
                                                name="current_password"
                                                type="password"
                                                autocomplete="current-password"
                                                required
                                            >
                                            @error('current_password')
                                                <p class="delete-password-error" role="alert">{{ $message }}</p>
                                            @enderror
                                            <div class="delete-dialog-actions">
                                                <button class="danger" type="submit">Delete account and data</button>
                                                <button class="secondary" type="button" data-close-delete-dialog>Cancel</button>
                                            </div>
                                        </form>
                                    </dialog>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No registered business profiles found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="actions">{{ $businesses->links() }}</div>
    </section>
    <script>
        (() => {
            document.querySelectorAll('[data-open-delete-dialog]').forEach((button) => {
                button.addEventListener('click', () => {
                    const dialog = document.getElementById(button.dataset.openDeleteDialog);
                    if (dialog instanceof HTMLDialogElement) dialog.showModal();
                });
            });

            document.querySelectorAll('[data-continue-delete]').forEach((button) => {
                button.addEventListener('click', () => {
                    const confirmation = button.closest('dialog');
                    if (confirmation instanceof HTMLDialogElement) confirmation.close();

                    const passwordDialog = document.getElementById(button.dataset.continueDelete);
                    if (passwordDialog instanceof HTMLDialogElement) {
                        passwordDialog.showModal();
                        const passwordInput = passwordDialog.querySelector('input[name="current_password"]');
                        if (passwordInput instanceof HTMLInputElement) passwordInput.focus();
                    }
                });
            });

            document.querySelectorAll('[data-close-delete-dialog]').forEach((button) => {
                button.addEventListener('click', () => {
                    const dialog = button.closest('dialog');
                    if (dialog instanceof HTMLDialogElement) dialog.close();
                });
            });

            const failedProfileId = @json(old('delete_profile_id'));
            if (failedProfileId) {
                const dialog = document.getElementById(`delete-business-${failedProfileId}`);
                if (dialog instanceof HTMLDialogElement) dialog.showModal();
            }
        })();
    </script>
@endsection

@section('head')
    <style>
        .page-heading, .table-actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .page-heading p { margin: 4px 0 0; }
        .table-actions { justify-content: flex-start; flex-wrap: wrap; }
        .table-actions .button, .table-actions button { padding: 8px 11px; font-size: 13px; }
        .danger { background: #a32132; }
        .delete-dialog { width: min(460px, calc(100% - 32px)); max-width: 460px; border: 0; border-radius: 14px; padding: 24px; box-shadow: 0 20px 60px rgb(0 0 0 / 28%); }
        .delete-dialog::backdrop { background: rgb(9 17 30 / 62%); backdrop-filter: blur(2px); }
        .delete-dialog h2 { margin: 0 0 10px; font-size: 20px; }
        .delete-dialog p { line-height: 1.55; }
        .delete-dialog label { display: block; margin: 18px 0 7px; font-weight: 650; font-size: 14px; }
        .delete-dialog input { width: 100%; padding: 11px 12px; border: 1px solid #cbd4e2; border-radius: 8px; font: inherit; }
        .delete-password-error { color: #a32132; font-size: 13px; }
        .delete-dialog-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }
        @media (max-width: 600px) { .page-heading { align-items: flex-start; flex-direction: column; } }
    </style>
@endsection
