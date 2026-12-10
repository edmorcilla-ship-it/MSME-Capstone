<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessProfile extends Model
{
    protected $fillable = [
        'user_id',
        'business_type',
        'established_year',
        'total_assets',
        'annual_gross_sales',
        'employee_count',
        'business_activity',
        'business_activity_other',
        'main_market',
        'key_challenges',
        'challenge_other',
        'product_service_updates',
        'production_inputs',
        'production_input_other',
        'documents',
        'privacy_notice_accepted_at',
        'privacy_notice_version',
    ];

    protected function casts(): array
    {
        return [
            'established_year' => 'integer',
            'key_challenges' => 'array',
            'production_inputs' => 'array',
            'documents' => 'array',
            'privacy_notice_accepted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function usedAgencies(): BelongsToMany
    {
        return $this->belongsToMany(Agency::class, 'business_profile_agency_usage')
            ->withTimestamps();
    }

    public function documentVerifications(): HasMany
    {
        return $this->hasMany(DocumentVerification::class);
    }

    public function enterpriseSize(): string
    {
        $assets = (float) $this->total_assets;

        if ($assets <= 3_000_000) {
            return 'Micro Enterprise';
        }

        if ($assets <= 15_000_000) {
            return 'Small Enterprise';
        }

        if ($assets <= 100_000_000) {
            return 'Medium Enterprise';
        }

        return 'Large Enterprise';
    }
}
