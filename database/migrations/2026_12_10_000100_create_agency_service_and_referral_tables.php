<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description');
            $table->string('category', 100);
            $table->json('required_documents')->nullable();
            $table->text('application_process')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['agency_id', 'status']);
        });

        Schema::create('eligibility_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->json('criteria');
            $table->timestamps();
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('msme_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('referred_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referring_party')->nullable();
            $table->string('status', 32)->default('received');
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index(['agency_id', 'status', 'created_at']);
            $table->index(['agency_id', 'service_id', 'created_at']);
        });

        Schema::create('referral_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('remark')->nullable();
            $table->timestamps();

            $table->index(['agency_id', 'referral_id', 'created_at']);
        });

        Schema::create('assistance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('msme_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->text('description');
            $table->decimal('amount_value', 15, 2)->nullable();
            $table->date('provided_at');
            $table->string('status', 32)->default('provided');
            $table->text('notes')->nullable();
            $table->json('documents')->nullable();
            $table->timestamps();

            $table->index(['agency_id', 'provided_at']);
            $table->index(['agency_id', 'type', 'provided_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id');
            $table->string('action', 100);
            $table->json('changes')->nullable();
            $table->timestamps();

            $table->index(['agency_id', 'entity_type', 'entity_id']);
            $table->index(['agency_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('assistance_records');
        Schema::dropIfExists('referral_status_logs');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('eligibility_requirements');
        Schema::dropIfExists('services');
    }
};
