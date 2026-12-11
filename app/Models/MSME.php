<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 */
class MSME extends BusinessProfile
{
    protected $table = 'business_profiles';

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'msme_id');
    }

    public function assistanceRecords(): HasMany
    {
        return $this->hasMany(AssistanceRecord::class, 'msme_id');
    }
}
