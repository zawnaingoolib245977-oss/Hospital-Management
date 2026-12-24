<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Patient extends BaseModel
{
    protected $fillable = [
        'user_id',
        'patient_code',
        'full_name',
        'date_of_birth',
        'gender_option_id',
        'phone',
        'email',
        'residential_address_id',
        'permanent_address_id',
        'current_address_id',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relationship',
    ];

    protected $casts = ['date_of_birth' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function genderOption(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'gender_option_id');
    }
    public function residentialAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'residential_address_id');
    }
    public function permanentAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'permanent_address_id');
    }
    public function currentAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'current_address_id');
    }
    public function medicalRecord(): HasOne
    {
        return $this->hasOne(PatientMedicalRecord::class);
    }
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
    public function visits(): HasMany
    {
        return $this->hasMany(PatientVisit::class);
    }
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
