<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_send_reset_links_to_users_and_agency_accounts(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $agency = Agency::create([
            'name' => 'Test Agency',
            'category' => 'training',
        ]);
        $agencyAccount = User::factory()->create([
            'role' => 'agency',
            'agency_id' => $agency->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Send password reset link');
        $this->get(route('admin.agency-accounts.index'))
            ->assertOk()
            ->assertSee($agencyAccount->email)
            ->assertSee('Send password reset link');

        $this->post(route('admin.users.password-reset', $user))
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->post(route('admin.users.password-reset', $agencyAccount))
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertSentTo($agencyAccount, ResetPassword::class);
    }

    public function test_non_admin_cannot_send_an_admin_password_reset_link(): void
    {
        Notification::fake();

        $user = User::factory()->create(['role' => 'user']);
        $target = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('admin.users.password-reset', $target))
            ->assertForbidden();

        Notification::assertNothingSent();
    }

    public function test_reset_link_allows_account_owner_to_set_a_new_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Choose a new password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_password_reset_request_does_not_disclose_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $genericStatus = 'If an account exists for that email, a password reset link has been sent.';

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', $genericStatus);
        $this->post(route('password.email'), ['email' => 'missing@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', $genericStatus);
        Notification::assertSentTo($user, ResetPassword::class);
    }
}
