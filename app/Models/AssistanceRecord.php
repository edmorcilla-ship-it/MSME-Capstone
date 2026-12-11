<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $agency_id
 * @property int $referral_id
 * @property int $msme_id
 * @property int $service_id
 * @property string $type
 * @property string $status
 * @property string $description
 * @property string|null $amount_value
 * @property Carbon $provided_at
 * @property array<int, string>|null $documents
 */
class AssistanceRecord extends Model
{
    public const TYPES = ['financial', 'training', 'technical', 'marketing', 'other'];

    protected $fillable = [
        'referral_id',
        'msme_id',
        'service_id',
        'agency_id',
        'type',
        'description',
        'amount_value',
        'provided_at',
        'status',
        'notes',
        'documents',
    ];

    protected function casts(): array
    {
        return [
            'amount_value' => 'decimal:2',
            'provided_at' => 'date',
            'documents' => 'array',
        ];
    }

    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    public function msme(): BelongsTo
    {
        return $this->belongsTo(MSME::class, 'msme_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }
}
