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
        $isCreating = $this->isMethod('post');
        $statusCategoryId = MasterDataCategory::query()
            ->where('key', 'status')
            ->where('is_active', true)
            ->value('id');

        return [
            'department_code' => ['exclude'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'phone' => $isCreating ? ['exclude'] : ['nullable', 'string', 'max:30'],
            'location' => $isCreating ? ['exclude'] : ['nullable', 'string', 'max:255'],
            'status_option_id' => $isCreating
                ? ['exclude']
                : [
                    'required',
                    Rule::exists('master_data_items', 'id')
                        ->where('master_data_category_id', $statusCategoryId)
                        ->where('is_active', true),
                ],
        ];
    }
}
