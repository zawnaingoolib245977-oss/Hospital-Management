<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Repositories\roleRepository;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class roles extends common
{
    protected $roleRepository;

    public function __construct(roleRepository $roleRepository)
    {
        parent::__construct($roleRepository);
        $this->roleRepository = $roleRepository;
    }

    /**
     * Assign a role to a user.
     */
    public function assignRoleToUser($userId, $roleId, ?User $actor = null)
    {
        return DB::transaction(function () use ($userId, $roleId, $actor) {
            $user = User::findOrFail($userId);

            $role = Role::query()
                ->where('guard_name', 'web')
                ->findOrFail($roleId);

            if ($actor) {
                $this->ensureCanManageRole($actor, $role);
            }

            $user->assignRole($role);

            return $user;
        });
    }

    public function getRoleById($id)
    {
        return $this->roleRepository->getRoleById($id);
    }

    public function paginateWithPermissions(array $filters = []): LengthAwarePaginator
    {
        $query = $this->roleRepository->query()
            ->where('guard_name', 'web')
            ->whereRaw('LOWER(roles.name) <> ?', ['nurse'])
            ->select(['id', 'name', 'guard_name'])
            ->with([
                'permissions' => fn ($permissions) => $permissions
                    ->select(['permissions.id', 'permissions.name'])
                    ->orderBy('permissions.name'),
            ])
            ->withCount(['users', 'permissions']);

        if (! empty($filters['search'])) {
            $term = trim($filters['search']);

            $query->where(function ($query) use ($term): void {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhereHas(
                        'permissions',
                        fn ($permissions) => $permissions->where(
                            'name',
                            'like',
                            "%{$term}%"
                        )
                    );
            });
        }

        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';

        if (in_array($sort, ['name', 'users_count', 'permissions_count'], true)) {
            $query->orderBy($sort, $direction);
        } else {
            $query->orderBy('name');
        }

        return $query->paginate(15)->withQueryString();
    }

    public function createWithPermissions(array $data, ?User $actor = null): Role
    {
        return DB::transaction(function () use ($data, $actor) {
            $this->ensureSupportedRoleName((string) ($data['name'] ?? ''));

            $permissions = $this->resolveWebPermissions(
                $data['permissions'] ?? [],
                $actor
            );

            $role = $this->roleRepository->create([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($permissions);

            return $role->load('permissions');
        });
    }

    public function updateWithPermissions(
        Role $role,
        array $data,
        ?User $actor = null
    ): Role {
        return DB::transaction(function () use ($role, $data, $actor) {
            $this->ensureWebGuard($role);
            $this->ensureSupportedRoleName((string) ($data['name'] ?? ''));

            if ($actor) {
                $this->ensureCanManageRole($actor, $role);
            }

            $permissions = $this->resolveWebPermissions(
                $data['permissions'] ?? [],
                $actor
            );

            $role->update([
                'name' => $data['name'],
            ]);

            $role->syncPermissions($permissions);

            return $role->refresh()->load('permissions');
        });
    }

    /**
     * @param array<int, int|string|Permission> $permissionIds
     * @return array<int, Permission>
     */
    private function resolveWebPermissions(
        array $permissionIds,
        ?User $actor = null
    ): array {
        $ids = collect($permissionIds)->map(function ($permission): int {
            if ($permission instanceof Permission) {
                if ($permission->guard_name !== 'web') {
                    throw ValidationException::withMessages([
                        'permissions' => 'Only web-guard permissions can be assigned.',
                    ]);
                }

                return (int) $permission->getKey();
            }

            if (
                is_int($permission)
                || (is_string($permission) && ctype_digit($permission))
            ) {
                return (int) $permission;
            }

            throw ValidationException::withMessages([
                'permissions' => 'Select valid permissions.',
            ]);
        });

        if ($ids->unique()->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'permissions' => 'Permissions must be unique.',
            ]);
        }

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereKey($ids)
            ->get()
            ->keyBy(fn (Permission $permission): int => (int) $permission->getKey());

        if ($permissions->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'permissions' => 'One or more selected permissions are unavailable.',
            ]);
        }

        // Hospital users cannot grant permissions they do not possess.
        if ($actor && ! AdminDashboardAccess::isSuperAdmin($actor)) {
            $allowedIds = $actor->getAllPermissions()->modelKeys();

            if (array_diff($ids->all(), $allowedIds) !== []) {
                throw ValidationException::withMessages([
                    'permissions' => 'You cannot grant permissions you do not have.',
                ]);
            }
        }

        return $ids
            ->map(fn (int $id): Permission => $permissions->get($id))
            ->all();
    }

    private function ensureCanManageRole(User $actor, Role $role): void
    {
        $this->ensureWebGuard($role);

        if (strtolower($role->name) === 'patient') {
            throw ValidationException::withMessages([
                'role' => 'The Patient role is assigned automatically after patient registration.',
            ]);
        }

        if (strtolower($role->name) === 'nurse') {
            throw ValidationException::withMessages([
                'role' => 'The Nurse role is no longer supported.',
            ]);
        }

        if (AdminDashboardAccess::isSuperAdmin($actor)) {
            return;
        }

        if (strtolower($role->name) === 'super-admin') {
            throw ValidationException::withMessages([
                'role' => 'The super-admin role can only be managed by a Super Admin.',
            ]);
        }
    }

    private function ensureSupportedRoleName(string $name): void
    {
        if (strtolower(trim($name)) === 'nurse') {
            throw ValidationException::withMessages([
                'name' => 'The Nurse role is no longer supported.',
            ]);
        }
    }

    private function ensureWebGuard(Role $role): void
    {
        if ($role->guard_name !== 'web') {
            throw ValidationException::withMessages([
                'role' => 'Only web-guard roles can be managed here.',
            ]);
        }
    }

    public function deleteRole(Role $role, ?User $actor = null): void
    {
        DB::transaction(function () use ($role, $actor) {
            $this->ensureWebGuard($role);

            if ($actor) {
                $this->ensureCanManageRole($actor, $role);
            }

            if ($role->users()->exists()) {
                throw ValidationException::withMessages([
                    'role' => 'This role is assigned to users and cannot be deleted.',
                ]);
            }

            $role->delete();
        });
    }
}
