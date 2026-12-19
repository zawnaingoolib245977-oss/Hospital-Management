<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class GuestAppointmentPendingBooking extends BaseModel
{
    public const MATCH_STATUS_NONE = 'none';
    public const MATCH_STATUS_MATCHED = 'matched';
    public const MATCH_STATUS_AMBIGUOUS = 'ambiguous';
    public const MATCH_STATUS_MANUAL_REVIEW = 'manual_review';
    public const MATCH_STATUS_VERIFIED = 'verified';

    public const REVIEW_STATUS_PENDING = 'pending';
    public const REVIEW_STATUS_APPROVED = 'approved';
    public const REVIEW_STATUS_REJECTED = 'rejected';

    protected $table = 'guest_appointment_pending_bookings';

    protected $fillable = [
        'idempotency_key',
        'public_token_hash',
        'doctor_profile_id',
        'appointment_date',
        'start_time',
        'end_time',
        'reason',
        'submitted_full_name',
        'submitted_demographics_encrypted',
        'submitted_phone_encrypted',
        'submitted_email_encrypted',
        'normalized_phone_hmac',
        'normalized_email_hmac',
        'matched_patient_id',
        'created_patient_id',
        'appointment_id',
        'match_status',
        'manual_verification_required',
        'otp_verified_at',
        'expires_at',
        'consumed_at',
        'review_status',
        'review_expires_at',
        'reviewed_at',
        'reviewed_by',
        'rejection_reason',
        'ip_hash',
        'session_binding_hash',
    ];

    protected $hidden = [
        'public_token_hash',
        'submitted_phone_encrypted',
        'submitted_email_encrypted',
        'submitted_demographics_encrypted',
        'normalized_phone_hmac',
        'normalized_email_hmac',
        'ip_hash',
        'session_binding_hash',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'otp_verified_at' => 'datetime',
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime',
        'manual_verification_required' => 'boolean',
        'doctor_profile_id' => 'integer',
        'matched_patient_id' => 'integer',
        'created_patient_id' => 'integer',
        'appointment_id' => 'integer',
        'review_expires_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'reviewed_by' => 'integer',
    ];

    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class, 'doctor_profile_id');
    }

    /** @return array{date_of_birth?: string, gender_option_id?: int} */
    public function submittedDemographics(): array
    {
        if (! is_string($this->submitted_demographics_encrypted) || $this->submitted_demographics_encrypted === '') {
            return [];
        }

        try {
            $demographics = json_decode(Crypt::decryptString($this->submitted_demographics_encrypted), true);
        } catch (DecryptException) {
            return [];
        }

        if (! is_array($demographics)) {
            return [];
        }

        return array_filter([
            'date_of_birth' => is_string($demographics['date_of_birth'] ?? null)
                ? $demographics['date_of_birth']
                : null,
            'gender_option_id' => is_numeric($demographics['gender_option_id'] ?? null)
                ? (int) $demographics['gender_option_id']
                : null,
        ], static fn ($value): bool => $value !== null);
    }

    public function matchedPatient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'matched_patient_id');
    }

    public function createdPatient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'created_patient_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function otp(): HasOne
    {
        return $this->hasOne(GuestAppointmentOtp::class, 'pending_booking_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
