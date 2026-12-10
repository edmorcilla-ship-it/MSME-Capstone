<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()
                ->whereIn('role', ['user', 'admin'])
                ->orderBy('account_approved')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function approvals(Request $request): View
    {
        $admin = $request->user();
        abort_unless($admin instanceof User && $admin->isAdmin(), 403);

        $admin->unreadNotifications()
            ->where('data->message_type', 'account_approval')
            ->update(['read_at' => now()]);

        $notifications = $admin->notifications()
            ->where('data->message_type', 'account_approval')
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.users.approvals', [
            'accounts' => User::query()
                ->where('role', 'user')
                ->where('account_approved', false)
                ->whereNull('account_rejected_at')
                ->orderBy('created_at')
                ->paginate(15),
            'notifications' => $notifications,
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        abort_unless($user->role === 'user', 404);

        $user->update([
            'account_approved' => true,
            'account_rejected_at' => null,
        ]);

        return back()->with('status', "{$user->name}'s account was approved.");
    }

    public function reject(User $user): RedirectResponse
    {
        abort_unless($user->role === 'user', 404);
        abort_if($user->account_approved, 422, 'Approved accounts cannot be rejected here.');

        $user->update([
            'account_approved' => false,
            'account_rejected_at' => now(),
        ]);

        return back()->with('status', "{$user->name}'s account was rejected.");
    }

    public function image(Request $request, User $user, string $imageType): BinaryFileResponse
    {
        abort_unless($request->user() instanceof User && $request->user()->isAdmin(), 403);

        $path = match ($imageType) {
            'profile' => $user->profile_picture_path,
            'background' => $user->profile_background_path,
            default => null,
        };

        abort_if(! \is_string($path) || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAgency(), 404);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['user', 'admin'])],
        ]);

        abort_if(
            $user->is($request->user()) && $validated['role'] !== 'admin',
            403,
            'You cannot remove your own admin access.'
        );

        $user->update(['role' => $validated['role']]);

        return back()->with('status', "{$user->name}'s role was updated.");
    }

    public function sendPasswordResetLink(User $user): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withErrors(['password_reset' => __($status)]);
        }

        return back()->with('status', "A password reset link was sent to {$user->email}.");
    }
}
