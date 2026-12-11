<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\BusinessProfile;
use App\Models\User;
use App\Notifications\BusinessPortalNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgencyAccountsAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_agency_accounts_require_admin_approval_before_login(): void
    {
        $agency = $this->createAgency();
        $account = User::factory()->create([
            'name' => 'Agency Representative',
            'agency_id' => $agency->id,
            'role' => 'agency',
            'email' => 'representative@example.com',
        ]);

        $this->assertSame('agency', $account->role);
        $this->assertNull($account->agency_approved_at);

        $this->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'password',
        ])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee($account->email);

        $this->patch(route('admin.agency-accounts.approve', $account))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'password',
        ])->assertRedirect(route('agency-admin.dashboard'));

        $this->get(route('agency.dashboard'))
            ->assertOk()
            ->assertSee($agency->name)
            ->assertSee('Send a notification');
    }

    public function test_agency_representatives_can_register_and_must_be_approved_before_login(): void
    {
        $agency = $this->createAgency();
        $inactiveAgency = $this->createAgency();
        $inactiveAgency->update(['name' => 'Inactive Agency', 'is_active' => false]);

        $this->get(route('agency.register'))
            ->assertOk()
            ->assertSee($agency->name)
            ->assertDontSee($inactiveAgency->name);

        $this->post(route('agency.register.store'), [
            'name' => 'Agency Representative',
            'agency_id' => $inactiveAgency->id,
            'email' => 'inactive-representative@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertSessionHasErrors('agency_id');
        $this->assertDatabaseMissing('users', ['email' => 'inactive-representative@example.com']);

        $this->post(route('agency.register.store'), [
            'name' => 'Agency Representative',
            'agency_id' => $agency->id,
            'email' => 'representative@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $account = User::query()->where('email', 'representative@example.com')->firstOrFail();
        $this->assertSame('agency', $account->role);
        $this->assertSame($agency->id, $account->agency_id);
        $this->assertNull($account->agency_approved_at);

        $this->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'correct-horse-battery',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->patch(route('admin.agency-accounts.approve', $account))
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $account->email,
            'password' => 'correct-horse-battery',
        ])->assertRedirect(route('agency-admin.dashboard'));
        $this->get(route('agency-admin.dashboard'))
            ->assertOk()
            ->assertSee($agency->name);
        $this->post(route('logout'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Request an agency account');
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Agency representative? Request an account');
    }

    public function test_admin_can_reject_agency_requests_and_inactive_agencies_cannot_access_the_portal(): void
    {
        $agency = $this->createAgency();
        $rejectedAccount = User::factory()->create([
            'role' => 'agency',
            'agency_id' => $agency->id,
        ]);
        $inactiveAgency = $this->createAgency();
        $inactiveAgency->update(['is_active' => false]);
        $inactiveAccount = User::factory()->create([
            'role' => 'agency',
            'agency_id' => $inactiveAgency->id,
            'agency_approved_at' => now(),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.agency-accounts.reject', $rejectedAccount))
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertNotNull($rejectedAccount->fresh()->agency_rejected_at);

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $rejectedAccount->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($inactiveAccount)
            ->get(route('agency.dashboard'))
            ->assertForbidden();
    }

    public function test_approved_agency_messages_appear_in_business_owner_notification_center(): void
    {
        $agency = $this->createAgency();
        $agencyUser = User::factory()->create([
            'role' => 'agency',
            'agency_id' => $agency->id,
            'agency_approved_at' => now(),
        ]);
        $owner = User::factory()->create(['role' => 'user']);
        $this->createBusinessProfile($owner);

        $this->actingAs($agencyUser)
            ->post(route('agency.notifications.store'), [
                'title' => 'Free business training',
                'message' => 'Registration is now open.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $notification = $owner->notifications()->firstOrFail();
        $this->assertSame('Free business training', $notification->data['title']);
        $this->assertSame($agency->name, $notification->data['source_name']);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('notification-toggle', false)
            ->assertSee('theme-toggle', false)
            ->assertSee('dashboard-notification-link', false)
            ->assertSee('Free business training');

        $this->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('business-support.agencies'));
        $this->assertNotNull($notification->fresh()->read_at);

        $owner->notify(new BusinessPortalNotification(
            'Business service update',
            'A new service is available.',
            'admin',
            'MSME Portal Administrator',
        ));
        $this->patch(route('notifications.read-all'))
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertSame(0, $owner->unreadNotifications()->count());

        $otherOwner = User::factory()->create(['role' => 'user']);
        $this->actingAs($otherOwner)
            ->get(route('notifications.open', $notification->id))
            ->assertNotFound();
    }

    public function test_admin_broadcasts_only_to_business_owners_with_profiles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'user']);
        $this->createBusinessProfile($owner);
        User::factory()->create(['role' => 'user']);
        $agency = $this->createAgency();
        User::factory()->create([
            'role' => 'agency',
            'agency_id' => $agency->id,
            'agency_approved_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.notifications.store'), [
                'title' => 'Portal maintenance',
                'message' => 'The portal will be offline this weekend.',
            ])
            ->assertRedirect(route('admin.notifications.create'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame('Portal maintenance', $owner->notifications()->firstOrFail()->data['title']);
    }

    public function test_agencies_can_publish_announcements_to_selected_user_accounts(): void
    {
        $agency = $this->createAgency();
        $agencyUser = User::factory()->create([
            'role' => 'agency',
            'agency_id' => $agency->id,
            'agency_approved_at' => now(),
        ]);
        $selectedUser = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($agencyUser)
            ->post(route('agency.notifications.store'), [
                'title' => 'Restricted notice',
                'message' => 'This should not be sent.',
                'message_type' => 'notification',
                'recipient_mode' => 'selected',
                'user_ids' => [$admin->id],
            ])
            ->assertSessionHasErrors('user_ids.0');

        $this->actingAs($agencyUser)
            ->post(route('agency.notifications.store'), [
                'title' => 'Grant applications open',
                'message' => 'Apply by the end of the month.',
                'message_type' => 'announcement',
                'recipient_mode' => 'selected',
                'user_ids' => [$selectedUser->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $notification = $selectedUser->notifications()->firstOrFail();
        $this->assertSame('announcement', $notification->data['message_type']);
        $this->assertSame('agency', $notification->data['source_type']);
        $this->assertSame(0, $otherUser->notifications()->count());
        $this->assertSame(0, $admin->notifications()->count());

        $this->actingAs($selectedUser)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Announcement')
            ->assertSee('Grant applications open');
    }

    public function test_new_business_owner_accounts_receive_past_admin_announcements_only_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $firstOwner = User::factory()->create(['role' => 'user']);
        $secondOwner = User::factory()->create(['role' => 'user']);
        $this->createBusinessProfile($firstOwner);
        $this->createBusinessProfile($secondOwner);

        $firstOwner->notify(new BusinessPortalNotification(
            'Agency-only notice',
            'This must not be replayed.',
            'agency',
            'Tarlac Business Center',
        ));
        foreach ([$firstOwner, $secondOwner] as $owner) {
            $owner->notify(new BusinessPortalNotification(
                'Legacy admin announcement',
                'This older announcement has no shared ID.',
                'admin',
                'MSME Portal Administrator',
            ));
        }

        $this->actingAs($admin)
            ->post(route('admin.notifications.store'), [
                'title' => 'Past program announcement',
                'message' => 'Applications open next week.',
            ])
            ->assertRedirect(route('admin.notifications.create'));

        $this->post(route('logout'));
        $this->post(route('register.store'), [
            'given_name' => 'New',
            'last_name' => 'Owner',
            'business_name' => 'New Owner Enterprises',
            'mobile_number' => '09123456789',
            'province' => 'Tarlac',
            'municipality' => 'City of Tarlac',
            'barangay' => 'San Rafael',
            'latitude' => '15.4800000',
            'longitude' => '120.5900000',
            'email' => 'new-owner@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $newOwner = User::query()->where('email', 'new-owner@example.com')->firstOrFail();
        $notifications = $newOwner->notifications;

        $this->assertSame(
            ['Legacy admin announcement', 'Past program announcement'],
            $notifications->map(fn ($notification) => $notification->data['title'])->sort()->values()->all(),
        );
        $this->assertSame(
            ['admin'],
            $notifications->map(fn ($notification) => $notification->data['source_type'])->unique()->values()->all(),
        );
        $legacyNotifications = $notifications->filter(
            fn ($notification) => $notification->data['title'] === 'Legacy admin announcement',
        );
        $this->assertCount(1, $legacyNotifications);
        $this->assertStringStartsWith('legacy-', $legacyNotifications->first()->data['announcement_id']);
    }

    private function createAgency(): Agency
    {
        return Agency::query()->create([
            'name' => 'Tarlac Business Center',
            'category' => 'training',
            'is_active' => true,
        ]);
    }

    private function createBusinessProfile(User $user): BusinessProfile
    {
        return $user->businessProfile()->create([
            'business_type' => 'Sole Proprietorship',
            'established_year' => 2020,
            'total_assets' => 1000,
            'annual_gross_sales' => 2000,
            'employee_count' => 2,
            'business_activity' => 'Sales',
            'main_market' => 'Local',
            'key_challenges' => [],
            'production_inputs' => [],
            'documents' => ['other_certifications' => []],
        ]);
    }
}
