<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Medicine;
use App\Support\UnitQuantity;

class StorePrescriptionRequest extends FormRequest
{
    /**
     * Drop item rows the doctor left completely blank so an unused form row
     * does not trigger the required medicine/dosage rules.
     */
    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (! is_array($items)) {
            return;
        }

        $items = array_values(array_filter(
            $items,
            fn ($item): bool => ! is_array($item) || $this->itemRowHasContent($item)
        ));

        $this->merge(['items' => $items]);
    }

    public function authorize(): bool
    {
        return (bool) ($this->user()?->can('prescriptions.create'));
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.medicine_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('medicines', 'id')->where('is_active', true),
            ],
            'items.*.dosage' => ['required', 'string', 'max:100'],
            'items.*.frequency' => ['required', 'string', 'max:100'],
            'items.*.duration_days' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'items.*.quantity' => [
                'required', 'numeric', 'gt:0', 'max:999999999.999',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $index = explode('.', $attribute)[1] ?? null;
                    $medicine = Medicine::find($this->input("items.$index.medicine_id"));
                    if ($medicine && ! UnitQuantity::accepts($medicine, $value)) {
                        $fail('Quantity must be a whole number for this medicine unit.');
                    }
                },
            ],
            'items.*.instructions' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function itemRowHasContent(array $item): bool
    {
        foreach (['medicine_id', 'dosage', 'frequency', 'duration_days', 'quantity', 'instructions'] as $field) {
            if (trim((string) ($item[$field] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }
}
