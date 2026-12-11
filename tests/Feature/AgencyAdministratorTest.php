<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\AssistanceRecord;
use App\Models\AuditLog;
use App\Models\MSME;
use App\Models\Referral;
use App\Models\ReferralStatusLog;
use App\Models\Service;
use App\Models\User;
use App\Notifications\AgencyReferralNotification;
use Database\Seeders\AgencyIsolationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AgencyAdministratorTest extends TestCase
{
    use RefreshDatabase;

    private Agency $firstAgency;

    private Agency $secondAgency;

    private User $firstAgencyAccount;

    private User $secondAgencyAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->firstAgency = $this->createAgency('Agency One');
        $this->secondAgency = $this->createAgency('Agency Two');
        $this->firstAgencyAccount = User::factory()->create([
            'role' => 'agency',
            'agency_id' => $this->firstAgency->id,
            'agency_approved_at' => now(),
        ]);
        $this->secondAgencyAccount = User::factory()->create([
            'role' => 'agency',
            'agency_id' => $this->secondAgency->id,
            'agency_approved_at' => now(),
        ]);
    }

    public function test_registered_agency_account_uses_the_scoped_management_portal(): void
    {
        $this->post(route('login.store'), [
            'email' => $this->firstAgencyAccount->email,
            'password' => 'password',
        ])->assertRedirect(route('agency-admin.dashboard'));

        $this->get(route('agency-admin.dashboard'))
            ->assertOk()
            ->assertSee($this->firstAgency->name);

        $this->get(route('agency.dashboard'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.agencies.index'))->assertForbidden();
        $this->get(route('admin.agency-accounts.index'))->assertForbidden();
        $this->get(route('admin.referrals.create'))->assertForbidden();
    }

    public function test_global_admin_can_assign_a_referral_to_a_registered_agency_account(): void
    {
        $globalAdmin = User::factory()->create(['role' => 'admin']);
        $service = $this->createService($this->firstAgency, 'Referral assignment service');
        $msme = $this->createMsme('Assigned MSME');
        $this->actingAs($globalAdmin)
            ->post(route('admin.referrals.store'), [
                'msme_id' => $msme->id,
                'service_id' => $service->id,
                'referring_party' => 'Global administrator',
            ])
            ->assertRedirect(route('admin.agency-accounts.index'))
            ->assertSessionHas('status');
        $this->assertDatabaseHas('referrals', [
            'agency_id' => $this->firstAgency->id,
            'msme_id' => $msme->id,
            'service_id' => $service->id,
        ]);
        $this->assertSame('agency', $this->firstAgencyAccount->fresh()->role);
        $this->assertSame($this->firstAgency->id, $this->firstAgencyAccount->agency_id);
        $this->assertSame(1, $this->firstAgencyAccount->notifications()->count());

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $this->firstAgencyAccount->email,
            'password' => 'password',
        ])->assertRedirect(route('agency-admin.dashboard'));
    }

    public function test_services_and_eligibility_are_scoped_audited_and_deactivated(): void
    {
        $this->actingAs($this->firstAgencyAccount)
            ->post(route('agency-admin.services.store'), $this->serviceData())
            ->assertRedirect()
            ->assertSessionHas('status');

        $created = Service::query()->where('agency_id', $this->firstAgency->id)->firstOrFail();
        $this->assertNotNull($created);
        $this->assertDatabaseHas('eligibility_requirements', [
            'service_id' => $created->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'agency_id' => $this->firstAgency->id,
            'entity_type' => Service::class,
            'action' => 'service.created',
        ]);
        $this->post(route('agency-admin.services.store'), $this->serviceData([
            'eligibility_requirements' => [
                ['min_years' => '5', 'max_years' => '2'],
            ],
        ]))->assertSessionHasErrors('eligibility_requirements.0.max_years');

        $otherService = $this->createService($this->secondAgency, 'Private Other Agency Program');
        $this->get(route('agency-admin.services.edit', $otherService))->assertForbidden();
        $this->put(route('agency-admin.services.update', $otherService), $this->serviceData())->assertForbidden();
        $this->patch(route('agency-admin.services.deactivate', $otherService))->assertForbidden();

        $this->put(route('agency-admin.services.update', $created), $this->serviceData([
            'name' => 'Updated Program',
            'eligibility_requirements' => [
                ['business_size' => 'Small', 'sector' => 'Agriculture', 'location' => 'Tarlac', 'min_years' => '2'],
            ],
        ]))->assertRedirect();
        $updatedAudit = AuditLog::query()->where('entity_type', Service::class)
            ->where('entity_id', $created->id)->where('action', 'service.updated')->firstOrFail();
        $this->assertArrayHasKey('eligibility_requirements', $updatedAudit->changes['before']);
        $this->assertSame('Small', $updatedAudit->changes['after']['eligibility_requirements'][0]['business_size']);

        $this->patch(route('agency-admin.services.deactivate', $created))
            ->assertRedirect(route('agency-admin.services.index'));
        $this->assertSame(Service::STATUS_INACTIVE, $created->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => Service::class,
            'entity_id' => $created->id,
            'action' => 'service.deactivated',
        ]);
    }

    public function test_referrals_are_scoped_status_changes_require_remarks_and_are_logged(): void
    {
        Notification::fake();
        $firstService = $this->createService($this->firstAgency, 'Agency One Service');
        $secondService = $this->createService($this->secondAgency, 'Agency Two Service');
        $firstMsme = $this->createMsme('First Agency Business');
        $secondMsme = $this->createMsme('Second Agency Business');
        $firstReferral = $this->createReferral($this->firstAgency, $firstService, $firstMsme);
        $secondReferral = $this->createReferral($this->secondAgency, $secondService, $secondMsme);

        Notification::assertSentTo($this->firstAgencyAccount, AgencyReferralNotification::class);
        Notification::assertSentTo($this->secondAgencyAccount, AgencyReferralNotification::class);

        $this->actingAs($this->firstAgencyAccount)
            ->get(route('agency-admin.referrals.index'))
            ->assertOk()
            ->assertSee('First Agency Business')
            ->assertDontSee('Second Agency Business');
        $this->get(route('agency-admin.referrals.show', $secondReferral))->assertForbidden();
        $this->patch(route('agency-admin.referrals.status', $secondReferral), [
            'status' => 'completed',
        ])->assertForbidden();
        $this->get(route('agency-admin.referrals.index', ['service_id' => $secondService->id]))->assertForbidden();

        $this->patch(route('agency-admin.referrals.status', $firstReferral), [
            'status' => 'rejected',
        ])->assertSessionHasErrors('remark');
        $this->patch(route('agency-admin.referrals.status', $firstReferral), [
            'status' => 'rejected',
            'remark' => 'The application does not meet the eligibility requirements.',
        ])->assertRedirect();

        $this->assertSame('rejected', $firstReferral->fresh()->status);
        $this->assertSame(2, ReferralStatusLog::query()->where('referral_id', $firstReferral->id)->count());
        $this->assertDatabaseHas('referral_status_logs', [
            'referral_id' => $firstReferral->id,
            'from_status' => 'received',
            'to_status' => 'rejected',
            'remark' => 'The application does not meet the eligibility requirements.',
            'user_id' => $this->firstAgencyAccount->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => Referral::class,
            'entity_id' => $firstReferral->id,
            'action' => 'referral.status_changed',
        ]);
        Notification::assertSentTo($this->firstAgencyAccount, AgencyReferralNotification::class);
    }

    public function test_assistance_is_scoped_audited_and_available_as_msme_history(): void
    {
        Storage::fake('local');
        $firstService = $this->createService($this->firstAgency, 'First agency service');
        $secondService = $this->createService($this->secondAgency, 'Second agency service');
        $firstMsme = $this->createMsme('First assistance business');
        $secondMsme = $this->createMsme('Second assistance business');
        $firstReferral = $this->createReferral($this->firstAgency, $firstService, $firstMsme);
        $secondReferral = $this->createReferral($this->secondAgency, $secondService, $secondMsme);
        $secondRecord = AssistanceRecord::query()->create([
            'referral_id' => $secondReferral->id,
            'msme_id' => $secondMsme->id,
            'service_id' => $secondService->id,
            'agency_id' => $this->secondAgency->id,
            'type' => 'financial',
            'description' => 'Private assistance record',
            'provided_at' => '2026-12-01',
            'status' => 'provided',
        ]);

        $this->actingAs($this->firstAgencyAccount)
            ->post(route('agency-admin.assistance.store'), [
                'referral_id' => $firstReferral->id,
                'type' => 'training',
                'description' => 'Food safety training',
                'amount_value' => '250.00',
                'provided_at' => '2026-12-01',
                'status' => 'provided',
                'notes' => 'Completed.',
                'documents' => [UploadedFile::fake()->create('certificate.pdf', 100, 'application/pdf')],
            ])
            ->assertRedirect();

        $record = AssistanceRecord::query()->where('referral_id', $firstReferral->id)->firstOrFail();
        $this->assertSame($firstMsme->id, $record->msme_id);
        $this->assertSame($firstService->id, $record->service_id);
        $this->assertCount(1, $record->documents);
        Storage::disk('local')->assertExists($record->documents[0]);

        $this->get(route('agency-admin.assistance.history', $firstMsme))
            ->assertOk()->assertSee('Food safety training')->assertDontSee('Second assistance business');
        $this->get(route('agency-admin.assistance.history', $secondMsme))->assertForbidden();
        $this->get(route('agency-admin.assistance.edit', $secondRecord))->assertForbidden();
        $this->put(route('agency-admin.assistance.update', $secondRecord), [
            'referral_id' => $secondReferral->id,
            'type' => 'financial',
            'description' => 'Attempted cross-agency update',
            'provided_at' => '2026-12-01',
            'status' => 'provided',
        ])->assertForbidden();
        $this->post(route('agency-admin.assistance.store'), [
            'referral_id' => $secondReferral->id,
            'type' => 'financial',
            'description' => 'Out of scope',
            'provided_at' => '2026-12-01',
            'status' => 'provided',
        ])->assertForbidden();

        $this->put(route('agency-admin.assistance.update', $record), [
            'referral_id' => $firstReferral->id,
            'type' => 'training',
            'description' => 'Updated training',
            'amount_value' => '300.00',
            'provided_at' => '2026-12-02',
            'status' => 'completed',
            'notes' => 'Follow-up complete.',
        ])->assertRedirect();
        $this->assertSame('completed', $record->fresh()->status);
        $this->assertCount(1, $record->fresh()->documents);
        $this->assertSame(2, AuditLog::query()->where('entity_type', AssistanceRecord::class)->count());
    }

    public function test_dashboard_and_csv_reports_only_include_assigned_agency_data(): void
    {
        $firstService = $this->createService($this->firstAgency, 'First agency report service');
        $secondService = $this->createService($this->secondAgency, 'Second agency report service');
        $firstMsme = $this->createMsme('Visible report business');
        $secondMsme = $this->createMsme('Private report business');
        $firstReferral = $this->createReferral($this->firstAgency, $firstService, $firstMsme, ['status' => 'completed']);
        $this->createReferral($this->secondAgency, $secondService, $secondMsme);
        AssistanceRecord::query()->create([
            'referral_id' => $firstReferral->id,
            'msme_id' => $firstMsme->id,
            'service_id' => $firstService->id,
            'agency_id' => $this->firstAgency->id,
            'type' => 'financial',
            'description' => 'Small equipment grant',
            'amount_value' => 1000,
            'provided_at' => '2026-12-01',
            'status' => 'provided',
        ]);

        $this->actingAs($this->firstAgencyAccount)
            ->get(route('agency-admin.dashboard'))
            ->assertOk()
            ->assertSee('Visible report business')
            ->assertDontSee('Private report business');
        $this->get(route('agency-admin.reports'))
            ->assertOk()
            ->assertSee('Financial')
            ->assertDontSee('Private report business');
        $csvResponse = $this->get(route('agency-admin.reports.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('Visible report business', $csv);
        $this->assertStringNotContainsString('Private report business', $csv);
        $this->get(route('agency-admin.reports', ['service_id' => $secondService->id]))->assertForbidden();
    }

    public function test_seed_data_includes_two_isolated_agencies_and_services(): void
    {
        $this->seed(AgencyIsolationSeeder::class);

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

    private function createService(Agency $agency, string $name): Service
    {
        return Service::query()->create([
            'agency_id' => $agency->id,
            'name' => $name,
            'description' => 'Service description',
            'category' => 'training',
            'required_documents' => [],
            'application_process' => 'Submit an application.',
            'contact_person' => 'Agency contact',
            'status' => 'active',
        ]);
    }

    private function createMsme(string $businessName): MSME
    {
        $user = User::factory()->create([
            'role' => 'user',
            'business_name' => $businessName,
        ]);

        return MSME::query()->create([
            'user_id' => $user->id,
            'business_type' => 'Sole Proprietorship',
            'established_year' => 2020,
            'total_assets' => 100000,
            'annual_gross_sales' => 250000,
            'employee_count' => 3,
            'business_activity' => 'Sales',
            'main_market' => 'Local',
            'key_challenges' => [],
            'production_inputs' => [],
            'documents' => ['other_certifications' => []],
        ]);
    }

    private function createReferral(Agency $agency, Service $service, MSME $msme, array $overrides = []): Referral
    {
        return Referral::query()->create(array_merge([
            'agency_id' => $agency->id,
            'service_id' => $service->id,
            'msme_id' => $msme->id,
            'referred_by_user_id' => null,
            'referring_party' => 'MSME support desk',
            'status' => 'received',
        ], $overrides));
    }

    private function serviceData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'MSME Training',
            'description' => 'Support for small businesses.',
            'category' => 'training',
            'required_documents' => "Business registration\nValid ID",
            'application_process' => 'Contact the agency.',
            'contact_person' => 'Program Officer',
            'eligibility_requirements' => [
                ['business_size' => 'Micro', 'sector' => 'Food', 'location' => 'Tarlac', 'min_years' => '1'],
            ],
        ], $overrides);
    }
}
