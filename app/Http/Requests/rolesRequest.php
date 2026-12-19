<?php

namespace App\Http\Requests;

use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class rolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        // Create role
        if ($this->isMethod('POST')) {
            return $user->can('roles.create')
                || $user->can('manage roles');
        }

        // Update role
        if (in_array($this->method(), ['PUT', 'PATCH'])) {
            return $user->can('roles.update')
                || $user->can('manage roles');
        }

        return false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($this->route('role')),
            ],

            'permissions' => [
                'sometimes',
                'array',
            ],

            'permissions.*' => [
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')
                    ->where('guard_name', 'web'),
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

            if (strcasecmp(trim((string) $this->input('name')), 'Nurse') === 0) {
                $validator->errors()->add('name', 'The Nurse role is no longer supported.');

                return;
            }

            $requestedPermissionIds = collect(
                $this->input('permissions', [])
            )
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            // Super Admin can assign any web permission.
            if (AdminDashboardAccess::isSuperAdmin($user)) {
                return;
            }

            // Hospital Admin and other hospital users can only
            // assign permissions already granted to themselves.
            $allowedPermissionIds = $user
                ->getAllPermissions()
                ->modelKeys();

            if (
                array_diff(
                    $requestedPermissionIds,
                    $allowedPermissionIds
                ) !== []
            ) {
                $validator->errors()->add(
                    'permissions',
                    'You cannot grant permissions you do not have.'
                );
            }
        });
    }
}
