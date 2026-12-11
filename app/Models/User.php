<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $role
 * @property bool $account_approved
 * @property int|null $agency_id
 * @property Carbon|null $agency_approved_at
 * @property Carbon|null $agency_rejected_at
 * @property Carbon|null $account_rejected_at
 * @property string|null $given_name
 * @property string|null $last_name
 * @property string|null $suffix
 * @property string|null $profile_picture_path
 * @property string|null $profile_background_path
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'given_name',
        'last_name',
        'suffix',
        'business_name',
        'mobile_number',
        'province',
        'municipality',
        'barangay',
        'latitude',
        'longitude',
        'profile_picture_path',
        'profile_background_path',
        'email',
        'password',
        'role',
        'account_approved',
        'account_rejected_at',
        'agency_id',
        'agency_approved_at',
        'agency_rejected_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'account_approved' => 'boolean',
            'account_rejected_at' => 'datetime',
            'agency_id' => 'integer',
            'agency_approved_at' => 'datetime',
            'agency_rejected_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAgency(): bool
    {
        return $this->role === 'agency';
    }

    public function isApprovedAgency(): bool
    {
        return $this->isAgency()
            && $this->agency_approved_at !== null
            && $this->agency_rejected_at === null
            && ($this->agency?->is_active ?? false);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function businessProfile(): HasOne
    {
        return $this->hasOne(BusinessProfile::class);
    }

    public function msme(): HasOne
    {
        return $this->hasOne(MSME::class, 'user_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'agency_id', 'agency_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'agency_id', 'agency_id');
    }
}
