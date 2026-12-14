<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorScheduleHistory extends BaseModel
{
    protected $fillable = [
        'record_type',
        'record_id',
        'action',
        'before_values',
        'after_values',
        'changed_by_user_id',
        'changed_at',
    ];

    protected $casts = [
        'before_values' => 'array',
        'after_values' => 'array',
        'changed_by_user_id' => 'integer',
        'changed_at' => 'datetime',
    ];

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
