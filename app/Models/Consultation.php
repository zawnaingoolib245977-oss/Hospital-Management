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
        'consultation_fee',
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
        'bmi',
        'oxygen_saturation',
        'vitals_recorded_by',
        'vitals_recorded_at',
        'assessment',
        'treatment_plan',
        'doctor_notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'consulted_at' => 'datetime',
        'consultation_fee' => 'decimal:2',
        'temperature' => 'decimal:1',
        'pulse_rate' => 'integer',
        'respiratory_rate' => 'integer',
        'systolic_bp' => 'integer',
        'diastolic_bp' => 'integer',
        'weight' => 'decimal:2',
        'height' => 'decimal:2',
        'bmi' => 'decimal:2',
        'oxygen_saturation' => 'decimal:2',
        'vitals_recorded_at' => 'datetime',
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
    public function vitalsRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vitals_recorded_by');
    }
    public function getCalculatedBmiAttribute(): ?float
    {
        if ($this->bmi !== null) {
            return (float) $this->bmi;
        }

        $weight = (float) $this->weight;
        $heightCm = (float) $this->height;

        return $weight > 0 && $heightCm > 0
            ? round($weight / (($heightCm / 100) ** 2), 2)
            : null;
    }
    public function diagnoses(): HasMany
    {
        return $this->hasMany(ConsultationDiagnosis::class);
    }
    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }
    public function invoiceItem(): HasOne
    {
        return $this->hasOne(InvoiceItem::class);
    }
}
