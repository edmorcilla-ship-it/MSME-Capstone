<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\DocumentVerification;
use App\Models\User;
use App\Services\DocumentVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ocr_results_are_advisory_and_never_automatically_verify_a_document(): void
    {
        Storage::fake('local');
        Queue::fake();
        config([
            'services.document_verification.url' => 'http://127.0.0.1:8001',
            'services.document_verification.token' => 'test-token',
        ]);
        Http::fake([
            'http://127.0.0.1:8001/v1/verify' => Http::response([
                'extracted_text' => 'Business Name: Sample Enterprise',
                'extracted_data' => [
                    'business_name' => 'Sample Enterprise',
                    'owner_name' => 'Sample Owner',
                    'registration_number' => '12345',
                    'certificate_number' => null,
                    'issue_date' => '2025-01-01',
                    'expiration_date' => '2028-01-01',
                ],
                'analysis' => [
                    'detected_category' => 'registration',
                    'category_match' => true,
                    'image_quality' => 'good',
                    'blur_score' => 135.2,
                    'document_boundary_detected' => true,
                    'possible_alteration_indicators' => [],
                    'expiry_status' => 'valid',
                    'discrepancies' => [],
                    'ocr_confidence' => 0.91,
                    'manual_review_required' => true,
                    'automated_authenticity_check' => 'not_performed',
                ],
            ]),
        ]);

        $profile = $this->createProfile();
        $service = app(DocumentVerificationService::class);
        $verification = $service->store(
            $profile,
            'registration',
            UploadedFile::fake()->create('registration.pdf', 100, 'application/pdf'),
            $profile->user,
        );

        $service->process($verification->id);

        $this->assertSame(DocumentVerification::STATUS_NEEDS_REVIEW, $verification->fresh()->status);
        $this->assertSame('Sample Enterprise', $verification->fresh()->extracted_data['business_name']);
        $this->assertSame('Automated results are advisory only. An administrator must review this document; OCR does not establish authenticity.', $verification->fresh()->feedback);
        $this->assertDatabaseHas('document_verification_histories', [
            'document_verification_id' => $verification->id,
            'action' => 'automated_assessment_completed',
            'to_status' => DocumentVerification::STATUS_NEEDS_REVIEW,
        ]);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'http://127.0.0.1:8001/v1/verify'
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_processing_failures_are_kept_for_manual_review(): void
    {
        Storage::fake('local');
        Queue::fake();
        config([
            'services.document_verification.url' => 'http://127.0.0.1:8001',
            'services.document_verification.token' => 'test-token',
        ]);
        Http::fake(['*' => Http::response(['detail' => 'Unavailable'], 503)]);

        $profile = $this->createProfile();
        $verification = app(DocumentVerificationService::class)->store(
            $profile,
            'owner_id',
            UploadedFile::fake()->create('owner-id.jpg', 100, 'image/jpeg'),
            $profile->user,
        );

        app(DocumentVerificationService::class)->process($verification->id);

        $this->assertSame(DocumentVerification::STATUS_NEEDS_REVIEW, $verification->fresh()->status);
        $this->assertStringContainsString('administrator will review', $verification->fresh()->feedback);
        Storage::disk('local')->assertExists($verification->file_path);
    }

    public function test_document_files_are_private_and_admin_feedback_is_visible_to_owners(): void
    {
        Storage::fake('local');
        Queue::fake();
        $profile = $this->createProfile();
        $verification = app(DocumentVerificationService::class)->store(
            $profile,
            'registration',
            UploadedFile::fake()->create('registration.pdf', 100, 'application/pdf'),
            $profile->user,
        );
        $otherOwner = User::factory()->create(['role' => 'user']);

        $this->actingAs($profile->user)
            ->get(route('business-profile.documents.file', $verification))
            ->assertOk();
        $this->actingAs($otherOwner)
            ->get(route('business-profile.documents.file', $verification))
            ->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.businesses.document-verifications', $profile))
            ->assertOk()
            ->assertSee($profile->user->business_name)
            ->assertSee($verification->original_name);

        $this->patch(route('admin.document-verifications.review', $verification), [
            'action' => 'request_resubmission',
            'reason' => 'Please upload a clearer registration copy.',
        ])->assertRedirect()
            ->assertSessionHas('status');

        $verification->refresh();
        $this->assertSame(DocumentVerification::STATUS_NEEDS_REVIEW, $verification->status);
        $this->assertNotNull($verification->resubmission_requested_at);
        $this->assertSame('Please upload a clearer registration copy.', $verification->feedback);
        $this->assertSame(1, $profile->user->notifications()->count());

        $this->actingAs($profile->user)
            ->get(route('business-profile.edit'))
            ->assertOk()
            ->assertSee('Business documents and verification')
            ->assertSee('Please upload a clearer registration copy.');
    }

    private function createProfile(): BusinessProfile
    {
        $user = User::factory()->create([
            'role' => 'user',
            'business_name' => 'Sample Enterprise',
        ]);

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
