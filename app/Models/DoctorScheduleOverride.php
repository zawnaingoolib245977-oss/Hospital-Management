<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorScheduleOverride extends BaseModel
{
    protected $fillable = [
        'doctor_profile_id', 'date', 'start_time', 'end_time', 'slot_duration_minutes',
    ];

    protected $casts = [
        'doctor_profile_id' => 'integer',
        'date' => 'date',
        'slot_duration_minutes' => 'integer',
    ];

    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class);
    }
}
