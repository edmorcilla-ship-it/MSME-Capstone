<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_users_cannot_manage_businesses_or_agencies(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.businesses.index'))
            ->assertForbidden();

        $this->get(route('admin.agencies.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_a_business_profile(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create([
            'role' => 'user',
            'business_name' => 'Original Enterprise',
        ]);
        $this->actingAs($admin);

        $this->get(route('admin.businesses.index'))
            ->assertOk()
            ->assertSee('Registered businesses')
            ->assertDontSee($owner->business_name);

        $this->post(route('admin.businesses.store'), array_merge(
            $this->businessData($owner, ['business_name' => 'Updated Enterprise']),
            [
                'privacy_consent' => '1',
                'documents' => [
                    'registration' => UploadedFile::fake()->create('registration.pdf', 100, 'application/pdf'),
                    'owner_id' => UploadedFile::fake()->create('owner-id.jpg', 100, 'image/jpeg'),
                ],
            ]
        ))
            ->assertRedirect(route('admin.businesses.index'));

        $profile = $owner->businessProfile()->firstOrFail();
        $this->assertSame('Updated Enterprise', $owner->fresh()->business_name);
        $this->assertSame([], $profile->key_challenges);
        $this->assertDatabaseHas('business_profiles', [
            'id' => $profile->id,
            'user_id' => $owner->id,
            'business_type' => 'Sole Proprietorship',
        ]);
        $this->assertNotNull($profile->privacy_notice_accepted_at);
        Storage::disk('local')->assertExists($profile->documents['registration']);
        Storage::disk('local')->assertExists($profile->documents['owner_id']);
        $this->get(route('admin.businesses.documents.download', [$profile, 'registration']))
            ->assertOk();
        $oldRegistrationPath = $profile->documents['registration'];

        $this->get(route('admin.businesses.edit', $profile))
            ->assertOk()
            ->assertSee('Updated Enterprise');

        $this->put(route('admin.businesses.update', $profile), $this->businessData($owner, [
            'business_name' => 'Final Enterprise',
            'total_assets' => '250000.00',
            'challenges' => ['Financing'],
            'documents' => [
                'registration' => UploadedFile::fake()->create('new-registration.pdf', 100, 'application/pdf'),
            ],
        ]))
            ->assertRedirect(route('admin.businesses.index'));

        $this->assertSame('Final Enterprise', $owner->fresh()->business_name);
        $this->assertEquals(250000, $profile->fresh()->total_assets);
        $this->assertSame(['Financing'], $profile->fresh()->key_challenges);
        Storage::disk('local')->assertExists($oldRegistrationPath);
        $this->assertDatabaseHas('document_verifications', [
            'business_profile_id' => $profile->id,
            'file_path' => $oldRegistrationPath,
            'is_current' => false,
        ]);
        Storage::disk('local')->assertExists($profile->fresh()->documents['registration']);
        $ownerIdPath = $profile->fresh()->documents['owner_id'];
        $profilePicturePath = "user-profile-images/{$owner->id}/profile.jpg";
        $backgroundPicturePath = "user-profile-images/{$owner->id}/background.jpg";
        Storage::disk('local')->put($profilePicturePath, 'profile image');
        Storage::disk('local')->put($backgroundPicturePath, 'background image');
        $owner->update([
            'profile_picture_path' => $profilePicturePath,
            'profile_background_path' => $backgroundPicturePath,
        ]);
        Password::createToken($owner->fresh());
        $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'data' => ['message' => 'Owner notification'],
        ]);
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            'id' => 'owner-session-'.$owner->id,
            'user_id' => $owner->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => time(),
        ]);

        $this->get(route('admin.businesses.index'))
            ->assertOk()
            ->assertSee('Are you sure you want to permanently delete the owner account for')
            ->assertSee('Yes, delete account')
            ->assertSee('No, cancel')
            ->assertSee('Administrator password')
            ->assertSee('delete-business-'.$profile->id)
            ->assertDontSee('confirm(\'Delete this business profile?', false);

        $this->from(route('admin.businesses.index'))
            ->delete(route('admin.businesses.destroy', $profile), [
                'current_password' => 'incorrect-password',
                'delete_profile_id' => $profile->id,
            ])
            ->assertSessionHasErrors('current_password');
        $this->assertDatabaseHas('business_profiles', ['id' => $profile->id]);
        $this->assertDatabaseHas('users', ['id' => $owner->id]);
        Storage::disk('local')->assertExists($ownerIdPath);

        $this->from(route('admin.businesses.index'))
            ->delete(route('admin.businesses.destroy', $profile), [
                'current_password' => 'password',
                'delete_profile_id' => $profile->id,
            ])
            ->assertRedirect(route('admin.businesses.index'))
            ->assertSessionHas('status', 'Business owner account and all associated data were deleted.');

        $this->assertDatabaseMissing('business_profiles', ['id' => $profile->id]);
        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseCount('document_verifications', 0);
        $this->assertDatabaseCount('document_verification_histories', 0);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $owner->id,
        ]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $owner->email]);
        $this->assertDatabaseMissing('sessions', ['id' => 'owner-session-'.$owner->id]);
        Storage::disk('local')->assertMissing($ownerIdPath);
        Storage::disk('local')->assertMissing($oldRegistrationPath);
        Storage::disk('local')->assertMissing($profilePicturePath);
        Storage::disk('local')->assertMissing($backgroundPicturePath);
    }

    public function test_admin_can_create_a_business_and_a_functional_owner_login_together(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $existingOwner = User::factory()->create(['role' => 'user']);
        $this->actingAs($admin)
            ->get(route('admin.businesses.create'))
            ->assertOk()
            ->assertSee('Create owner login')
            ->assertSee('Given name')
            ->assertSee('Last name')
            ->assertDontSee('Owner name')
            ->assertSee('Owner email')
            ->assertSee('Confirm password');

        $businessData = $this->businessData($existingOwner, [
            'user_id' => null,
            'business_name' => 'New Owner Enterprises',
        ]);
        $this->post(route('admin.businesses.store'), array_merge(
            $businessData,
            [
                'owner_given_name' => 'New',
                'owner_last_name' => 'Owner',
                'email' => 'new-owner@example.com',
                'password' => 'correct-horse-battery',
                'password_confirmation' => 'correct-horse-battery',
                'privacy_consent' => '1',
                'documents' => [
                    'registration' => UploadedFile::fake()->create('registration.pdf', 100, 'application/pdf'),
                    'owner_id' => UploadedFile::fake()->create('owner-id.jpg', 100, 'image/jpeg'),
                ],
            ]
        ))->assertRedirect(route('admin.businesses.index'))
            ->assertSessionHas('status', 'Business profile and owner login created.');

        $owner = User::query()->where('email', 'new-owner@example.com')->firstOrFail();
        $this->assertSame('New', $owner->given_name);
        $this->assertSame('Owner', $owner->last_name);
        $this->assertSame('New Owner', $owner->name);
        $this->assertSame('New Owner Enterprises', $owner->business_name);
        $this->assertSame('user', $owner->role);
        $this->assertTrue($owner->account_approved);
        $this->assertNotNull($owner->businessProfile);

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $owner->email,
            'password' => 'correct-horse-battery',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_admin_must_supply_required_business_documents_and_privacy_consent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)
            ->post(route('admin.businesses.store'), $this->businessData($owner))
            ->assertSessionHasErrors(['privacy_consent', 'documents.registration', 'documents.owner_id']);

        $this->assertDatabaseCount('business_profiles', 0);
    }

    public function test_admin_dashboard_reports_profile_distributions_and_reported_agency_use(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $firstOwner = User::factory()->create(['role' => 'user', 'province' => 'Tarlac', 'municipality' => 'Concepcion']);
        $secondOwner = User::factory()->create(['role' => 'user', 'province' => 'Tarlac', 'municipality' => 'Concepcion']);
        $thirdOwner = User::factory()->create(['role' => 'user', 'province' => 'Tarlac', 'municipality' => 'Paniqui']);
        $fourthOwner = User::factory()->create(['role' => 'user', 'province' => 'Tarlac', 'municipality' => 'Paniqui']);
        User::factory()->create(['role' => 'user', 'province' => 'Tarlac', 'municipality' => 'Bamban']);

        $firstProfile = $this->createBusinessProfile($firstOwner);
        $firstProfile->update([
            'business_type' => 'Cooperative',
            'main_market' => 'Export',
            'key_challenges' => ['Financing', 'Logistics'],
            'production_inputs' => ['Equipment'],
        ]);
        $secondProfile = $this->createBusinessProfile($secondOwner);
        $secondProfile->update([
            'business_type' => 'Cooperative',
            'key_challenges' => ['Financing'],
            'production_inputs' => ['Skills'],
        ]);
        $thirdProfile = $this->createBusinessProfile($thirdOwner);
        $this->createBusinessProfile($fourthOwner)->update(['main_market' => 'Online']);

        $dti = Agency::query()->create(['name' => 'DTI', 'category' => 'training']);
        $sbCorp = Agency::query()->create(['name' => 'SBCorp', 'category' => 'financing']);
        $firstProfile->usedAgencies()->sync([$dti->id]);
        $secondProfile->usedAgencies()->sync([$dti->id]);
        $thirdProfile->usedAgencies()->sync([$sbCorp->id]);

        $response = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total registered businesses')
            ->assertSee('Most common business type')
            ->assertSeeInOrder(['Total registered businesses', '4', 'Most common business type', 'Cooperative', '2 businesses'])
            ->assertSee('Most common main market')
            ->assertSeeInOrder(['Most common main market', 'Local', '2 businesses'])
            ->assertSee('MSME Distribution by Size')
            ->assertSee('MSME by Municipality')
            ->assertSee('<svg class="municipality-map"', false)
            ->assertSee('Tarlac Province municipality map')
            ->assertSee('geoBoundaries')
            ->assertSee('href="https://www.geoboundaries.org/"', false)
            ->assertSeeInOrder(['MSME by Municipality', 'Concepcion', '50%', 'Paniqui', '50%'])
            ->assertSee('style="width: 100%; background: #edc948"', false)
            ->assertSee('style="width: 100%; background: #b85c00"', false)
            ->assertSee('Bamban: 0 businesses')
            ->assertSee('Assistance Status')
            ->assertSeeInOrder(['Reported agency support', '3', '75%', 'No agency use reported', '1', '25%'])
            ->assertSee('Top MSME Needs')
            ->assertSeeInOrder(['Top MSME Needs', 'Financing', '2', 'Logistics', '1'])
            ->assertSee('Business Types')
            ->assertSee('100% Total')
            ->assertSee('class="business-type-card type-cooperative"', false)
            ->assertSee('class="business-type-card-share">50<span>%</span>', false)
            ->assertSee('Most common production inputs')
            ->assertSee('Equipment')
            ->assertSee('Agencies used by businesses')
            ->assertSee('Recent System Activities')
            ->assertSee('MSME registered')
            ->assertSee('Assistance record added')
            ->assertSee('User / Record')
            ->assertSee('Quick Actions')
            ->assertSeeInOrder(['Add MSME', 'Add Agency', 'Manage Services', 'View Report'])
            ->assertSeeInOrder(['DTI', '2', 'SBCorp', '1']);

        preg_match('/<svg class="municipality-map".*?<\/svg>/s', $response->getContent(), $mapMarkup);
        $this->assertNotEmpty($mapMarkup);
        preg_match_all('/<path [^>]*fill="([^"]+)"/', $mapMarkup[0], $mapColors);
        $municipalityCount = \count(json_decode(
            file_get_contents(resource_path('data/tarlac-municipality-map.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        )['municipalities']);

        $this->assertCount($municipalityCount, $mapColors[1]);
        $this->assertCount($municipalityCount, array_unique($mapColors[1]));
    }

    public function test_admin_can_manage_agencies_and_active_entries_appear_on_business_dashboards(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'user']);
        $this->createBusinessProfile($owner);
        $this->actingAs($admin);

        $this->post(route('admin.agencies.store'), [
            'name' => 'Tarlac Innovation Hub',
            'category' => 'market_access',
            'description' => 'Local business support.',
            'website_url' => 'https://example.org/support',
            'logo_url' => '',
            'display_order' => 5,
            'is_active' => '1',
        ])->assertRedirect(route('admin.agencies.index'));

        $agency = Agency::query()->where('name', 'Tarlac Innovation Hub')->firstOrFail();
        $this->assertTrue($agency->is_active);

        $this->actingAs($owner)
            ->get(route('business-support.agencies'))
            ->assertOk()
            ->assertSee('Tarlac Innovation Hub')
            ->assertSee('https://example.org/support', false);

        $owner->businessProfile->usedAgencies()->sync([$agency->id]);

        $this->actingAs($admin)
            ->put(route('admin.agencies.update', $agency), [
                'name' => 'Tarlac Business Center',
                'category' => 'training',
                'description' => 'Updated support listing.',
                'website_url' => 'https://example.org/center',
                'logo_url' => '',
                'display_order' => 1,
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.agencies.index'));

        $this->assertDatabaseHas('agencies', [
            'id' => $agency->id,
            'name' => 'Tarlac Business Center',
            'category' => 'training',
            'is_active' => 0,
        ]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertDontSee('https://example.org/center', false);

        $this->actingAs($owner)
            ->put(route('business-profile.agency-usage.update'), ['agency_ids' => [$agency->id]])
            ->assertRedirect(route('business-support.agencies'));

        $this->actingAs($admin)
            ->delete(route('admin.agencies.destroy', $agency))
            ->assertRedirect(route('admin.agencies.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('agencies', ['id' => $agency->id, 'is_active' => 0]);
        $this->assertDatabaseHas('business_profile_agency_usage', [
            'agency_id' => $agency->id,
            'business_profile_id' => $owner->businessProfile->id,
        ]);
    }

    public function test_agency_urls_must_use_https(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.agencies.store'), [
                'name' => 'Unsafe link',
                'category' => 'training',
                'description' => '',
                'website_url' => 'http://example.org',
                'logo_url' => '',
                'display_order' => 0,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors(['website_url']);

        $this->assertDatabaseMissing('agencies', ['name' => 'Unsafe link']);
    }

    private function businessData(User $owner, array $overrides = []): array
    {
        return array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Test Enterprise',
            'business_type' => 'Sole Proprietorship',
            'established_year' => 2020,
            'total_assets' => '100000.00',
            'annual_gross_sales' => '250000.00',
            'employee_count' => 3,
            'business_activity' => 'Sales',
            'business_activity_other' => '',
            'main_market' => 'Local',
            'challenges' => [],
            'challenge_other' => '',
            'product_service_updates' => '',
            'production_inputs' => [],
            'production_input_other' => '',
        ], $overrides);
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
