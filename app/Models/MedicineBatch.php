<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineBatch extends BaseModel
{
    protected $fillable = [
        'medicine_id',
        'batch_number',
        'manufacturing_date',
        'expiry_date',
        'purchase_price',
        'selling_price',
        'quantity_received',
        'quantity_remaining',
    ];

    protected $casts = [
        'manufacturing_date' => 'date',
        'expiry_date' => 'date',
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'quantity_received' => 'decimal:3',
        'quantity_remaining' => 'decimal:3',
    ];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
    public function dispensingItems(): HasMany
    {
        return $this->hasMany(DispensingItem::class);
    }
}
