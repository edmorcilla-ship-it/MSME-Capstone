<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $msme_id
 * @property string $category
 */
class BusinessNeed extends Model
{
    public const CATEGORIES = [
        'financing',
        'training',
        'technical_assistance',
        'marketing',
        'equipment',
        'permits_compliance',
        'other',
    ];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public const STATUSES = ['open', 'in_progress', 'fulfilled', 'closed'];

    protected $fillable = [
        'msme_id',
        'category',
        'description',
        'priority',
        'preferred_timeline',
        'status',
    ];

    protected function casts(): array
    {
        return ['msme_id' => 'integer'];
    }

    public function msme(): BelongsTo
    {
        return $this->belongsTo(MSME::class, 'msme_id');
    }
}
