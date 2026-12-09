<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorUnavailability extends BaseModel
{
    protected $fillable = [
        'doctor_profile_id',
        'start_datetime',
        'end_datetime',
        'reason',
        'is_active',
    ];

    protected $casts = [
        'doctor_profile_id' => 'integer',
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class, 'doctor_profile_id');
    }
}
