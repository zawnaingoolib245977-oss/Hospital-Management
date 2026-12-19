@php($batch = $data ?? $batch ?? null)

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="medicine_id" class="field-label">Medicine <span class="text-rose-600">*</span></label>
        <select id="medicine_id" name="medicine_id" class="input-control" required>
            <option value="">Select medicine</option>
            @foreach ($medicines as $medicine)
                <option value="{{ $medicine->id }}" @selected((string) old('medicine_id', $batch?->medicine_id) === (string) $medicine->id)
                    >{{ $medicine->medicine_name }} — {{ $medicine->medicine_code }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('medicine_id')" />
    </div>

    <x-crud.field name="batch_number" label="Batch Number" :value="$batch?->batch_number" maxlength="100" is-required />

    <x-crud.field name="manufacturing_date" label="Manufacturing Date" type="date" :value="$batch?->manufacturing_date?->format('Y-m-d')" />
    <x-crud.field name="expiry_date" label="Expiry Date" type="date" :value="$batch?->expiry_date?->format('Y-m-d')" is-required />

    <x-crud.field name="purchase_price" label="Purchase Price (MMK)" type="number" :value="$batch?->purchase_price ?? 0" min="0" step="0.01" is-required />
    <x-crud.field name="selling_price" label="Selling Price (MMK)" type="number" :value="$batch?->selling_price ?? 0" min="0" step="0.01" is-required />

    <x-crud.field name="quantity_received" label="Quantity Received" type="number" :value="$batch?->quantity_received ?? 0" min="0" step="0.001" is-required />
    <x-crud.field name="quantity_remaining" label="Remaining Quantity" type="number" :value="$batch?->quantity_remaining ?? 0" min="0" step="0.001" is-required />
</div>
