<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\AssistanceRecord;
use App\Models\BusinessNeed;
use App\Models\BusinessProfile;
use App\Models\EligibilityRequirement;
use App\Models\Referral;
use App\Models\Service;
use App\Models\User;
use App\Notifications\BusinessAssistanceNotification;
use App\Notifications\BusinessRecommendationNotification;
use App\Notifications\BusinessReferralStatusNotification;
use Database\Seeders\BusinessOwnerDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserMsmePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_needs_are_owned_audited_and_drive_new_recommendations(): void
    {
        Notification::fake();
        $agency = $this->createAgency('Training Agency');
        $service = $this->createService($agency, 'Food business training', 'training');
        $owner = $this->createOwner('Owner One', 'Food Products');
        $otherOwner = $this->createOwner('Owner Two', 'Other Products');

        $this->assertSame($owner->businessProfile->id, $owner->msme->id);

        $this->actingAs($owner)
            ->post(route('business-needs.store'), [
                'category' => 'training',
                'description' => 'Food safety training for staff.',
                'priority' => 'high',
                'preferred_timeline' => 'Within 3 months',
            ])
            ->assertRedirect();

        $need = BusinessNeed::query()->where('msme_id', $owner->businessProfile->id)->firstOrFail();
        $this->assertSame('open', $need->status);
        $this->assertDatabaseHas('audit_logs', [
            'agency_id' => null,
            'user_id' => $owner->id,
            'entity_type' => BusinessNeed::class,
            'entity_id' => $need->id,
            'action' => 'msme.need_created',
        ]);
        Notification::assertSentTo($owner, BusinessRecommendationNotification::class, fn ($notification) => $notification->serviceId === $service->id);

        $otherNeed = $otherOwner->businessProfile->businessNeeds()->create([
            'category' => 'financing',
            'description' => 'A need belonging to the other owner.',
            'priority' => 'normal',
            'status' => 'open',
        ]);
        $this->get(route('business-needs.show', $otherNeed))->assertForbidden();
        $this->put(route('business-needs.update', $otherNeed), [
            'category' => 'training',
            'description' => 'Unauthorized update.',
            'priority' => 'urgent',
            'status' => 'closed',
        ])->assertForbidden();

        $this->put(route('business-needs.update', $need), [
            'category' => 'training',
            'description' => 'Updated training need.',
            'priority' => 'normal',
            'preferred_timeline' => 'This year',
            'status' => 'closed',
        ])->assertRedirect(route('business-needs.show', $need));
        $this->get(route('business-needs.index', ['status' => 'closed']))
            ->assertOk()
            ->assertSee('Updated training need.');
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => BusinessNeed::class,
            'entity_id' => $need->id,
            'action' => 'msme.need_updated',
        ]);
    }

    public function test_recommendations_are_matched_and_referrals_are_read_only_and_owner_scoped(): void
    {
        $firstAgency = $this->createAgency('Agency One');
        $secondAgency = $this->createAgency('Agency Two');
        $firstOwner = $this->createOwner('Food Owner', 'Food Business', [
            'business_activity' => 'Food',
            'total_assets' => 500000,
            'municipality' => 'City of Tarlac',
        ]);
        $secondOwner = $this->createOwner('Retail Owner', 'Retail Business', [
            'business_activity' => 'Retail',
            'total_assets' => 5000000,
            'municipality' => 'Concepcion',
        ]);
        $firstService = $this->createService($firstAgency, 'Food growth program', 'training', [
            'business_size' => 'Micro',
            'sector' => 'Food',
            'location' => 'Tarlac',
            'min_years' => 1,
        ]);
        $secondService = $this->createService($secondAgency, 'Retail financing program', 'financing', [
            'business_size' => 'Small',
            'sector' => 'Retail',
            'location' => 'Tarlac',
            'min_years' => 2,
        ]);
        $otherReferral = $this->createReferral($secondOwner->businessProfile, $secondService);

        $this->actingAs($firstOwner)
            ->get(route('business-support.recommendations'))
            ->assertOk()
            ->assertSee('Food growth program')
            ->assertSee('Matches your sector (Food).')
            ->assertDontSee('Retail financing program');
        $this->get(route('business-support.service', $firstService))
            ->assertOk()
            ->assertSee($firstAgency->name)
            ->assertSee('Eligibility requirements');

        $this->post(route('business-support.referral-request', $firstService))
            ->assertRedirect();
        $ownReferral = Referral::query()
            ->where('msme_id', $firstOwner->businessProfile->id)
            ->where('service_id', $firstService->id)
            ->firstOrFail();
        $this->assertSame('received', $ownReferral->status);
        $this->assertSame($firstOwner->id, $ownReferral->referred_by_user_id);
        $this->get(route('business-support.referral', $ownReferral))
            ->assertOk()
            ->assertSee('Status timeline')
            ->assertSee('Received');
        $this->get(route('business-support.referral', $otherReferral))->assertForbidden();
        $this->patch('/my-referrals/'.$ownReferral->id, ['status' => 'completed'])->assertMethodNotAllowed();
        $this->patch(route('agency-admin.referrals.status', $ownReferral), ['status' => 'completed'])->assertForbidden();
        $this->get(route('agency-admin.services.index'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();

        $this->post(route('business-support.referral-request', $firstService))
            ->assertSessionHasErrors('service');
    }

    public function test_assistance_is_read_only_filtered_and_scoped_to_the_owner(): void
    {
        Storage::fake('local');
        $agency = $this->createAgency('Assistance Agency');
        $otherAgency = $this->createAgency('Other Assistance Agency');
        $owner = $this->createOwner('Owner One', 'First Business');
        $otherOwner = $this->createOwner('Owner Two', 'Second Business');
        $service = $this->createService($agency, 'Technical support');
        $otherService = $this->createService($otherAgency, 'Marketing support');
        $referral = $this->createReferral($owner->businessProfile, $service);
        $otherReferral = $this->createReferral($otherOwner->businessProfile, $otherService);
        $path = 'agency-assistance/'.$agency->id.'/1/document.pdf';
        Storage::disk('local')->put($path, 'private document');
        $record = $this->createAssistance($referral, ['documents' => [$path]]);
        $otherRecord = $this->createAssistance($otherReferral);

        $this->actingAs($owner)
            ->get(route('business-support.assistance.index'))
            ->assertOk()
            ->assertSee('Technical support')
            ->assertDontSee('Marketing support')
            ->assertSee('Technical assistance');
        $this->get(route('business-support.assistance-detail', $record))
            ->assertOk()
            ->assertSee($agency->name)
            ->assertSee('Description');
        $this->get(route('business-support.assistance-detail', $otherRecord))->assertForbidden();
        $this->get(route('business-support.assistance-document', [$record, 0]))->assertOk()->assertDownload();
        $this->get(route('business-support.assistance-document', [$otherRecord, 0]))->assertForbidden();
        $this->put('/my-assistance/'.$record->id, ['status' => 'cancelled'])->assertMethodNotAllowed();
    }

    public function test_agencies_notify_the_owner_about_referral_status_and_assistance(): void
    {
        Notification::fake();
        $agency = $this->createAgency('Partner Agency');
        $agencyAccount = User::factory()->create([
            'role' => 'agency',
            'agency_id' => $agency->id,
            'agency_approved_at' => now(),
        ]);
        $owner = $this->createOwner('Owner One', 'First Business');
        $service = $this->createService($agency, 'Business training');
        $referral = $this->createReferral($owner->businessProfile, $service);

        $this->actingAs($agencyAccount)
            ->patch(route('agency-admin.referrals.status', $referral), [
                'status' => 'under_review',
            ])
            ->assertRedirect();
        Notification::assertSentTo($owner, BusinessReferralStatusNotification::class);

        $this->post(route('agency-admin.assistance.store'), [
            'referral_id' => $referral->id,
            'type' => 'training',
            'description' => 'Staff training session.',
            'provided_at' => now()->toDateString(),
            'status' => 'provided',
        ])->assertRedirect();
        Notification::assertSentTo($owner, BusinessAssistanceNotification::class);
    }

    public function test_demo_seed_provides_two_owners_agencies_and_recommended_services(): void
    {
        $this->seed(BusinessOwnerDemoSeeder::class);

        $this->assertSame(2, User::query()->whereIn('email', [
            'msme-owner-a@example.com',
            'msme-owner-b@example.com',
        ])->count());
        $this->assertSame(2, BusinessProfile::query()->whereHas('user', fn ($query) => $query
            ->whereIn('email', ['msme-owner-a@example.com', 'msme-owner-b@example.com']))->count());
        $this->assertSame(2, Agency::query()->whereIn('name', [
            'Agency Isolation Demo A',
            'Agency Isolation Demo B',
        ])->count());
        $this->assertSame(3, Service::query()->whereHas('agency', fn ($query) => $query
            ->whereIn('name', ['Agency Isolation Demo A', 'Agency Isolation Demo B']))->count());
    }

    private function createAgency(string $name): Agency
    {
        return Agency::query()->create([
            'name' => $name,
            'category' => 'training',
            'is_active' => true,
        ]);
    }

    private function createOwner(string $name, string $businessName, array $profileOverrides = []): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'business_name' => $businessName,
            'role' => 'user',
            'account_approved' => true,
            'province' => 'Tarlac',
            'municipality' => 'City of Tarlac',
            'barangay' => 'San Rafael',
            'mobile_number' => '09123456789',
        ]);
        $user->businessProfile()->create(array_merge([
            'business_type' => 'Sole Proprietorship',
            'established_year' => 2020,
            'total_assets' => 500000,
            'annual_gross_sales' => 900000,
            'employee_count' => 4,
            'business_activity' => 'Food',
            'main_market' => 'Local',
            'key_challenges' => [],
            'production_inputs' => [],
            'documents' => ['other_certifications' => []],
        ], $profileOverrides));

        return $user->fresh();
    }

    private function createService(Agency $agency, string $name, string $category = 'training', array $criteria = []): Service
    {
        $service = Service::query()->create([
            'agency_id' => $agency->id,
            'name' => $name,
            'description' => 'Support for local MSMEs.',
            'category' => $category,
            'required_documents' => ['Business registration'],
            'application_process' => 'Contact the agency.',
            'contact_person' => 'Program Officer',
            'status' => 'active',
        ]);
        if ($criteria !== []) {
            EligibilityRequirement::query()->create([
                'service_id' => $service->id,
                'criteria' => $criteria,
            ]);
        }

        return $service;
    }

    private function createReferral(BusinessProfile $profile, Service $service): Referral
    {
        return Referral::query()->create([
            'msme_id' => $profile->id,
            'service_id' => $service->id,
            'agency_id' => $service->agency_id,
            'referred_by_user_id' => $profile->user_id,
            'referring_party' => $profile->user?->business_name,
            'status' => 'received',
        ]);
    }

    private function createAssistance(Referral $referral, array $overrides = []): AssistanceRecord
    {
        return AssistanceRecord::query()->create(array_merge([
            'referral_id' => $referral->id,
            'msme_id' => $referral->msme_id,
            'service_id' => $referral->service_id,
            'agency_id' => $referral->agency_id,
            'type' => 'technical',
            'description' => 'Technical assistance session.',
            'amount_value' => 500,
            'provided_at' => '2026-12-01',
            'status' => 'provided',
            'documents' => [],
        ], $overrides));
    }
}
