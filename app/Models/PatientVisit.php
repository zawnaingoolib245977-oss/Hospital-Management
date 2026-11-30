<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PatientVisit extends BaseModel
{
    protected $fillable = [
        'visit_code',
        'patient_id',
        'appointment_id',
        'doctor_profile_id',
        'visit_date',
        'queue_number',
        'status_option_id',
        'checked_in_at',
        'created_by',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'queue_number' => 'integer',
        'checked_in_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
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
    public function consultation(): HasOne
    {
        return $this->hasOne(Consultation::class);
    }
}
