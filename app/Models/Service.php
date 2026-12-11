<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $agency_id
 * @property string $name
 * @property string $category
 * @property string $status
 */
class Service extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'agency_id',
        'name',
        'description',
        'category',
        'required_documents',
        'application_process',
        'contact_person',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'agency_id' => 'integer',
            'required_documents' => 'array',
        ];
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function eligibilityRequirements(): HasMany
    {
        return $this->hasMany(EligibilityRequirement::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }
}
