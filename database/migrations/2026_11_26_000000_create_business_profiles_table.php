<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('business_type');
            $table->unsignedSmallInteger('established_year');
            $table->decimal('total_assets', 15, 2);
            $table->decimal('annual_gross_sales', 15, 2);
            $table->unsignedInteger('employee_count');
            $table->string('business_activity');
            $table->string('business_activity_other')->nullable();
            $table->string('main_market');
            $table->json('key_challenges')->nullable();
            $table->string('challenge_other')->nullable();
            $table->text('product_service_updates')->nullable();
            $table->json('production_inputs')->nullable();
            $table->string('production_input_other')->nullable();
            $table->json('documents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_profiles');
    }
};
