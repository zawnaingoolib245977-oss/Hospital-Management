<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use App\Models\District;
use App\Models\Township;

class PatientsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        return $this->isMethod('post')
            ? $user->can('patients.create')
            : $user->can('patients.update');
    }

    public function rules(): array
    {
        $patient = $this->route('patient');

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['nullable', 'date'],
            'gender_option_id' => [
                'nullable',
                'integer',
                Rule::exists('master_data_items', 'id')->where(function ($query) {
                    $query->whereIn(
                        'master_data_category_id',
                        \App\Models\MasterDataCategory::query()
                            ->where('key', 'gender')
                            ->select('id')
                    )->where('is_active', true);
                }),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'residential_address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'permanent_address' => ['nullable', 'array'],
            'permanent_address.state_id' => ['nullable', 'integer', 'exists:states,id'],
            'permanent_address.district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'permanent_address.township_id' => ['nullable', 'integer', 'exists:townships,id'],
            'permanent_address.region_text' => ['nullable', 'string', 'max:150'],
            'permanent_address.district_text' => ['nullable', 'string', 'max:150'],
            'permanent_address.township_text' => ['nullable', 'string', 'max:150'],
            'permanent_address.ward' => ['nullable', 'string', 'max:255'],
            'permanent_address.street' => ['nullable', 'string', 'max:255'],
            'permanent_address.house_number' => ['nullable', 'string', 'max:50'],
            'permanent_address.postal_code' => ['nullable', 'string', 'max:20'],
            'permanent_address.additional_details' => ['nullable', 'string', 'max:255'],
            'current_address' => ['nullable', 'array'],
            'current_address.state_id' => ['nullable', 'integer', 'exists:states,id'],
            'current_address.district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'current_address.township_id' => ['nullable', 'integer', 'exists:townships,id'],
            'current_address.region_text' => ['nullable', 'string', 'max:150'],
            'current_address.district_text' => ['nullable', 'string', 'max:150'],
            'current_address.township_text' => ['nullable', 'string', 'max:150'],
            'current_address.ward' => ['nullable', 'string', 'max:255'],
            'current_address.street' => ['nullable', 'string', 'max:255'],
            'current_address.house_number' => ['nullable', 'string', 'max:50'],
            'current_address.postal_code' => ['nullable', 'string', 'max:20'],
            'current_address.additional_details' => ['nullable', 'string', 'max:255'],
            'current_address_same_as_permanent' => ['nullable', 'boolean'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach (['permanent_address', 'current_address'] as $key) {
                $address = $this->input($key, []);
                if (! is_array($address) || ! collect($address)->contains(fn ($value) => filled($value))) {
                    continue;
                }

                foreach ([
                    ['state_id', 'region_text'],
                    ['district_id', 'district_text'],
                    ['township_id', 'township_text'],
                ] as [$idField, $textField]) {
                    if (! filled($address[$idField] ?? null) && ! filled($address[$textField] ?? null)) {
                        $validator->errors()->add($key.'.'.$idField, 'Select an option or enter this location manually.');
                    }
                }
                if (! filled($address['street'] ?? null)) {
                    $validator->errors()->add($key.'.street', 'Enter the street or road for this address.');
                }

                if (filled($address['district_id'] ?? null)
                    && District::query()->whereKey($address['district_id'])->value('state_id') != ($address['state_id'] ?? null)) {
                    $validator->errors()->add($key.'.district_id', 'Select a district that belongs to the chosen region or state.');
                }

                if (filled($address['township_id'] ?? null)
                    && Township::query()->whereKey($address['township_id'])->value('district_id') != ($address['district_id'] ?? null)) {
                    $validator->errors()->add($key.'.township_id', 'Select a township that belongs to the chosen district.');
                }
            }

            $hasAddressData = filled($this->input('address_line_1')) || collect(['permanent_address', 'current_address'])
                ->contains(fn (string $key): bool => is_array($this->input($key)) && collect($this->input($key))->contains(fn ($value) => filled($value)));
            if ($hasAddressData && ! filled($this->input('country_id'))) {
                $validator->errors()->add('country_id', 'A country is required for the patient address.');
            }
        }];
    }
}
