<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Agency extends Model
{
    protected $fillable = [
        'name',
        'category',
        'description',
        'website_url',
        'logo_url',
        'is_active',
        'display_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    public function businessProfiles(): BelongsToMany
    {
        return $this->belongsToMany(BusinessProfile::class, 'business_profile_agency_usage')
            ->withTimestamps();
    }
}
