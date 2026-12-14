<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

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

    public function doctors(): HasManyThrough
    {
        return $this->hasManyThrough(
            DoctorProfile::class,
            Staff::class,
            'department_id',
            'staff_id',
            'id',
            'id',
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('statusOption', fn (Builder $status) => $status->where('key', 'active'));
    }

    public function isActive(): bool
    {
        return $this->statusOption?->key === 'active';
    }
}
