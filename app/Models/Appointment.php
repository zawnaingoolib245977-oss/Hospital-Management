<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends BaseModel
{
    protected $fillable = [
        'appointment_code',
        'patient_id',
        'doctor_profile_id',
        'appointment_date',
        'start_time',
        'end_time',
        'reason',
        'status_option_id',
        'cancellation_reason',
        'rejection_reason',
        'checked_in_at',
        'created_by',
        'booking_channel',
        'confirmed_at',
        'confirmed_by',
        'cancelled_at',
        'cancelled_by',
        'rejected_at',
        'rejected_by',
        'completed_at',
        'completed_by',
        'no_show_at',
        'no_show_by',
        'rescheduled_from_appointment_id',
        'reschedule_reason',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'checked_in_at' => 'datetime',
        'booking_channel' => 'string',
        'confirmed_at' => 'datetime',
        'confirmed_by' => 'integer',
        'cancelled_at' => 'datetime',
        'cancelled_by' => 'integer',
        'rejected_at' => 'datetime',
        'rejected_by' => 'integer',
        'completed_at' => 'datetime',
        'completed_by' => 'integer',
        'no_show_at' => 'datetime',
        'no_show_by' => 'integer',
        'rescheduled_from_appointment_id' => 'integer',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class);
    }
    public function statusOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_option_id');
    }
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function visit(): HasOne
    {
        return $this->hasOne(PatientVisit::class);
    }
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
    public function noShowBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'no_show_by');
    }
    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'rescheduled_from_appointment_id');
    }
    public function rescheduledAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'rescheduled_from_appointment_id');
    }
    public function statusHistories(): HasMany
    {
        return $this->hasMany(AppointmentStatusHistory::class, 'appointment_id');
    }
}
