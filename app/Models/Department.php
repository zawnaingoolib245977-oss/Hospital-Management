<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends BaseModel
{
    protected $fillable = [
        'department_code',
        'name',
        'description',
        'phone',
        'location',
        'status_option_id',
    ];

    public function statusOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_option_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }
}
