<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Consultation extends BaseModel
{
    protected $fillable = [
        'consultation_code',
        'patient_visit_id',
        'doctor_profile_id',
        'consulted_at',
        'chief_complaint',
        'symptoms',
        'medical_history',
        'physical_examination',
        'temperature',
        'pulse_rate',
        'respiratory_rate',
        'systolic_bp',
        'diastolic_bp',
        'weight',
        'height',
        'oxygen_saturation',
        'assessment',
        'treatment_plan',
        'doctor_notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'consulted_at' => 'datetime',
        'temperature' => 'decimal:1',
        'pulse_rate' => 'integer',
        'respiratory_rate' => 'integer',
        'systolic_bp' => 'integer',
        'diastolic_bp' => 'integer',
        'weight' => 'decimal:2',
        'height' => 'decimal:2',
        'oxygen_saturation' => 'decimal:2',
    ];

    public function patientVisit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class);
    }
    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class);
    }
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
    public function diagnoses(): HasMany
    {
        return $this->hasMany(ConsultationDiagnosis::class);
    }
    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }
}
