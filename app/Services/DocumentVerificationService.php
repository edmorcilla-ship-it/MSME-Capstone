<?php

namespace App\Services;

use App\Jobs\ProcessDocumentVerification;
use App\Models\BusinessProfile;
use App\Models\DocumentVerification;
use App\Models\DocumentVerificationHistory;
use App\Models\User;
use App\Notifications\BusinessPortalNotification;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DocumentVerificationService
{
    /**
     * @param  array<string, mixed>  $documents
     * @return array<string, mixed>
     */
    public function storeUploads(Request $request, BusinessProfile $profile, array $documents): array
    {
        foreach (['permit', 'registration', 'owner_id', 'bmbe', 'bir'] as $category) {
            if ($request->hasFile("documents.{$category}")) {
                $actor = $request->user();
                $verification = $this->store(
                    $profile,
                    $category,
                    $request->file("documents.{$category}"),
                    $actor instanceof User ? $actor : null,
                );
                $documents[$category] = $verification->file_path;
            }
        }

        $documents['other_certifications'] = $documents['other_certifications'] ?? [];
        foreach ($request->file('other_certifications') ?? [] as $file) {
            $actor = $request->user();
            $verification = $this->store(
                $profile,
                'other_certification',
                $file,
                $actor instanceof User ? $actor : null,
            );
            $documents['other_certifications'][] = $verification->file_path;
        }

        return $documents;
    }

    public function store(
        BusinessProfile $profile,
        string $category,
        UploadedFile $file,
        ?User $actor = null,
    ): DocumentVerification {
        $path = $file->store("business-documents/{$profile->user_id}", 'local');
        if ($path === false) {
            throw new RuntimeException('Unable to store a business document.');
        }

        try {
            return DB::transaction(function () use ($profile, $category, $file, $path, $actor): DocumentVerification {
                if ($category !== 'other_certification') {
                    $previousVerifications = $profile->documentVerifications()
                        ->where('document_category', $category)
                        ->where('is_current', true)
                        ->lockForUpdate()
                        ->get();

                    foreach ($previousVerifications as $previous) {
                        $previous->update([
                            'is_current' => false,
                            'replaced_at' => now(),
                        ]);
                        $this->recordHistory(
                            $previous,
                            'replaced',
                            $previous->status,
                            $previous->status,
                            null,
                            $actor,
                        );
                    }
                }

                $verification = $profile->documentVerifications()->create([
                    'document_category' => $category,
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'status' => DocumentVerification::STATUS_UPLOADED,
                ]);
                $this->recordHistory(
                    $verification,
                    'uploaded',
                    null,
                    DocumentVerification::STATUS_UPLOADED,
                    null,
                    $actor,
                );

                ProcessDocumentVerification::dispatch($verification->id)->afterCommit();

                return $verification;
            });
        } catch (Throwable $exception) {
            if (Storage::disk('local')->exists($path) && ! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('Unable to remove a business document after its record could not be saved.', previous: $exception);
            }

            throw $exception;
        }
    }

    public function process(int $verificationId): void
    {
        $verification = DocumentVerification::query()
            ->with('businessProfile.user')
            ->findOrFail($verificationId);

        if (! $verification->is_current) {
            return;
        }

        $fromStatus = $verification->status;
        $verification->update(['status' => DocumentVerification::STATUS_PROCESSING]);
        $this->recordHistory(
            $verification,
            'processing_started',
            $fromStatus,
            DocumentVerification::STATUS_PROCESSING,
        );

        $endpoint = (string) config('services.document_verification.url');
        $token = (string) config('services.document_verification.token');
        if (blank($endpoint) || blank($token)) {
            $this->markNeedsReview($verification, 'Document processing is not configured. An administrator will review this upload manually.');

            return;
        }

        $stream = Storage::disk('local')->readStream($verification->file_path);
        if (! \is_resource($stream)) {
            $this->markNeedsReview($verification, 'The uploaded file could not be read for automated processing.');

            return;
        }

        try {
            $profile = $verification->businessProfile;
            $owner = $profile->user;
            $response = Http::acceptJson()
                ->withToken($token)
                ->connectTimeout((int) config('services.document_verification.connect_timeout', 5))
                ->timeout((int) config('services.document_verification.timeout', 75))
                ->attach('file', $stream, $verification->original_name, [
                    'Content-Type' => $verification->mime_type,
                ])
                ->post(rtrim($endpoint, '/').'/v1/verify', [
                    'expected_category' => $verification->document_category,
                    'expected_business_name' => $owner->business_name,
                    'expected_owner_name' => $owner->name,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Document verification service connection failed.', [
                'document_verification_id' => $verification->id,
                'exception' => $exception->getMessage(),
            ]);
            $this->markNeedsReview($verification, 'Automated processing could not connect. An administrator will review this document manually.');

            return;
        } finally {
            fclose($stream);
        }

        if (! $response->successful()) {
            Log::warning('Document verification service returned an unsuccessful response.', [
                'document_verification_id' => $verification->id,
                'http_status' => $response->status(),
            ]);
            $this->markNeedsReview($verification, 'Automated processing was unavailable. An administrator will review this document manually.');

            return;
        }

        $result = $response->json();
        if (! \is_array($result)
            || ! \is_array($result['extracted_data'] ?? null)
            || ! \is_array($result['analysis'] ?? null)
            || ! \is_string($result['extracted_text'] ?? null)) {
            Log::warning('Document verification service returned an invalid response.', [
                'document_verification_id' => $verification->id,
            ]);
            $this->markNeedsReview($verification, 'Automated processing returned an unreadable result. An administrator will review this document manually.');

            return;
        }

        $analysis = $result['analysis'];
        $status = ($analysis['expiry_status'] ?? null) === 'expired'
            ? DocumentVerification::STATUS_EXPIRED
            : DocumentVerification::STATUS_NEEDS_REVIEW;

        $verification->update([
            'status' => $status,
            'extracted_text' => mb_substr($result['extracted_text'], 0, 100000),
            'extracted_data' => $result['extracted_data'],
            'assessment' => $analysis,
            'feedback' => 'Automated results are advisory only. An administrator must review this document; OCR does not establish authenticity.',
            'processed_at' => now(),
        ]);
        $this->recordHistory(
            $verification,
            'automated_assessment_completed',
            DocumentVerification::STATUS_PROCESSING,
            $status,
            null,
        );
    }

    public function review(
        DocumentVerification $verification,
        string $action,
        ?string $reason,
        User $reviewer,
    ): void {
        $status = match ($action) {
            'approve' => DocumentVerification::STATUS_VERIFIED,
            'reject' => DocumentVerification::STATUS_REJECTED,
            'request_resubmission' => DocumentVerification::STATUS_NEEDS_REVIEW,
            default => throw new RuntimeException('Unsupported document review action.'),
        };
        $previousStatus = $verification->status;
        $resubmissionRequestedAt = $action === 'request_resubmission' ? now() : null;

        $verification->update([
            'status' => $status,
            'feedback' => $reason,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'resubmission_requested_at' => $resubmissionRequestedAt,
        ]);
        $this->recordHistory(
            $verification,
            $action,
            $previousStatus,
            $status,
            $reason,
            $reviewer,
        );

        $title = match ($action) {
            'approve' => 'Business document verified',
            'reject' => 'Business document rejected',
            default => 'Business document resubmission requested',
        };
        $message = $verification->label().': '.($reason ?: match ($action) {
            'approve' => 'Your document was reviewed and verified by an administrator.',
            'reject' => 'Your document was reviewed and rejected by an administrator.',
            default => 'Please upload a replacement document for administrator review.',
        });

        $verification->businessProfile->user->notify(new BusinessPortalNotification(
            $title,
            $message,
            'admin',
            'MSME Portal Administrator',
        ));
    }

    private function markNeedsReview(DocumentVerification $verification, string $reason): void
    {
        $previousStatus = $verification->status;
        $verification->update([
            'status' => DocumentVerification::STATUS_NEEDS_REVIEW,
            'assessment' => ['processing_error' => $reason],
            'feedback' => $reason,
            'processed_at' => now(),
        ]);
        $this->recordHistory(
            $verification,
            'automated_processing_failed',
            $previousStatus,
            DocumentVerification::STATUS_NEEDS_REVIEW,
            $reason,
        );
    }

    private function recordHistory(
        DocumentVerification $verification,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $reason = null,
        ?User $actor = null,
    ): void {
        DocumentVerificationHistory::query()->create([
            'document_verification_id' => $verification->id,
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
        ]);
    }
}
