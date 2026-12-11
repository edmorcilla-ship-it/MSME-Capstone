<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\BusinessProfile;
use App\Models\EligibilityRequirement;
use App\Models\Service;
use App\Models\User;
use App\Notifications\BusinessRecommendationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_the_home_page_before_logging_in(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Micro, Small and Medium Enterprises')
            ->assertSee('We are here to help and monitor the improvement of your business.')
            ->assertSee('Register your business')
            ->assertSee(route('register'))
            ->assertSee(route('login'))
            ->assertSee('id="page-loading-overlay"', false)
            ->assertSee('province-of-tarlac-msme-emblem.png')
            ->assertSee('class="public-brand-emblem"', false)
            ->assertSee('Province of Tarlac')
            ->assertSee('public-home');
    }

    public function test_registration_page_shows_business_location_and_map_picker(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('class="public-brand-emblem"', false)
            ->assertSee('public-nav-primary')
            ->assertSee('Business Location')
            ->assertSee('Tarlac (fixed)')
            ->assertSee('name="province" type="hidden" value="Tarlac"', false)
            ->assertSee('<select id="municipality" name="municipality"', false)
            ->assertSee('<select id="barangay" name="barangay"', false)
            ->assertSee('City of Tarlac')
            ->assertSee('id="business-location-map"', false)
            ->assertSee('Use my current location')
            ->assertSee('Use my business location')
            ->assertDontSee('<label for="latitude">', false)
            ->assertDontSee('<label for="longitude">', false)
            ->assertSee('openstreetmap.org');
    }

    public function test_authenticated_users_can_open_the_home_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk();
    }

    public function test_a_new_account_is_created_as_a_user(): void
    {
        $response = $this->post(route('register.store'), [
            'given_name' => 'Sam',
            'last_name' => 'User',
            'suffix' => 'III',
            'business_name' => 'Sam Enterprises',
            'mobile_number' => '09123456789',
            'province' => 'Tarlac',
            'municipality' => 'City of Tarlac',
            'barangay' => 'San Rafael',
            'latitude' => '15.4800000',
            'longitude' => '120.5900000',
            'email' => 'sam@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHas('status');
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'sam@example.com',
            'role' => 'user',
            'account_approved' => false,
            'given_name' => 'Sam',
            'last_name' => 'User',
            'suffix' => 'III',
            'business_name' => 'Sam Enterprises',
            'mobile_number' => '09123456789',
            'province' => 'Tarlac',
            'municipality' => 'City of Tarlac',
            'barangay' => 'San Rafael',
            'latitude' => '15.4800000',
            'longitude' => '120.5900000',
            'name' => 'Sam User III',
        ]);
    }

    public function test_regular_users_cannot_log_in_until_an_admin_approves_their_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('register.store'), [
            'given_name' => 'Sam',
            'last_name' => 'User',
            'business_name' => 'Sam Enterprises',
            'mobile_number' => '09123456789',
            'province' => 'Tarlac',
            'municipality' => 'City of Tarlac',
            'barangay' => 'San Rafael',
            'latitude' => '15.4800000',
            'longitude' => '120.5900000',
            'email' => 'pending@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertRedirect(route('login'));

        $user = User::query()->where('email', 'pending@example.com')->firstOrFail();
        $notification = $admin->notifications()->firstOrFail();
        $this->assertSame('account_approval', $notification->data['message_type']);
        $this->assertStringContainsString($user->email, $notification->data['message']);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'correct-horse-battery',
        ])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)
            ->get(route('admin.users.approvals'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Pending account approvals')
            ->assertSee('Recent registration notifications')
            ->assertSee('Account Approvals')
            ->assertSee('1 pending accounts');
        $this->assertNotNull($notification->fresh()->read_at);

        $this->patch(route('admin.users.approve', $user))
            ->assertRedirect()
            ->assertSessionHas('status');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'account_approved' => true,
        ]);

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'correct-horse-battery',
        ])->assertRedirect(route('business-profile.create'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_reject_a_pending_user_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->create([
            'role' => 'user',
            'account_approved' => false,
            'account_rejected_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.approvals'))
            ->assertOk()
            ->assertSee($pending->email)
            ->assertSee('Approve')
            ->assertSee('Reject');

        $this->patch(route('admin.users.reject', $pending))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertFalse((bool) $pending->fresh()->account_approved);
        $this->assertNotNull($pending->fresh()->account_rejected_at);

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $pending->email,
            'password' => 'password',
        ])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($admin)
            ->get(route('admin.users.approvals'))
            ->assertOk()
            ->assertDontSee($pending->email);
    }

    public function test_registration_requires_owner_names_and_a_business_name(): void
    {
        $this->post(route('register.store'), [
            'given_name' => 'Sam123',
            'last_name' => '',
            'business_name' => '',
            'mobile_number' => '123',
            'municipality' => '',
            'barangay' => '',
            'email' => 'invalid-owner@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])
            ->assertSessionHasErrors(['given_name', 'last_name', 'business_name', 'mobile_number', 'municipality', 'barangay', 'latitude', 'longitude']);
    }

    public function test_registration_requires_an_11_digit_mobile_number(): void
    {
        $this->post(route('register.store'), [
            'given_name' => 'Sam',
            'last_name' => 'User',
            'business_name' => 'Sam Enterprises',
            'mobile_number' => '0912345678A',
            'email' => 'mobile-test@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])
            ->assertSessionHasErrors(['mobile_number']);
    }

    public function test_registration_only_accepts_tarlac_as_the_business_province(): void
    {
        $this->post(route('register.store'), [
            'given_name' => 'Sam',
            'last_name' => 'User',
            'business_name' => 'Sam Enterprises',
            'mobile_number' => '09123456789',
            'province' => 'Pampanga',
            'municipality' => 'City of Tarlac',
            'barangay' => 'San Rafael',
            'latitude' => '15.4800000',
            'longitude' => '120.5900000',
            'email' => 'province-test@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])
            ->assertSessionHasErrors(['province']);
    }

    public function test_registration_rejects_a_barangay_that_is_not_in_the_selected_municipality(): void
    {
        $this->post(route('register.store'), [
            'given_name' => 'Sam',
            'last_name' => 'User',
            'business_name' => 'Sam Enterprises',
            'mobile_number' => '09123456789',
            'province' => 'Tarlac',
            'municipality' => 'Anao',
            'barangay' => 'San Rafael',
            'latitude' => '15.4800000',
            'longitude' => '120.5900000',
            'email' => 'barangay-test@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])
            ->assertSessionHasErrors(['barangay']);
    }

    public function test_regular_users_cannot_access_admin_user_management(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->get(route('admin.users.approvals'))
            ->assertForbidden();
    }

    public function test_business_dashboard_is_available_to_users_and_admins(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->createBusinessProfile($user);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Welcome,')
            ->assertSee('My Business Profile')
            ->assertSee('Agency Support')
            ->assertSee('Recommended Programs')
            ->assertSee('Reports & Certifications')
            ->assertSee('My Assistance Overview')
            ->assertSee('Switch to night mode')
            ->assertSee('theme-toggle', false)
            ->assertSee('Support options to explore')
            ->assertSee('General categories, not personalized recommendations.')
            ->assertSee('Recent Notifications')
            ->assertSee('Quick Actions')
            ->assertSee(route('business-profile.show'), false)
            ->assertSee(route('business-support.recommendations'), false)
            ->assertDontSee('Business Progress Report')
            ->assertDontSee('Incubation Stage')
            ->assertDontSee('DOST SETUP')
            ->assertDontSee('Sample data')
            ->assertDontSee('Total sales')
            ->assertDontSee('Monthly sales goal')
            ->assertDontSee('dashboard-rail', false)
            ->assertDontSee('Manage users');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Administrator Dashboard')
            ->assertSee('MSME Management')
            ->assertSee('Agency Management')
            ->assertSee('Reports & Analytics')
            ->assertSee('User Administration')
            ->assertSee('Add MSME')
            ->assertSee('Switch to night mode')
            ->assertSee('theme-toggle', false)
            ->assertSee('Quick Actions')
            ->assertSee('Manage Services')
            ->assertSee('View Report')
            ->assertDontSee('Sales over time')
            ->assertSee('User Administration');
    }

    public function test_dashboard_summarizes_reported_agency_use_by_category(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $profile = $this->createBusinessProfile($user);
        $financingAgency = Agency::query()->create([
            'name' => 'Tarlac Financing Center',
            'category' => 'financing',
            'is_active' => true,
        ]);
        $trainingAgency = Agency::query()->create([
            'name' => 'Tarlac Training Center',
            'category' => 'training',
            'is_active' => true,
        ]);
        $profile->usedAgencies()->attach([$financingAgency->id, $trainingAgency->id]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 reported agencies by support category', false)
            ->assertSee('Financing options')
            ->assertSee('Training & capability')
            ->assertSee('SME financing programs')
            ->assertSee('Entrepreneurship training');
    }

    public function test_business_pages_are_opened_separately_from_user_navigation(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->createBusinessProfile($user);
        Agency::query()->create([
            'name' => 'Tarlac Business Center',
            'category' => 'training',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('business-profile.show'))
            ->assertOk()
            ->assertSee('My Business Profile')
            ->assertSee(route('business-profile.edit'), false)
            ->assertSee('Business type')
            ->assertSee('Sole Proprietorship');

        $this->get(route('business-support.agencies'))
            ->assertOk()
            ->assertSee('Agency Support')
            ->assertSee('Agencies your business has used')
            ->assertSee('Tarlac Business Center')
            ->assertSee('Business owner navigation');

        $this->get(route('business-support.recommendations'))
            ->assertOk()
            ->assertSee('Recommended Programs')
            ->assertSee('Incubation Stage')
            ->assertDontSee('Business Progress Report');

        $this->get(route('business-support.reports'))
            ->assertOk()
            ->assertSee('Reports & Certifications')
            ->assertSee('Business Progress Report')
            ->assertSee('Digital MSME Profile Certificate')
            ->assertDontSee('Incubation Stage');
    }

    public function test_business_portal_pages_require_a_completed_user_profile(): void
    {
        $unprofiledUser = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $portalRoutes = [
            'business-profile.show',
            'business-profile.edit',
            'business-support.agencies',
            'business-support.recommendations',
            'business-support.reports',
            'business-needs.index',
            'business-support.referrals.index',
            'business-support.assistance.index',
        ];

        foreach ([$unprofiledUser, $admin] as $user) {
            $this->actingAs($user);

            foreach ($portalRoutes as $route) {
                $this->get(route($route))->assertNotFound();
            }

            $this->get(route('business-profile.image', ['imageType' => 'profile']))->assertNotFound();
        }
    }

    public function test_business_owner_can_edit_profile_details_and_private_images(): void
    {
        Storage::fake('local');
        Notification::fake();
        $user = User::factory()->create(['role' => 'user', 'business_name' => 'Old Business Name']);
        $profile = $this->createBusinessProfile($user);
        $agency = Agency::query()->create(['name' => 'Profile Match Agency', 'category' => 'training', 'is_active' => true]);
        $service = Service::query()->create([
            'agency_id' => $agency->id,
            'name' => 'Handmade Goods Development Program',
            'description' => 'A program matched after profile updates.',
            'category' => 'training',
            'required_documents' => [],
            'application_process' => 'Contact the agency.',
            'contact_person' => 'Program Officer',
            'status' => Service::STATUS_ACTIVE,
        ]);
        EligibilityRequirement::query()->create([
            'service_id' => $service->id,
            'criteria' => ['business_size' => 'Micro', 'sector' => 'Handmade goods', 'location' => 'Tarlac', 'min_years' => 1],
        ]);
        $oldProfilePicturePath = 'user-profile-images/'.$user->id.'/old-profile.png';
        $oldBackgroundPath = 'user-profile-images/'.$user->id.'/old-background.png';
        Storage::disk('local')->put($oldProfilePicturePath, 'old profile image');
        Storage::disk('local')->put($oldBackgroundPath, 'old background image');
        $user->update([
            'profile_picture_path' => $oldProfilePicturePath,
            'profile_background_path' => $oldBackgroundPath,
        ]);

        $this->actingAs($user)
            ->get(route('business-profile.edit'))
            ->assertOk()
            ->assertSee('Edit Business Profile')
            ->assertSee('Business owner details')
            ->assertSee('image-crop-dialog')
            ->assertSee('Use photo')
            ->assertSee('Upload or replace profile picture')
            ->assertSee('Upload or replace welcome background');
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('business-profile.edit').'"', false);

        $pngContents = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/J4sAAAAASUVORK5CYII=', true);
        $this->put(route('business-profile.update'), [
            'given_name' => 'Taylor',
            'last_name' => 'Morcilla',
            'suffix' => 'Jr.',
            'business_name' => 'Updated Business Name',
            'email' => $user->email,
            'mobile_number' => $user->mobile_number,
            'province' => 'Tarlac',
            'municipality' => 'City of Tarlac',
            'barangay' => 'San Rafael',
            'latitude' => '15.48',
            'longitude' => '120.59',
            'business_type' => 'Partnership',
            'year_established' => 2018,
            'total_assets' => '250000.00',
            'annual_gross_sales' => '420000.00',
            'employee_count' => 5,
            'business_activity' => 'Other',
            'business_activity_other' => 'Handmade goods',
            'main_market' => 'Regional',
            'challenges' => ['Financing', 'Other'],
            'challenge_other' => 'Limited credit access',
            'product_service_updates' => 'Added online sales.',
            'production_inputs' => ['Raw materials', 'Other'],
            'production_input_other' => 'Packaging',
            'profile_picture' => UploadedFile::fake()->createWithContent('profile.png', $pngContents),
            'background_picture' => UploadedFile::fake()->createWithContent('background.png', $pngContents),
        ])
            ->assertRedirect(route('business-profile.show'))
            ->assertSessionHas('status');

        $profile->refresh();
        $user->refresh();
        $this->assertSame('Taylor Morcilla Jr.', $user->name);
        $this->assertSame('Taylor', $user->given_name);
        $this->assertSame('Morcilla', $user->last_name);
        $this->assertSame('Jr.', $user->suffix);
        $this->assertSame('Updated Business Name', $user->business_name);
        $this->assertSame('Partnership', $profile->business_type);
        $this->assertSame(2018, $profile->established_year);
        $this->assertSame('Handmade goods', $profile->business_activity_other);
        $this->assertSame(['Financing', 'Other'], $profile->key_challenges);
        Notification::assertSentTo($user, BusinessRecommendationNotification::class, fn ($notification) => $notification->serviceId === $service->id);
        $this->assertDatabaseHas('audit_logs', [
            'agency_id' => null,
            'user_id' => $user->id,
            'entity_type' => BusinessProfile::class,
            'entity_id' => $profile->id,
            'action' => 'msme.profile_updated',
        ]);
        Storage::disk('local')->assertExists($user->profile_picture_path);
        Storage::disk('local')->assertExists($user->profile_background_path);
        Storage::disk('local')->assertMissing($oldProfilePicturePath);
        Storage::disk('local')->assertMissing($oldBackgroundPath);

        $this->get(route('business-profile.image', ['imageType' => 'profile']))->assertOk();
        $this->get(route('business-profile.image', ['imageType' => 'background']))->assertOk();
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('has-background-image')
            ->assertSee(route('business-profile.image', ['imageType' => 'background']), false);

        $otherUser = User::factory()->create(['role' => 'user']);
        $this->actingAs($otherUser)
            ->get(route('business-profile.image', ['imageType' => 'profile']))
            ->assertNotFound();
        $this->get(route('admin.users.image', ['user' => $user, 'imageType' => 'profile']))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.businesses.index'))
            ->assertOk()
            ->assertSee('Taylor Morcilla Jr.');
        $this->get(route('admin.businesses.edit', $profile))
            ->assertOk()
            ->assertSee('Business owner account')
            ->assertSee('Taylor Morcilla Jr.')
            ->assertSee(route('admin.users.image', ['user' => $user, 'imageType' => 'profile']), false)
            ->assertSee(route('admin.users.image', ['user' => $user, 'imageType' => 'background']), false);
        $this->get(route('admin.users.image', ['user' => $user, 'imageType' => 'profile']))->assertOk();
        $this->get(route('admin.users.image', ['user' => $user, 'imageType' => 'background']))->assertOk();
    }

    public function test_business_profile_update_validates_other_details_and_uploaded_image_types(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user']);
        $profile = $this->createBusinessProfile($user);

        $this->actingAs($user)
            ->put(route('business-profile.update'), [
                'given_name' => 'Invalid-Name1',
                'last_name' => $user->last_name,
                'suffix' => $user->suffix,
                'business_name' => $user->business_name,
                'business_type' => $profile->business_type,
                'year_established' => $profile->established_year,
                'total_assets' => $profile->total_assets,
                'annual_gross_sales' => $profile->annual_gross_sales,
                'employee_count' => $profile->employee_count,
                'business_activity' => $profile->business_activity,
                'main_market' => $profile->main_market,
                'challenges' => ['Other'],
                'production_inputs' => [],
                'profile_picture' => UploadedFile::fake()->create('not-an-image.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['given_name', 'challenge_other', 'profile_picture']);

        $this->assertSame('Sole Proprietorship', $profile->fresh()->business_type);
        $this->assertSame($user->given_name, $user->fresh()->given_name);
        Storage::disk('local')->assertDirectoryEmpty('user-profile-images/'.$user->id);
    }

    public function test_dashboard_enterprise_tag_uses_total_asset_brackets(): void
    {
        foreach ([
            ['3000000.00', 'Micro Enterprise'],
            ['3000000.01', 'Small Enterprise'],
            ['15000000.01', 'Medium Enterprise'],
            ['100000000.01', 'Large Enterprise'],
        ] as [$assets, $expectedTag]) {
            $profile = new BusinessProfile(['total_assets' => $assets]);

            $this->assertSame($expectedTag, $profile->enterpriseSize());
        }
    }

    public function test_users_without_a_business_profile_are_sent_to_onboarding(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('business-profile.create'));

        $this->get(route('business-profile.create'))
            ->assertOk()
            ->assertSee('class="admin-brand-logo"', false)
            ->assertSee('border-left: 3px solid #d5bc72', false)
            ->assertSee('Complete your business profile')
            ->assertSee('Sole Proprietorship')
            ->assertSee('Year established')
            ->assertSee('Key challenges')
            ->assertSee('name="challenges[]" value="Financing"', false)
            ->assertSee('name="challenges[]" value="Manpower"', false)
            ->assertSee('name="production_inputs[]" value="Raw materials"', false)
            ->assertSee('name="production_inputs[]" value="Other"', false)
            ->assertSee('DTI / SEC / CDA Registration')
            ->assertSee('name="documents[owner_id]"', false)
            ->assertSee('Data Privacy Act of 2012')
            ->assertSee('name="privacy_consent"', false)
            ->assertSee('id="challenge-other-field"  hidden', false);
    }

    public function test_business_profile_and_required_documents_can_be_saved(): void
    {
        Storage::fake('local');
        Queue::fake();
        $user = User::factory()->create(['role' => 'user', 'province' => 'Tarlac', 'municipality' => 'Concepcion']);
        $agency = Agency::query()->create(['name' => 'Local Enterprise Center', 'category' => 'training']);

        $this->actingAs($user)
            ->post(route('business-profile.store'), [
                'business_type' => 'Sole Proprietorship',
                'year_established' => '2010-05-01',
                'total_assets' => '125000.50',
                'annual_gross_sales' => '450000',
                'employee_count' => '4',
                'business_activity' => 'Other',
                'business_activity_other' => 'Handmade crafts',
                'main_market' => 'Regional',
                'challenges' => ['Financing', 'Other'],
                'challenge_other' => 'Limited access to credit',
                'product_service_updates' => 'Added a new product line.',
                'production_inputs' => ['Raw materials', 'Other'],
                'production_input_other' => 'Packaging',
                'agency_ids' => [$agency->id],
                'privacy_consent' => '1',
                'documents' => [
                    'registration' => UploadedFile::fake()->create('registration.pdf', 100, 'application/pdf'),
                    'owner_id' => UploadedFile::fake()->create('owner-id.jpg', 100, 'image/jpeg'),
                    'permit' => UploadedFile::fake()->create('permit.png', 100, 'image/png'),
                ],
                'other_certifications' => [
                    UploadedFile::fake()->create('award-one.pdf', 100, 'application/pdf'),
                    UploadedFile::fake()->create('award-two.png', 100, 'image/png'),
                ],
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $profile = $user->businessProfile()->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'agency_id' => null,
            'user_id' => $user->id,
            'entity_type' => BusinessProfile::class,
            'entity_id' => $profile->id,
            'action' => 'msme.profile_created',
        ]);
        $this->assertSame(2010, $profile->established_year);
        $this->assertSame(['Financing', 'Other'], $profile->key_challenges);
        $this->assertCount(5, $profile->documentVerifications);
        $this->assertCount(2, $profile->documentVerifications->where('document_category', 'other_certification'));
        $this->assertSame(
            ['uploaded'],
            $profile->documentVerifications->pluck('status')->unique()->values()->all(),
        );
        $this->actingAs($user)
            ->get(route('business-profile.show'))
            ->assertOk()
            ->assertSee('Business document verification')
            ->assertSee('Uploaded');
        $this->assertSame([$agency->id], $profile->usedAgencies()->pluck('agencies.id')->all());
        $secondAgency = Agency::query()->create(['name' => 'Community College', 'category' => 'training']);
        $this->put(route('business-profile.agency-usage.update'), [
            'agency_ids' => [$agency->id, $secondAgency->id],
        ])->assertRedirect(route('business-support.agencies'));
        $this->assertEqualsCanonicalizing(
            [$agency->id, $secondAgency->id],
            $profile->fresh()->usedAgencies()->pluck('agencies.id')->all()
        );
        $this->assertNotNull($profile->privacy_notice_accepted_at);
        $this->assertSame('2026-11-26-v1', $profile->privacy_notice_version);
        $this->assertDatabaseHas('business_profiles', [
            'user_id' => $user->id,
            'business_type' => 'Sole Proprietorship',
            'main_market' => 'Regional',
        ]);
        Storage::disk('local')->assertExists($profile->documents['registration']);
        Storage::disk('local')->assertExists($profile->documents['owner_id']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My Business Profile')
            ->assertSee('Agency Support')
            ->assertDontSee('Handmade crafts')
            ->assertDontSee('2010');

        $this->get(route('business-profile.show'))
            ->assertOk()
            ->assertSee('Handmade crafts')
            ->assertSee('2010');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Business registration report')
            ->assertSee('Total registered businesses')
            ->assertSee('Concepcion')
            ->assertSee('Financing')
            ->assertSee('Raw materials')
            ->assertSee('Local Enterprise Center');
    }

    public function test_business_profile_requires_registration_and_owner_id_documents(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('business-profile.store'), [
                'business_type' => 'Partnership',
                'year_established' => '2010-01-01',
                'total_assets' => '1',
                'annual_gross_sales' => '1',
                'employee_count' => '1',
                'business_activity' => 'Sales',
                'main_market' => 'Local',
            ])
            ->assertSessionHasErrors(['documents.registration', 'documents.owner_id', 'privacy_consent']);
    }

    public function test_other_business_options_require_a_specification(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('business-profile.store'), [
                'business_type' => 'Partnership',
                'year_established' => '2010-01-01',
                'total_assets' => '1',
                'annual_gross_sales' => '1',
                'employee_count' => '1',
                'business_activity' => 'Other',
                'main_market' => 'Local',
                'challenges' => ['Other'],
                'production_inputs' => ['Other'],
                'documents' => [
                    'registration' => UploadedFile::fake()->create('registration.pdf', 100, 'application/pdf'),
                    'owner_id' => UploadedFile::fake()->create('owner-id.jpg', 100, 'image/jpeg'),
                ],
            ])
            ->assertSessionHasErrors([
                'business_activity_other',
                'challenge_other',
                'production_input_other',
            ]);

        $this->assertDatabaseCount('business_profiles', 0);
    }

    public function test_admins_can_view_users_and_change_their_roles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($user->email);

        $this->patch(route('admin.users.role.update', $user), ['role' => 'admin'])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_cannot_remove_their_own_admin_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $admin), ['role' => 'user'])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);
    }

    public function test_an_existing_account_can_be_promoted_with_the_console_command(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->artisan('users:make-admin', ['email' => $user->email])
            ->expectsOutput("{$user->email} is now an admin.")
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_users_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('class="public-brand-emblem"', false)
            ->assertSee('public-nav-primary');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('business-profile.create'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_users_with_a_business_profile_go_to_the_dashboard_after_login(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $this->createBusinessProfile($user);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_user_can_download_business_progress_report_in_csv(): void
    {
        $user = User::factory()->create();
        $this->createBusinessProfile($user);

        $response = $this->actingAs($user)->get(route('reports.business-progress', ['format' => 'csv']));

        $response->assertOk();
        $response->assertDownload('business-progress-report.csv');
    }

    public function test_user_can_download_business_progress_report_in_pdf(): void
    {
        $user = User::factory()->create();
        $this->createBusinessProfile($user);

        $response = $this->actingAs($user)->get(route('reports.business-progress', ['format' => 'pdf']));

        $response->assertOk();
        $response->assertDownload('business-progress-report.pdf');
    }

    public function test_user_can_download_digital_msme_profile_certificate(): void
    {
        $user = User::factory()->create();
        $this->createBusinessProfile($user);

        $response = $this->actingAs($user)->get(route('reports.digital-certificate'));

        $response->assertOk();
        $response->assertDownload('digital-msme-profile-certificate.pdf');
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
            'product_service_updates' => null,
            'production_inputs' => [],
            'documents' => [
                'registration' => 'business-documents/registration.pdf',
                'owner_id' => 'business-documents/owner-id.jpg',
                'other_certifications' => [],
            ],
        ]);
    }
}
