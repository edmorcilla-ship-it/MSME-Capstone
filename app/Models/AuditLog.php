<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'agency_id',
        'user_id',
        'entity_type',
        'entity_id',
        'action',
        'changes',
    ];

    protected function casts(): array
    {
        return [
            'agency_id' => 'integer',
            'user_id' => 'integer',
            'entity_id' => 'integer',
            'changes' => 'array',
        ];
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
