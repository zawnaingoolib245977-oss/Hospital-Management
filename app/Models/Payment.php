<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends BaseModel
{
    protected $fillable = [
        'payment_code',
        'invoice_id',
        'successful_invoice_id',
        'pending_invoice_id',
        'paid_at',
        'amount',
        'payment_method_option_id',
        'transaction_reference',
        'received_by',
        'status_option_id',
        'verified_by',
        'verified_at',
        'verification_notes',
        'notes',
        'receipt_branding_snapshot',
    ];

    protected $casts = ['paid_at' => 'datetime', 'verified_at' => 'datetime', 'amount' => 'decimal:2', 'receipt_branding_snapshot' => 'array'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
    public function successfulInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'successful_invoice_id');
    }
    public function pendingInvoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'pending_invoice_id');
    }
    public function paymentMethodOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'payment_method_option_id');
    }
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
    public function statusOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_option_id');
    }
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
