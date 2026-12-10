<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agencies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 24);
            $table->text('description')->nullable();
            $table->string('website_url', 2048)->nullable();
            $table->string('logo_url', 2048)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->index(['category', 'is_active', 'display_order']);
        });

        $agencies = [
            ['name' => 'DTI', 'category' => 'training', 'website_url' => 'https://www.dti.gov.ph/', 'logo_url' => 'https://www.dti.gov.ph/wp-content/uploads/2025/05/DTI_PH-01-e1746179924589.png', 'display_order' => 10],
            ['name' => 'TESDA', 'category' => 'training', 'website_url' => 'https://www.tesda.gov.ph/', 'logo_url' => 'https://www.tesda.gov.ph/Content/images/logos/TesdaLogo.png', 'display_order' => 20],
            ['name' => 'DOST', 'category' => 'training', 'website_url' => 'https://www.dost.gov.ph/', 'logo_url' => 'https://www.dost.gov.ph/images/masthead.png', 'display_order' => 30],
            ['name' => 'DOLE', 'category' => 'training', 'website_url' => 'https://www.dole.gov.ph/', 'logo_url' => 'https://www.tesda.gov.ph/Content/images/logos/dole-logo.png', 'display_order' => 40],
            ['name' => 'Academe', 'category' => 'training', 'display_order' => 50],
            ['name' => 'DOST SETUP', 'category' => 'financing', 'website_url' => 'https://www.dost.gov.ph/', 'logo_url' => 'https://www.dost.gov.ph/images/home/dost_links/setup_logo-small.jpg', 'display_order' => 10],
            ['name' => 'SBCorp', 'category' => 'financing', 'website_url' => 'https://sbcorp.gov.ph/programs-and-services/msme-financing-programs/', 'logo_url' => 'https://sbcorp.gov.ph/wp-content/uploads/2021/07/sbcorp-header-logo.png', 'display_order' => 20],
            ['name' => 'DBP', 'category' => 'financing', 'website_url' => 'https://www.dbp.ph/', 'logo_url' => 'https://www.dbp.ph/wp-content/uploads/2018/11/DBP-Logo-512.png', 'display_order' => 30],
            ['name' => 'LANDBANK', 'category' => 'financing', 'website_url' => 'https://www.landbank.com/', 'logo_url' => 'https://www.landbank.com/assets/landbank-logo.png', 'display_order' => 40],
            ['name' => 'FI Network', 'category' => 'financing', 'display_order' => 50],
            ['name' => 'Trade fairs', 'category' => 'market_access', 'display_order' => 10],
            ['name' => 'Export coaching', 'category' => 'market_access', 'display_order' => 20],
            ['name' => 'E-commerce onboarding', 'category' => 'market_access', 'display_order' => 30],
        ];
        $now = now();
        $records = array_map(static fn (array $agency): array => array_merge([
            'description' => null,
            'website_url' => null,
            'logo_url' => null,
            'is_active' => true,
            'display_order' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ], $agency), $agencies);

        DB::table('agencies')->insert($records);
    }

    public function down(): void
    {
        Schema::dropIfExists('agencies');
    }
};
