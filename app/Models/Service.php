<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends BaseModel
{
    protected $fillable = [
        'service_code',
        'service_name',
        'description',
        'standard_price',
        'category_option_id',
        'is_active',
    ];

    protected $casts = ['standard_price' => 'decimal:2', 'is_active' => 'boolean'];

    public function categoryOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'category_option_id');
    }
    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
