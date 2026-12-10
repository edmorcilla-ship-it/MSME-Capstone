<?php

namespace App\Jobs;

use App\Models\DocumentVerification;
use App\Services\DocumentVerificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessDocumentVerification implements ShouldQueue
{
    use Queueable;

    public int $timeout = 90;

    public int $tries = 1;

    public function __construct(public int $verificationId) {}

    public function handle(DocumentVerificationService $service): void
    {
        $service->process($this->verificationId);
    }

    public function failed(?Throwable $exception): void
    {
        $verification = DocumentVerification::query()->find($this->verificationId);
        if ($verification === null) {
            return;
        }

        Log::error('Document verification job failed.', [
            'document_verification_id' => $verification->id,
            'exception' => $exception?->getMessage(),
        ]);

        $fromStatus = $verification->status;
        $verification->update([
            'status' => DocumentVerification::STATUS_NEEDS_REVIEW,
            'feedback' => 'Automated processing failed. An administrator will review this document manually.',
            'assessment' => ['processing_error' => 'The processing job failed.'],
            'processed_at' => now(),
        ]);
        $verification->history()->create([
            'action' => 'automated_processing_failed',
            'from_status' => $fromStatus,
            'to_status' => DocumentVerification::STATUS_NEEDS_REVIEW,
            'reason' => $verification->feedback,
        ]);
    }
}
