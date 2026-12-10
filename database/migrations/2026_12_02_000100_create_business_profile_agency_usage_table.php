<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_profile_agency_usage', function (Blueprint $table) {
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->primary(['business_profile_id', 'agency_id']);
            $table->index('agency_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_profile_agency_usage');
    }
};
