<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_needs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('msme_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->string('category', 64);
            $table->text('description');
            $table->string('priority', 16)->default('normal');
            $table->string('preferred_timeline', 100)->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->index(['msme_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_needs');
    }
};
