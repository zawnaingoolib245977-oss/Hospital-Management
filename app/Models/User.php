<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    private const TEMPORARY_PASSWORD_ROLES = [
        'Hospital Admin', 'Doctor', 'Nurse', 'Receptionist', 'Accountant', 'Pharmacist',
    ];

    private const HOSPITAL_STAFF_ROLES = [
        'Hospital Admin',
        'Doctor',
        'Nurse',
        'Receptionist',
        'Accountant',
        'Pharmacist',
    ];

    protected string $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'name',
        'email',
        'password',
        'is_active',
        'must_change_password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled' => 'boolean',
            'two_factor_recovery_codes' => 'array',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function getNameAttribute()
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));
    }

    public function setNameAttribute(string $name): void
    {
        [$firstName, $lastName] = array_pad(
            preg_split('/\s+/', trim($name), 2) ?: [],
            2,
            ''
        );

        $this->attributes['first_name'] = $firstName;
        $this->attributes['last_name'] = $lastName;
    }

    public function clientProfiles()
    {
        return $this->hasMany(ClientProfile::class);
    }

    public function organizations()
    {
        return $this->belongsToMany(
            Organization::class,
            'client_profiles'
        );
    }

    public function organizationId(): ?int
    {
        return $this->clientProfile?->organization_id;
    }

    public static function roleRequiresTemporaryPasswordChange(string $roleName): bool
    {
        return in_array($roleName, self::TEMPORARY_PASSWORD_ROLES, true);
    }

    public function temporaryPasswordChangeAppliesToAccount(): bool
    {
        return $this->hasAnyRole(self::TEMPORARY_PASSWORD_ROLES);
    }

    public function isHospitalStaffAccount(): bool
    {
        return $this->hasAnyRole(self::HOSPITAL_STAFF_ROLES);
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->isHospitalStaffAccount() || $this->email_verified_at !== null;
    }

    public function requiresTemporaryPasswordChange(): bool
    {
        return (bool) $this->must_change_password && $this->temporaryPasswordChangeAppliesToAccount();
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function clientProfile()
    {
        return $this->hasOne(ClientProfile::class);
    }

    public function patientRecord(): HasOne
    {
        return $this->hasOne(Patient::class, 'user_id');
    }

    public function staff(): HasOne
    {
        return $this->hasOne(Staff::class, 'user_id');
    }

    public function isPatientAccount(): bool
    {
        return $this->hasRole('Patient') || $this->patientRecord()->exists();
    }

    public function profileImage()
    {
        return $this->relationLoaded('media')
            ? $this->getRelation('media')->first()
            : $this->media()->first();
    }

    public function addresses()
    {
        return $this->morphMany(Address::class, 'addressable');
    }
}
