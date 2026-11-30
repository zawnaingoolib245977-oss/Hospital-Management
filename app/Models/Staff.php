<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Staff extends BaseModel
{
    protected $fillable = [
        'user_id',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
}
