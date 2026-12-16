<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Staff extends BaseModel
{
    protected $fillable = [
        'user_id',
        'role_id',
        'full_name',
        'employee_code',
        'department_id',
        'phone',
        'date_of_birth',
        'gender_option_id',
        'residential_address_id',
        'hire_date',
        'employment_status_option_id',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'hire_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::updating(function (Staff $staff): void {
            if ($staff->isDirty('employee_code')) {
                $staff->setAttribute('employee_code', $staff->getOriginal('employee_code'));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
    public function genderOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'gender_option_id');
    }
    public function residentialAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'residential_address_id');
    }
    public function employmentStatusOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'employment_status_option_id');
    }
    public function doctorProfile(): HasOne
    {
        return $this->hasOne(DoctorProfile::class);
    }

    public function getNameAttribute(): string
    {
        if ($this->relationLoaded('user') || $this->user_id) {
            if ($this->user?->name) {
                return $this->user->name;
            }
        }

        return trim((string) ($this->full_name ?: $this->employee_code));
    }

    public function getPositionAttribute(): string
    {
        if ($this->role_id && $this->relationLoaded('role')) {
            if ($this->role?->name) {
                return $this->role->name;
            }
        } elseif ($this->role_id) {
            $roleName = Role::query()->whereKey($this->role_id)->value('name');
            if ($roleName) {
                return $roleName;
            }
        }

        $roleName = $this->user?->roles?->first()?->name;

        if ($roleName) {
            return $roleName;
        }

        $hasDoctorProfile = $this->relationLoaded('doctorProfile')
            ? $this->doctorProfile !== null
            : $this->doctorProfile()->exists();

        if ($hasDoctorProfile) {
            return 'Doctor';
        }

        return 'Staff Member';
    }
}
