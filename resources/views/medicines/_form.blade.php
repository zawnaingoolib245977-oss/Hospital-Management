@php($medicine = $data ?? $medicine ?? null)

<div class="grid gap-5 sm:grid-cols-2">
    <x-crud.field name="medicine_name" label="Medicine Name" :value="$medicine?->medicine_name" placeholder="e.g. Paracetamol" maxlength="255" is-required />
    <x-crud.field name="generic_name" label="Generic Name" :value="$medicine?->generic_name" placeholder="Generic name" maxlength="255" />
    <x-crud.field name="brand_name" label="Brand Name" :value="$medicine?->brand_name" placeholder="Brand name" maxlength="150" />
    <x-crud.field name="category" label="Category" :value="$medicine?->category" placeholder="e.g. Analgesic" maxlength="100" />
    <x-crud.field name="dosage_form" label="Dosage Form" :value="$medicine?->dosage_form" placeholder="e.g. Tablet" maxlength="100" />
    <x-crud.field name="strength" label="Strength" :value="$medicine?->strength" placeholder="e.g. 500mg" maxlength="100" />
    <x-crud.field name="unit_of_measure" label="Unit of Measure" :value="$medicine?->unit_of_measure" placeholder="e.g. tablet" maxlength="50" is-required />
    <x-crud.field name="reorder_level" label="Reorder Level" type="number" :value="$medicine?->reorder_level ?? 0" min="0" step="0.001" is-required />

    <div class="sm:col-span-2">
        <label for="description" class="field-label">Description</label>
        <textarea id="description" name="description" class="input-control" rows="4" maxlength="65535">{{ old('description', $medicine?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" />
    </div>

    <label class="flex items-center gap-3 sm:col-span-2">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-teal-600"
            @checked((bool) old('is_active', $medicine?->is_active ?? true))>
        <span class="text-sm font-medium text-slate-700">Active</span>
    </label>
</div>
