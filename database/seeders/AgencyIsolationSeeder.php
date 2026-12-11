<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\EligibilityRequirement;
use App\Models\Service;
use Illuminate\Database\Seeder;

class AgencyIsolationSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'name' => 'Agency Isolation Demo A',
                'category' => 'training',
                'service' => 'Demo Business Training',
                'criteria' => ['business_size' => 'Micro', 'sector' => 'Food', 'location' => 'Tarlac', 'min_years' => 1],
            ],
            [
                'name' => 'Agency Isolation Demo B',
                'category' => 'financing',
                'service' => 'Demo MSME Financing',
                'criteria' => ['business_size' => 'Small', 'sector' => 'Retail', 'location' => 'Tarlac', 'min_years' => 2],
            ],
            [
                'name' => 'Agency Isolation Demo A',
                'category' => 'technical_assistance',
                'service' => 'Demo Food Equipment Assistance',
                'criteria' => ['business_size' => 'Micro', 'sector' => 'Food', 'location' => 'Tarlac', 'min_years' => 1],
            ],
        ] as $definition) {
            $agency = Agency::query()->firstOrCreate(
                ['name' => $definition['name']],
                ['category' => $definition['category'], 'is_active' => true]
            );
            $service = Service::query()->firstOrCreate(
                ['agency_id' => $agency->id, 'name' => $definition['service']],
                [
                    'description' => 'Seeded service for agency-isolation testing.',
                    'category' => $definition['category'],
                    'required_documents' => ['Business registration'],
                    'application_process' => 'Contact the agency.',
                    'contact_person' => 'Demo contact',
                    'status' => Service::STATUS_ACTIVE,
                ]
            );

            if (! $service->eligibilityRequirements()->exists()) {
                EligibilityRequirement::query()->create([
                    'service_id' => $service->id,
                    'criteria' => $definition['criteria'],
                ]);
            }
        }
    }
}
