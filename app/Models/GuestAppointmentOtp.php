<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestAppointmentOtp extends BaseModel
{
    public const DELIVERY_CHANNEL_PHONE = 'phone';
    public const DELIVERY_CHANNEL_EMAIL = 'email';

    protected $table = 'guest_appointment_otps';

    protected $fillable = [
        'pending_booking_id',
        'delivery_channel',
        'delivery_target_encrypted',
        'delivery_target_hmac',
        'otp_hash',
        'expires_at',
        'resend_available_at',
        'sent_at',
        'attempt_count',
        'verified_at',
        'invalidated_at',
    ];

    protected $hidden = [
        'delivery_target_encrypted',
        'delivery_target_hmac',
        'otp_hash',
    ];

    protected $casts = [
        'pending_booking_id' => 'integer',
        'attempt_count' => 'integer',
        'expires_at' => 'datetime',
        'resend_available_at' => 'datetime',
        'sent_at' => 'datetime',
        'verified_at' => 'datetime',
        'invalidated_at' => 'datetime',
    ];

    public function pendingBooking(): BelongsTo
    {
        return $this->belongsTo(
            GuestAppointmentPendingBooking::class,
            'pending_booking_id'
        );
    }
}
