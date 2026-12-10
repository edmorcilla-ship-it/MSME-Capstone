<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentVerification extends Model
{
    public const STATUS_UPLOADED = 'uploaded';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_NEEDS_REVIEW = 'needs_review';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'business_profile_id',
        'document_category',
        'original_name',
        'file_path',
        'mime_type',
        'status',
        'is_current',
        'extracted_text',
        'extracted_data',
        'assessment',
        'feedback',
        'reviewed_by',
        'processed_at',
        'reviewed_at',
        'resubmission_requested_at',
        'replaced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'extracted_data' => 'array',
            'assessment' => 'array',
            'processed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'resubmission_requested_at' => 'datetime',
            'replaced_at' => 'datetime',
        ];
    }

    public function businessProfile(): BelongsTo
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function history(): HasMany
    {
        return $this->hasMany(DocumentVerificationHistory::class)->latest();
    }

    public function label(): string
    {
        return match ($this->document_category) {
            'permit' => 'Mayor’s Permit / Barangay Business Clearance',
            'registration' => 'DTI / SEC / CDA Registration',
            'owner_id' => 'Valid ID of Business Owner',
            'bmbe' => 'BMBE Certificate',
            'bir' => 'BIR Certificate of Registration',
            'other_certification' => 'Other Certification / Accreditation',
            default => 'Business document',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_UPLOADED => 'Uploaded',
            self::STATUS_PROCESSING => 'Processing',
            self::STATUS_NEEDS_REVIEW => 'Needs Review',
            self::STATUS_VERIFIED => 'Verified',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_EXPIRED => 'Expired',
            default => 'Needs Review',
        };
    }
}
