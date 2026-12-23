<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\MasterDataCategory;
use App\Models\Staff;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffManagementRequest extends FormRequest
{
    private const STAFF_ROLE_NAMES = [
        'Receptionist',
        'Accountant',
        'Pharmacist',
    ];

    private const UPDATABLE_STAFF_ROLE_NAMES = [
        'Doctor',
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
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $statusCategoryId = MasterDataCategory::query()->where('key', 'status')->value('id');

            return [
                'full_name' => ['required', 'string', 'max:255'],
                'department_id' => ['required', 'integer', 'exists:departments,id'],
                'phone' => ['nullable', 'string', 'max:30'],
                'employment_status_option_id' => [
                    'required',
                    'integer',
                    Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                        ->where('master_data_category_id', $statusCategoryId)
                        ->where('is_active', true)
                        ->whereIn('key', ['active', 'inactive'])),
                ],
                'address_line_1' => ['nullable', 'string', 'max:255'],
                'address_line_2' => ['nullable', 'string', 'max:255'],
                'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            ];
        }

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
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date'],
            'gender_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'residential_address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'country_id' => ['nullable', 'required_with:address_line_1', 'integer', 'exists:countries,id'],
            'hire_date' => ['nullable', 'date'],
            'employment_status_option_id' => [
                'nullable',
                'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                    ->where('master_data_category_id', MasterDataCategory::query()->where('key', 'status')->select('id'))
                    ->where('is_active', true)
                    ->whereIn('key', ['active', 'inactive'])),
            ],
        ];

        return $rules;
    }

    public function withValidator($validator): void
    {
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $validator->after(function ($validator): void {
                foreach ([
                    'role_id',
                    'employee_code',
                    'user_id',
                    'email',
                    'image',
                    'photo',
                    'profile_photo',
                    'profile_image',
                ] as $readOnlyField) {
                    if ($this->exists($readOnlyField)) {
                        $validator->errors()->add($readOnlyField, 'This field cannot be changed through Staff Management.');
                    }
                }

                if ($this->filled('address_line_1') && ! $this->filled('country_id')) {
                    $staff = $this->route('staff');
                    $address = $staff instanceof Staff ? $staff->residentialAddress : null;
                    $staffOwnsAddress = $address
                        && $address->addressable_type === $staff->getMorphClass()
                        && (int) $address->addressable_id === (int) $staff->getKey();
                    if (! $staffOwnsAddress) {
                        $validator->errors()->add('country_id', 'Select a country for the staff address.');
                    }
                }
            });

            return;
        }

        $allowedRoleNames = ($this->isMethod('put') || $this->isMethod('patch'))
            ? self::UPDATABLE_STAFF_ROLE_NAMES
            : self::STAFF_ROLE_NAMES;

        $validator->after(function ($validator) use ($allowedRoleNames): void {
            if ($this->filled('address_line_1') && ! $this->filled('country_id')) {
                $validator->errors()->add('country_id', 'Select a country for the staff address.');
            }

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
