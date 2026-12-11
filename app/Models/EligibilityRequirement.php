<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EligibilityRequirement extends Model
{
    protected $fillable = [
        'service_id',
        'criteria',
    ];

    protected function casts(): array
    {
        return ['criteria' => 'array'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
