<?php

namespace App\Http\Requests;

use App\Models\MasterDataCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('departments.manage') ?? false;
    }

    public function rules(): array
    {
        $departmentId = $this->route('department');
        $statusCategoryId = MasterDataCategory::query()
            ->where('key', 'status')
            ->where('is_active', true)
            ->value('id');

        return [
            'department_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('departments', 'department_code')->ignore($departmentId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'location' => ['nullable', 'string', 'max:255'],
            'status_option_id' => [
                'required',
                Rule::exists('master_data_items', 'id')
                    ->where('master_data_category_id', $statusCategoryId)
                    ->where('is_active', true),
            ],
        ];
    }
}
