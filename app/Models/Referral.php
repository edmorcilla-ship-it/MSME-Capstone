<?php

namespace App\Models;

use App\Notifications\AgencyReferralNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $agency_id
 * @property int $msme_id
 * @property int $service_id
 * @property string $status
 * @property string|null $remark
 * @property int|null $referred_by_user_id
 */
class Referral extends Model
{
    public const STATUSES = [
        'received',
        'under_review',
        'approved',
        'assistance_ongoing',
        'completed',
        'rejected',
        'referred_back',
    ];

    protected $fillable = [
        'msme_id',
        'service_id',
        'agency_id',
        'referred_by_user_id',
        'referring_party',
        'status',
        'remark',
    ];

    protected static function booted(): void
    {
        static::created(function (Referral $referral): void {
            ReferralStatusLog::query()->create([
                'referral_id' => $referral->id,
                'agency_id' => $referral->agency_id,
                'user_id' => $referral->referred_by_user_id,
                'from_status' => null,
                'to_status' => $referral->status,
                'remark' => $referral->remark,
            ]);

            User::query()
                ->where('role', 'agency')
                ->where('agency_id', $referral->agency_id)
                ->whereNotNull('agency_approved_at')
                ->whereNull('agency_rejected_at')
                ->whereHas('agency', fn ($query) => $query->where('is_active', true))
                ->get()
                ->each(fn (User $user) => $user->notify(new AgencyReferralNotification(
                    'New referral received',
                    'A new MSME referral has been assigned to your agency.',
                    $referral->id,
                )));
        });
    }

    protected function casts(): array
    {
        return [
            'msme_id' => 'integer',
            'service_id' => 'integer',
            'agency_id' => 'integer',
            'referred_by_user_id' => 'integer',
        ];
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

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ReferralStatusLog::class)->latest();
    }

    public function assistanceRecords(): HasMany
    {
        return $this->hasMany(AssistanceRecord::class);
    }
}
