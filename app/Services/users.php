<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Notifications\StaffWelcomeVerifyEmail;

class users extends common
{
    private const HOSPITAL_ROLE_NAMES = [
        'Hospital Admin',
        'Doctor',
        'Receptionist',
        'Accountant',
        'Pharmacist',
    ];

    protected UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        parent::__construct($userRepository);
        $this->userRepository = $userRepository;
    }

    // Role-specific logic, not CRUD
    public function assignRoleToUser($userId, $roleId)
    {
        $user = User::find($userId);
        $role = Role::find($roleId);

        if ($user && $role && strcasecmp($role->name, 'Nurse') === 0) {
            throw ValidationException::withMessages([
                'roles' => 'The Nurse role is no longer supported.',
            ]);
        }

        if ($user && $role && strcasecmp($role->name, 'Patient') !== 0) {
            if ($user->isPatientAccount() && in_array($role->name, self::HOSPITAL_ROLE_NAMES, true)) {
                throw ValidationException::withMessages([
                    'roles' => 'Patient accounts cannot be assigned hospital staff roles.',
                ]);
            }

            $user->assignRole($role);
        }

        return $user;
    }

    public function getByEmail($email)
    {
        return $this->userRepository->getByEmail($email);
    }

    public function paginateForAdministration(array $filters): LengthAwarePaginator
    {
        $query = $this->userRepository->query()
            ->select(['id', 'first_name', 'middle_name', 'last_name', 'email', 'email_verified_at', 'is_active', 'must_change_password', 'created_at'])
            ->with([
                'roles' => fn ($roles) => $roles
                    ->select(['roles.id', 'roles.name', 'roles.guard_name'])
                    ->with(['permissions' => fn ($permissions) => $permissions->select('permissions.id')]),
                'permissions' => fn ($permissions) => $permissions->select('permissions.id'),
            ])
            ->withCount('roles');

        if (! empty($filters['search'])) {
            $term = trim($filters['search']);
            $query->where(function (Builder $query) use ($term): void {
                $query->where('first_name', 'like', "%{$term}%")
                    ->orWhere('middle_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhereHas('roles', fn (Builder $roles) => $roles->where('name', 'like', "%{$term}%"));
            });
        }

        if (! empty($filters['role'])) {
            $query->whereHas('roles', fn (Builder $query) => $query->where('roles.id', $filters['role']));
        }

        if (array_key_exists('status', $filters) && in_array((string) $filters['status'], ['0', '1'], true)) {
            $query->where('is_active', (bool) (int) $filters['status']);
        }

        if (! empty($filters['email_status'])) {
            if ($filters['email_status'] === 'verified') {
                $query->whereNotNull('email_verified_at');
            } elseif ($filters['email_status'] === 'pending') {
                $query->whereNull('email_verified_at');
            }
        }

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        if ($sort === 'name') {
            $query->orderBy('last_name', $direction)->orderBy('first_name', $direction);
        } elseif (in_array($sort, ['email', 'is_active', 'created_at', 'roles_count'], true)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->latest();
        }

        return $query->paginate(15)->withQueryString();
    }

    public function loadForAdministration(User $user): User
    {
        return $user->load([
            'roles.permissions',
            'permissions',
            'staff.role',
            'staff.employmentStatusOption',
        ]);
    }

    public function recoverableStaffAccounts(): Collection
    {
        return Staff::query()
            ->whereNotNull('user_id')
            ->with(['user.roles', 'role', 'doctorProfile:id,staff_id'])
            ->orderBy('full_name')
            ->get()
            ->filter(fn (Staff $staff): bool => $this->hasValidLinkedStaffAccount($staff))
            ->values();
    }

    public function recoverStaffAccount(int $staffId, string $email): array
    {
        return DB::transaction(function () use ($staffId, $email): array {
            $staff = Staff::query()
                ->whereKey($staffId)
                ->whereNotNull('user_id')
                ->lockForUpdate()
                ->first();

            if (! $staff) {
                throw ValidationException::withMessages([
                    'staff_id' => 'Select a valid Staff record with a linked account.',
                ]);
            }

            $user = User::query()->whereKey($staff->user_id)->lockForUpdate()->first();
            $staff->setRelation('user', $user);
            $staff->loadMissing(['role', 'doctorProfile:id,staff_id']);

            if (! $user || ! $this->hasValidLinkedStaffAccount($staff)) {
                throw ValidationException::withMessages([
                    'staff_id' => 'The selected Staff and User account relationship is invalid.',
                ]);
            }

            if (User::query()->where('email', $email)->whereKeyNot($user->getKey())->exists()) {
                throw ValidationException::withMessages([
                    'email' => 'The email address has already been taken.',
                ]);
            }

            $temporaryPassword = Str::password(20);
            $user->forceFill([
                'email' => $email,
                'email_verified_at' => null,
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
            ])->save();

            DB::afterCommit(function () use ($user, $temporaryPassword): void {
                $user->notify(new StaffWelcomeVerifyEmail($temporaryPassword));
            });

            return [
                'user' => $user->refresh(),
                'temporary_password' => $temporaryPassword,
            ];
        });
    }

    private function hasValidLinkedStaffAccount(Staff $staff): bool
    {
        $user = $staff->user;
        if (! $user || (int) $user->getKey() !== (int) $staff->user_id) {
            return false;
        }

        $roleName = $staff->role?->name;
        if ($roleName === null && $staff->role_id === null && $staff->doctorProfile) {
            $roleName = 'Doctor';
        }

        return $roleName !== null
            && in_array($roleName, self::HOSPITAL_ROLE_NAMES, true)
            && $user->hasRole($roleName);
    }

    public function createForAdministration(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $temporaryPassword = Str::random(12);

            $user = $this->userRepository->create([
                'name' => $data['full_name'],
                'email' => $data['email'],
                'password' => Hash::make($temporaryPassword),
                'is_active' => true,
                'must_change_password' => false,
            ]);

            $role = Role::query()
                ->whereKey($data['role_id'])
                ->where('guard_name', 'web')
                ->first();

            if (! $role || ! in_array($role->name, self::HOSPITAL_ROLE_NAMES, true)) {
                throw ValidationException::withMessages([
                    'role_id' => 'Only hospital staff roles can be assigned through User Management.',
                ]);
            }

            $user->forceFill([
                'must_change_password' => User::roleRequiresTemporaryPasswordChange($role->name),
            ])->save();

            if ($role->name !== 'Hospital Admin') {
                $staff = Staff::query()
                    ->whereKey((int) ($data['staff_id'] ?? 0))
                    ->whereNull('user_id')
                    ->where(function ($query) use ($role) {
                        $query->where('role_id', $role->getKey())
                            ->orWhere(function ($legacyQuery) use ($role) {
                                if ($role->name === 'Doctor') {
                                    $legacyQuery->whereNull('role_id')
                                        ->whereHas('doctorProfile');
                                } else {
                                    $legacyQuery->whereRaw('1 = 0');
                                }
                            });
                    })
                    ->lockForUpdate()
                    ->first();

                if (! $staff) {
                    throw ValidationException::withMessages([
                        'staff_id' => 'The selected staff record is invalid, already linked, or does not match the selected role.',
                    ]);
                }
            }

            $user->syncRoles([$role->getKey()]);

            if ($role->name !== 'Hospital Admin') {
                $staff->update([
                    'user_id' => $user->getKey(),
                    'role_id' => $role->getKey(),
                ]);
            }

            DB::afterCommit(function () use ($user, $temporaryPassword): void {
                $user->notify(new StaffWelcomeVerifyEmail($temporaryPassword));
            });

            return [
                'user' => $user->load('roles'),
                'temporary_password' => $temporaryPassword,
            ];
        });
    }

    public function updateForAdministration(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            if ($user->isHospitalStaffAccount()) {
                $user->update(['name' => $data['full_name']]);

                return $user->refresh()->load('roles');
            }

            $roles = collect($data['roles'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();
            unset($data['roles'], $data['roles_present'], $data['password'], $data['password_confirmation']);

            $submittedRoles = Role::query()
                ->where('guard_name', 'web')
                ->whereIn('id', $roles)
                ->get();

            if ($user->isPatientAccount()) {
                $assignsHospitalRole = $submittedRoles->contains(
                    fn ($role) => in_array($role->name, self::HOSPITAL_ROLE_NAMES, true)
                );

                if ($assignsHospitalRole) {
                    throw ValidationException::withMessages([
                        'roles' => 'Patient accounts cannot be assigned hospital staff roles.',
                    ]);
                }

                $patientRoleIds = $user->roles()
                    ->whereRaw('LOWER(roles.name) = ?', ['patient'])
                    ->pluck('roles.id')
                    ->map(fn ($id) => (int) $id);

                $user->update($data);
                $user->syncRoles($patientRoleIds->unique()->all());

                return $user->refresh()->load('roles');
            }

            $allowedRoleIds = $submittedRoles
                ->filter(fn ($role) => in_array($role->name, self::HOSPITAL_ROLE_NAMES, true))
                ->pluck('id')
                ->map(fn ($id) => (int) $id);

            $user->update($data);
            $user->syncRoles($allowedRoleIds->unique()->all());

            return $user->refresh()->load('roles');
        });
    }

    public function deleteForAdministration(User $user): void
    {
        $user->delete();
    }
}
