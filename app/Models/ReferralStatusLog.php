<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralStatusLog extends Model
{
    protected $fillable = [
        'referral_id',
        'agency_id',
        'user_id',
        'from_status',
        'to_status',
        'remark',
    ];

    protected function casts(): array
    {
        return [
            'referral_id' => 'integer',
            'agency_id' => 'integer',
            'user_id' => 'integer',
        ];
    }

    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
