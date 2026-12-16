<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends BaseModel
{
    protected $fillable = [
        'invoice_id',
        'service_id',
        'consultation_id',
        'dispensing_item_id',
        'item_description',
        'quantity',
        'unit_price',
        'subtotal',
    ];

    protected $casts = ['quantity' => 'decimal:3', 'unit_price' => 'decimal:2', 'subtotal' => 'decimal:2'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }
    public function dispensingItem(): BelongsTo
    {
        return $this->belongsTo(DispensingItem::class);
    }
}
