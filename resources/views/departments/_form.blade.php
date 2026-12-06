@php($department = $data ?? null)

<div class="grid gap-5 sm:grid-cols-2">
    <x-crud.field
        name="department_code"
        label="Department Code"
        :value="$department?->department_code"
        placeholder="e.g. DEPT-001"
        maxlength="50"
        is-required
    />

    <x-crud.field
        name="name"
        label="Department Name"
        :value="$department?->name"
        placeholder="e.g. Cardiology"
        maxlength="255"
        is-required
    />

    <x-crud.field
        name="phone"
        label="Contact Phone"
        :value="$department?->phone"
        placeholder="Enter department phone number"
        maxlength="30"
    />

    <x-crud.field
        name="location"
        label="Location"
        :value="$department?->location"
        placeholder="Enter department location"
        maxlength="255"
    />

    <div class="space-y-1.5 sm:col-span-2">
        <label for="status_option_id" class="field-label">
            Status <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
        </label>
        <select id="status_option_id" name="status_option_id" class="input-control" required>
            <option value="">Select department status</option>
            @foreach ($statusOptions ?? [] as $option)
                <option value="{{ $option->id }}"
                    @selected(old('status_option_id', $department?->status_option_id) == $option->id)>
                    {{ $option->label ?: $option->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status_option_id')" />
    </div>

    <x-crud.field
        name="description"
        label="Description"
        type="textarea"
        :value="$department?->description"
        placeholder="Enter a brief description of this department..."
        maxlength="2000"
        rows="4"
        class="sm:col-span-2"
    />
</div>
