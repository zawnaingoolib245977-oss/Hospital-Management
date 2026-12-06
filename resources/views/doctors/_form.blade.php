@php($doctor = $data ?? null)

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5">
        <label for="staff_id" class="field-label">Staff Member <span class="ml-1 text-rose-600">*</span></label>
        <select id="staff_id" name="staff_id" class="input-control" required>
            <option value="">Select staff member</option>
            @foreach (($staffOptions ?? []) as $staff)
                <option value="{{ $staff->id }}" @selected(old('staff_id', $doctor?->staff_id) == $staff->id)>{{ $staff->user?->name ?: $staff->employee_code }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('staff_id')" />
    </div>

    <x-crud.field name="license_number" label="License Number" :value="$doctor?->license_number" placeholder="License number" maxlength="100" is-required />
    <x-crud.field name="specialization" label="Specialization" :value="$doctor?->specialization" placeholder="Cardiology" maxlength="150" />
    <x-crud.field name="consultation_fee" label="Consultation Fee" type="number" :value="$doctor?->consultation_fee ?? 0" min="0" step="0.01" is-required />
    <x-crud.field name="qualification" label="Qualification" type="textarea" :value="$doctor?->qualification" placeholder="Medical qualifications" rows="4" class="sm:col-span-2" />
</div>
