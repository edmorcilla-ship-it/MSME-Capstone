<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->string('document_category', 64);
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 127);
            $table->string('status', 32)->default('uploaded');
            $table->boolean('is_current')->default(true);
            $table->longText('extracted_text')->nullable();
            $table->json('extracted_data')->nullable();
            $table->json('assessment')->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('resubmission_requested_at')->nullable();
            $table->timestamp('replaced_at')->nullable();
            $table->timestamps();

            $table->index(['business_profile_id', 'is_current']);
            $table->index(['status', 'is_current']);
        });

        Schema::create('document_verification_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_verification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 64);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['document_verification_id', 'created_at']);
        });

        $profiles = DB::table('business_profiles')->get(['id', 'user_id', 'documents', 'created_at', 'updated_at']);
        foreach ($profiles as $profile) {
            $documents = json_decode((string) $profile->documents, true);
            if (! is_array($documents)) {
                continue;
            }

            foreach (['permit', 'registration', 'owner_id', 'bmbe', 'bir'] as $category) {
                $this->importLegacyDocument($profile, $category, $documents[$category] ?? null);
            }
            foreach ($documents['other_certifications'] ?? [] as $path) {
                $this->importLegacyDocument($profile, 'other_certification', $path);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_verification_histories');
        Schema::dropIfExists('document_verifications');
    }

    private function importLegacyDocument(object $profile, string $category, mixed $path): void
    {
        $expectedPrefix = 'business-documents/'.$profile->user_id.'/';
        if (! is_string($path) || ! str_starts_with($path, $expectedPrefix)) {
            return;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mimeType = match ($extension) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => 'application/octet-stream',
        };
        $timestamp = $profile->created_at ?? now();
        $verificationId = DB::table('document_verifications')->insertGetId([
            'business_profile_id' => $profile->id,
            'document_category' => $category,
            'original_name' => basename($path),
            'file_path' => $path,
            'mime_type' => $mimeType,
            'status' => 'needs_review',
            'is_current' => true,
            'feedback' => 'This document was uploaded before automated processing was enabled. Administrator review is required.',
            'created_at' => $timestamp,
            'updated_at' => $profile->updated_at ?? $timestamp,
        ]);

        DB::table('document_verification_histories')->insert([
            'document_verification_id' => $verificationId,
            'action' => 'legacy_upload_imported',
            'from_status' => null,
            'to_status' => 'needs_review',
            'reason' => 'Imported from the existing business profile document upload.',
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    }
};
