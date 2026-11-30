<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispensing extends BaseModel
{
    protected $fillable = [
        'dispensing_code',
        'prescription_id',
        'dispensed_at',
        'status_option_id',
        'dispensed_by',
        'notes',
    ];

    protected $casts = ['dispensed_at' => 'datetime'];

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }
    public function statusOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_option_id');
    }
    public function dispenser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispensed_by');
    }
    public function items(): HasMany
    {
        return $this->hasMany(DispensingItem::class);
    }
}
