<?php

namespace App\Models;

class HospitalHoliday extends BaseModel
{
    protected $fillable = [
        'holiday_date',
        'name',
        'is_active',
    ];

    protected $casts = [
        'holiday_date' => 'date',
        'is_active' => 'boolean',
    ];
}
