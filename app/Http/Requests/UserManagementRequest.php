<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserManagementRequest extends FormRequest
{
    /**
     * System-level roles must never be assigned
     * by Hospital Admin.
     */
    private const SYSTEM_ROLES = [
        'super-admin',
        'user-administrator',
        'role-administrator',
        'permission-administrator',
    ];

    private const HOSPITAL_ROLES = [
        'Hospital Admin',
        'Doctor',
        'Nurse',
        'Receptionist',
        'Accountant',
        'Pharmacist',
    ];

    protected function prepareForValidation(): void
    {
        if ($this->boolean('roles_present') && ! $this->exists('roles')) {
            $this->merge(['roles' => []]);
        }
    }

    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        if (AdminDashboardAccess::isSuperAdmin($user)) {
            return true;
        }

        if ($this->isMethod('post')) {
            return $user->can('users.create') || $user->can('manage users');
        }

        if ($this->isMethod('put') || $this->isMethod('patch')) {
            return $user->can('users.update') || $user->can('manage users');
        }

        return false;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        if ($this->isMethod('post')) {
            return [
                'full_name' => ['required', 'string', 'max:255'],

                'email' => [
                    'required',
                    'string',
                    'lowercase',
                    'email',
                    'max:255',
                    Rule::unique('users', 'email'),
                ],

                'role_id' => [
                    'required',
                    'integer',
                    Rule::exists('roles', 'id')->where(function ($query) {
                        $query->where('guard_name', 'web')
                            ->whereIn('name', self::HOSPITAL_ROLES);
                    }),
                ],
            ];
        }

        return [
            'first_name' => ['required', 'string', 'max:255'],

            'middle_name' => ['nullable', 'string', 'max:255'],

            'last_name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],

            'password' => ['nullable', 'string', 'min:8', 'confirmed'],

            'roles_present' => ['sometimes', 'boolean'],

            'roles' => ['sometimes', 'array'],

            'roles.*' => [
                'integer',
                'distinct',
                Rule::exists('roles', 'id')->where(function ($query) {
                    $query->where('guard_name', 'web')
                        ->whereIn('name', self::HOSPITAL_ROLES);
                }),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();

            if (! $user) {
                return;
            }

            $roleIds = $this->isMethod('post')
                ? collect([$this->input('role_id')])
                    ->filter()
                    ->map(fn ($id) => (int) $id)
                    ->values()
                : collect($this->input('roles', []))
                    ->filter()
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values();

            if ($roleIds->isEmpty()) {
                return;
            }

            $selectedRoles = Role::query()
                ->where('guard_name', 'web')
                ->whereIn('id', $roleIds)
                ->with('permissions:id')
                ->get();

            if ($selectedRoles->count() !== $roleIds->count()) {
                $validator->errors()->add(
                    'roles',
                    'One or more selected roles are invalid.'
                );

                return;
            }

            // Hospital Admin cannot assign system-level roles.
            if (! AdminDashboardAccess::isSuperAdmin($user)) {
                $hasSystemRole = $selectedRoles->contains(
                    fn (Role $role) => in_array(
                        $role->name,
                        self::SYSTEM_ROLES,
                        true
                    )
                );

                if ($hasSystemRole) {
                    $validator->errors()->add(
                        'roles',
                        'You cannot assign system-level roles.'
                    );

                    return;
                }
            }

            // A user cannot grant permissions they do not possess.
            $allowedPermissionIds = $user->getAllPermissions()->modelKeys();

            $hasUnmanageablePermissions = $selectedRoles->contains(
                fn (Role $role) => array_diff(
                    $role->permissions->modelKeys(),
                    $allowedPermissionIds
                ) !== []
            );

            if ($hasUnmanageablePermissions) {
                $validator->errors()->add(
                    'roles',
                    'You cannot assign a role that grants permissions you do not have.'
                );
            }
        });
    }
}
