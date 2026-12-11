<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\BusinessPortalNotification;
use App\Services\AdminAnnouncementBackfill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegistration(): View
    {
        return view('auth.register', [
            'localities' => $this->tarlacLocalities(),
        ]);
    }

    public function register(Request $request, AdminAnnouncementBackfill $announcementBackfill): RedirectResponse
    {
        $localities = $this->tarlacLocalities();
        $municipality = $request->input('municipality');
        $barangays = is_string($municipality) ? ($localities[$municipality] ?? []) : [];

        $validated = $request->validate([
            'given_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s]+$/u'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s]+$/u'],
            'suffix' => ['nullable', 'string', 'in:Jr.,Sr.,II,III,IV,V'],
            'business_name' => ['required', 'string', 'max:255'],
            'mobile_number' => ['required', 'string', 'regex:/^[0-9]{11}$/'],
            'province' => ['required', 'string', 'in:Tarlac'],
            'municipality' => ['required', 'string', Rule::in(array_keys($localities))],
            'barangay' => ['required', 'string', Rule::in($barangays)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $displayName = trim(implode(' ', array_filter([
            $validated['given_name'],
            $validated['last_name'],
            $validated['suffix'] ?? null,
        ])));

        DB::transaction(function () use ($validated, $displayName, $announcementBackfill): void {
            $user = User::create([
                'name' => $displayName,
                'given_name' => $validated['given_name'],
                'last_name' => $validated['last_name'],
                'suffix' => $validated['suffix'] ?? null,
                'business_name' => $validated['business_name'],
                'mobile_number' => $validated['mobile_number'],
                'province' => $validated['province'],
                'municipality' => $validated['municipality'],
                'barangay' => $validated['barangay'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'user',
                'account_approved' => false,
            ]);

            $announcementBackfill->sendTo($user);

            Notification::send(
                User::query()->where('role', 'admin')->get(),
                new BusinessPortalNotification(
                    'New account awaiting approval',
                    "{$user->name} ({$user->email}) created an account and needs your approval.",
                    'system',
                    'Account registration',
                    'admin.users.approvals',
                    null,
                    'account_approval',
                )
            );
        });

        return redirect()->route('login')->with(
            'status',
            'Your account was created and is awaiting administrator approval. You can log in after it is approved.'
        );
    }

    /**
     * @return array<string, list<string>>
     */
    private function tarlacLocalities(): array
    {
        $localities = json_decode(
            file_get_contents(resource_path('data/tarlac-localities.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (! is_array($localities)) {
            throw new \UnexpectedValueException('Tarlac locality data must be a JSON object.');
        }

        return $localities;
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'These credentials do not match our records.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if ($user instanceof User && $user->role === 'user' && ! $user->account_approved) {
            Auth::logout();

            return back()
                ->withErrors([
                    'email' => $user->account_rejected_at
                        ? 'This account was rejected. Contact the administrator for details.'
                        : 'Your account is awaiting administrator approval.',
                ])
                ->onlyInput('email');
        }

        if ($user instanceof User && $user->isAgency()) {
            if (! $user->isApprovedAgency()) {
                Auth::logout();

                return back()
                    ->withErrors([
                        'email' => $user->agency_rejected_at
                            ? 'This agency account was not approved. Contact the administrator for details.'
                            : ($user->agency_approved_at
                                ? 'This account is linked to an inactive agency. Contact the administrator.'
                                : 'Your agency account is awaiting administrator approval.'),
                    ])
                    ->onlyInput('email');
            }

            $request->session()->regenerate();

            return redirect()->route('agency-admin.dashboard');
        }

        $request->session()->regenerate();

        return redirect()->route(
            $user instanceof User && ($user->isAdmin() || $user->businessProfile()->exists())
                ? 'dashboard'
                : 'business-profile.create'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
