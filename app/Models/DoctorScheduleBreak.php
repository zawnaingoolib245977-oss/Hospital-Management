<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorScheduleBreak extends BaseModel
{
    protected $fillable = [
        'doctor_schedule_id',
        'break_start_time',
        'break_end_time',
        'label',
    ];

    protected $casts = [
        'doctor_schedule_id' => 'integer',
    ];

    public function doctorSchedule(): BelongsTo
    {
        return $this->belongsTo(DoctorSchedule::class, 'doctor_schedule_id');
    }
}
