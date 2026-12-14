<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffManagementRequest extends FormRequest
{
    private const STAFF_ROLE_NAMES = [
        'Nurse',
        'Receptionist',
        'Accountant',
        'Pharmacist',
    ];

    private const UPDATABLE_STAFF_ROLE_NAMES = [
        'Doctor',
        'Nurse',
        'Receptionist',
        'Accountant',
        'Pharmacist',
    ];

    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        return $user->can('staff.create')
            || $user->can('staff.update')
            || $user->can('staff.manage-status');
    }

    public function rules(): array
    {
        $allowedRoleNames = ($this->isMethod('put') || $this->isMethod('patch'))
            ? self::UPDATABLE_STAFF_ROLE_NAMES
            : self::STAFF_ROLE_NAMES;

        $rules = [
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where(function ($query) use ($allowedRoleNames) {
                    $query->where('guard_name', 'web')
                        ->whereIn('name', $allowedRoleNames);
                }),
            ],
            'full_name' => ['nullable', 'string', 'max:255'],
            'employee_code' => ['required', 'string', 'max:50', 'unique:staff,employee_code'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date'],
            'gender_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'residential_address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'hire_date' => ['nullable', 'date'],
            'employment_status_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
        ];

        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $staff = $this->route('staff');
            $staffId = is_object($staff) ? $staff->getKey() : (int) $staff;
            $rules['employee_code'][3] = Rule::unique('staff', 'employee_code')->ignore($staffId);
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $allowedRoleNames = ($this->isMethod('put') || $this->isMethod('patch'))
            ? self::UPDATABLE_STAFF_ROLE_NAMES
            : self::STAFF_ROLE_NAMES;

        $validator->after(function ($validator) use ($allowedRoleNames): void {
            $roleId = (int) $this->input('role_id');

            if ($roleId < 1) {
                return;
            }

            $role = Role::query()
                ->whereKey($roleId)
                ->where('guard_name', 'web')
                ->first();

            if (! $role || ! in_array($role->name, $allowedRoleNames, true)) {
                $validator->errors()->add('role_id', 'Select a valid hospital staff role.');
            }
        });
    }
}
