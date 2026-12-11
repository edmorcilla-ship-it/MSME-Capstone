<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\BusinessNeed;
use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class BusinessOwnerDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AgencyIsolationSeeder::class);

        foreach ([
            [
                'email' => 'msme-owner-a@example.com',
                'name' => 'Sample Food Business Owner',
                'given_name' => 'Sample',
                'last_name' => 'Owner',
                'business_name' => 'Sample Food Products',
                'mobile_number' => '09123456781',
                'municipality' => 'City of Tarlac',
                'barangay' => 'San Rafael',
                'business_type' => 'Sole Proprietorship',
                'established_year' => 2020,
                'total_assets' => 500000,
                'annual_gross_sales' => 900000,
                'employee_count' => 4,
                'business_activity' => 'Food',
                'main_market' => 'Local',
                'agency' => 'Agency Isolation Demo A',
                'need_category' => 'training',
                'need_description' => 'Training in food safety and product packaging.',
            ],
            [
                'email' => 'msme-owner-b@example.com',
                'name' => 'Sample Retail Business Owner',
                'given_name' => 'Sample',
                'last_name' => 'Retailer',
                'business_name' => 'Sample Retail Goods',
                'mobile_number' => '09123456782',
                'municipality' => 'Concepcion',
                'barangay' => 'San Nicolas',
                'business_type' => 'Partnership',
                'established_year' => 2019,
                'total_assets' => 5000000,
                'annual_gross_sales' => 8000000,
                'employee_count' => 8,
                'business_activity' => 'Retail',
                'main_market' => 'Regional',
                'agency' => 'Agency Isolation Demo B',
                'need_category' => 'marketing',
                'need_description' => 'Help promoting products to a wider market.',
            ],
        ] as $definition) {
            $user = User::query()->firstOrCreate(
                ['email' => $definition['email']],
                [
                    'name' => $definition['name'],
                    'given_name' => $definition['given_name'],
                    'last_name' => $definition['last_name'],
                    'business_name' => $definition['business_name'],
                    'mobile_number' => $definition['mobile_number'],
                    'province' => 'Tarlac',
                    'municipality' => $definition['municipality'],
                    'barangay' => $definition['barangay'],
                    'latitude' => 15.48,
                    'longitude' => 120.59,
                    'password' => 'password',
                    'role' => 'user',
                    'account_approved' => true,
                ]
            );

            $profile = BusinessProfile::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'business_type' => $definition['business_type'],
                    'established_year' => $definition['established_year'],
                    'total_assets' => $definition['total_assets'],
                    'annual_gross_sales' => $definition['annual_gross_sales'],
                    'employee_count' => $definition['employee_count'],
                    'business_activity' => $definition['business_activity'],
                    'main_market' => $definition['main_market'],
                    'key_challenges' => [],
                    'production_inputs' => [],
                    'documents' => ['other_certifications' => []],
                ]
            );

            BusinessNeed::query()->firstOrCreate(
                [
                    'msme_id' => $profile->id,
                    'category' => $definition['need_category'],
                    'description' => $definition['need_description'],
                ],
                ['priority' => 'normal', 'preferred_timeline' => 'Within 6 months', 'status' => 'open']
            );

            $agency = Agency::query()->where('name', $definition['agency'])->firstOrFail();
            $profile->usedAgencies()->syncWithoutDetaching([$agency->id]);
        }
    }
}
