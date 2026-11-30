<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'checked_in_at',
        'created_by',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'checked_in_at' => 'datetime',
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
}
