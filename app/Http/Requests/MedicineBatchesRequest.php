<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicineBatchesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user
            && ($user->can('medicines.manage') || $user->can('medicines.expiry.manage'));
    }

    public function rules(): array
    {
        $batch = $this->route('batch');
        $batchId = is_object($batch) ? $batch->getKey() : $batch;

        return [
            'medicine_id' => ['required', 'integer', 'exists:medicines,id'],
            'batch_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('medicine_batches', 'batch_number')
                    ->where(fn ($query) => $query->where('medicine_id', $this->input('medicine_id')))
                    ->ignore($batchId),
            ],
            'manufacturing_date' => ['nullable', 'date'],
            'expiry_date' => [
                'required',
                'date',
                ...(empty($this->input('manufacturing_date'))
                    ? []
                    : ['after_or_equal:manufacturing_date']),
            ],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'quantity_received' => ['required', 'numeric', 'min:0'],
            'quantity_remaining' => [
                'required',
                'numeric',
                'min:0',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $received = (float) $this->input('quantity_received', 0);
                    if ((float) $value > $received) {
                        $fail('Remaining quantity cannot exceed quantity received.');
                    }
                },
            ],
        ];
    }
}
