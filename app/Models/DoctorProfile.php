<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DoctorProfile extends BaseModel
{
    protected $fillable = [
        'staff_id',
        'license_number',
        'specialization',
        'qualification',
        'consultation_fee',
    ];

    protected $casts = ['consultation_fee' => 'decimal:2'];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }
    public function scheduleOverrides(): HasMany
    {
        return $this->hasMany(DoctorScheduleOverride::class);
    }
    public function unavailabilities(): HasMany
    {
        return $this->hasMany(DoctorUnavailability::class);
    }
    public function patientVisits(): HasMany
    {
        return $this->hasMany(PatientVisit::class);
    }
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }
    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }
}
