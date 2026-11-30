<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends BaseModel
{
    protected $fillable = [
        'medicine_code',
        'medicine_name',
        'generic_name',
        'brand_name',
        'category',
        'dosage_form',
        'strength',
        'unit_of_measure',
        'reorder_level',
        'description',
        'is_active',
    ];

    protected $casts = [
        'reorder_level' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }
    public function prescriptionItems(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }
}
