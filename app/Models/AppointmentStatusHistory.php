<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentStatusHistory extends BaseModel
{
    protected $table = 'appointment_status_histories';

    protected $fillable = [
        'appointment_id',
        'from_status_option_id',
        'to_status_option_id',
        'changed_by_user_id',
        'changed_at',
        'action',
        'reason',
    ];

    protected $casts = [
        'appointment_id' => 'integer',
        'from_status_option_id' => 'integer',
        'to_status_option_id' => 'integer',
        'changed_by_user_id' => 'integer',
        'changed_at' => 'datetime',
        'action' => 'string',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function fromStatusOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'from_status_option_id');
    }

    public function toStatusOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'to_status_option_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
