<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->timestamp('privacy_notice_accepted_at')->nullable();
            $table->string('privacy_notice_version', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropColumn(['privacy_notice_accepted_at', 'privacy_notice_version']);
        });
    }
};
