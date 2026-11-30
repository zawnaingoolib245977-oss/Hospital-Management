<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends BaseModel
{
    protected $fillable = [
        'payment_code',
        'invoice_id',
        'paid_at',
        'amount',
        'payment_method_option_id',
        'transaction_reference',
        'received_by',
        'notes',
    ];

    protected $casts = ['paid_at' => 'datetime', 'amount' => 'decimal:2'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
    public function paymentMethodOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'payment_method_option_id');
    }
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
