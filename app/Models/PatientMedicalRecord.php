<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientMedicalRecord extends BaseModel
{
    protected $fillable = [
        'patient_id',
        'record_number',
        'blood_group_option_id',
        'allergies',
        'chronic_conditions',
        'past_medical_history',
        'family_medical_history',
        'notes',
        'created_by',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
    public function bloodGroupOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'blood_group_option_id');
    }
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
