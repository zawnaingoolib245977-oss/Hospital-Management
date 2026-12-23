<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorScheduleRequest extends BaseModel
{
    protected $fillable = ['doctor_profile_id', 'request_type', 'action', 'target_id', 'payload', 'status', 'reviewed_by_user_id', 'reviewed_at', 'rejection_reason'];

    protected $casts = ['payload' => 'array', 'reviewed_at' => 'datetime'];

    public function doctorProfile(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
