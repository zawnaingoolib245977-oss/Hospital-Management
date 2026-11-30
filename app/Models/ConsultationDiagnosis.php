<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultationDiagnosis extends BaseModel
{
    protected $fillable = [
        'consultation_id',
        'diagnosis_code',
        'diagnosis_name',
        'description',
        'is_primary',
        'created_by',
    ];

    protected $casts = ['is_primary' => 'boolean'];

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
