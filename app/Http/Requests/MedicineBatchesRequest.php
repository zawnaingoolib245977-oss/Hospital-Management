<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Support\UnitQuantity;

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
            'quantity_received' => ['required', 'numeric', 'min:0', function (string $attribute, mixed $value, \Closure $fail) use ($batch): void {
                $this->validateUnitQuantity($value, $fail, $batch, 'quantity_received');
            }],
            'quantity_remaining' => [
                'required',
                'numeric',
                'min:0',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $received = (float) $this->input('quantity_received', 0);
                    if ((float) $value > $received) {
                        $fail('Remaining quantity cannot exceed quantity received.');
                    }
                    $this->validateUnitQuantity($value, $fail, $this->route('batch'), 'quantity_remaining');
                },
            ],
        ];
    }

    private function validateUnitQuantity(mixed $value, \Closure $fail, mixed $batch, string $field): void
    {
        $medicine = Medicine::find($this->input('medicine_id'));
        if (! $medicine || UnitQuantity::accepts($medicine, $value)) {
            return;
        }

        // Permit an unchanged legacy fractional value so routine edits remain safe.
        $batch = $batch instanceof MedicineBatch
            ? $batch
            : (is_numeric($batch) ? MedicineBatch::find((int) $batch) : null);
        if ($batch && (int) $batch->medicine_id === (int) $medicine->getKey()
            && (string) $batch->{$field} === number_format((float) $value, 3, '.', '')) {
            return;
        }

        $fail('Quantity must be a whole number for this medicine unit.');
    }
}
