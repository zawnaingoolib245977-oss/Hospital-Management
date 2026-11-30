<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrescriptionItem extends BaseModel
{
    protected $fillable = [
        'prescription_id',
        'medicine_id',
        'dosage',
        'frequency',
        'duration_days',
        'quantity',
        'instructions',
    ];

    protected $casts = ['duration_days' => 'integer', 'quantity' => 'decimal:3'];

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
    public function dispensingItems(): HasMany
    {
        return $this->hasMany(DispensingItem::class);
    }
}
