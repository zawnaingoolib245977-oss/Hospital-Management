@extends('layouts.app')

@section('title', 'Prescription Recording')
@section('description', 'Record a handwritten prescription provided by a doctor.')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-[#117D73]">Pharmacy</p>
        <h1 class="mt-1 text-xl font-bold text-slate-900">Prescription Recording</h1>
        <p class="mt-1 text-sm text-slate-600">Transcribe the handwritten prescription provided by its prescribing doctor.</p>
    </div>
    <div role="note" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900">Record only legible instructions. Never guess unclear handwriting or dosing; ask the prescribing doctor for clarification first.</div>
    <x-input-error :messages="$errors->get('prescription')" />

    @if ($patients->isEmpty() || $doctors->isEmpty())
        <div class="surface-card px-6 py-14 text-center"><h2 class="font-semibold text-slate-900">Patient and doctor records are required</h2><p class="mt-2 text-sm text-slate-500">Add an active patient and prescribing doctor before recording a prescription.</p></div>
    @elseif ($medicines->isEmpty())
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">No active medicines are available in the catalog.</div>
    @else
        <form method="POST" enctype="multipart/form-data" action="{{ route('role.prescriptions.record.store', ['roleSlug' => request()->route('roleSlug')]) }}" class="space-y-6">
            @csrf
            <section class="surface-card grid gap-5 p-6 md:grid-cols-2">
                <div><label for="patient_id" class="field-label">Patient <span class="text-rose-600">*</span></label><select id="patient_id" name="patient_id" class="input-control mt-2" required><option value="">Select a patient</option>@foreach ($patients as $patient)<option value="{{ $patient->id }}" @selected((string) old('patient_id') === (string) $patient->id)>{{ $patient->full_name }} · {{ $patient->patient_code }}</option>@endforeach</select><x-input-error :messages="$errors->get('patient_id')" /></div>
                <div><label for="doctor_profile_id" class="field-label">Prescribing Doctor <span class="text-rose-600">*</span></label><select id="doctor_profile_id" name="doctor_profile_id" class="input-control mt-2" required><option value="">Select the prescribing doctor</option>@foreach ($doctors as $doctor)@php($doctorName = $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Unknown Doctor'))<option value="{{ $doctor->id }}" @selected((string) old('doctor_profile_id') === (string) $doctor->id)>{{ $doctorName }}{{ $doctor->license_number ? ' · '.$doctor->license_number : '' }}</option>@endforeach</select><x-input-error :messages="$errors->get('doctor_profile_id')" /></div>
                <div><label for="prescribed_at" class="field-label">Prescription Date <span class="text-rose-600">*</span></label><input id="prescribed_at" name="prescribed_at" type="date" value="{{ old('prescribed_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="input-control mt-2" required><x-input-error :messages="$errors->get('prescribed_at')" /></div>
                <div><label for="notes" class="field-label">Prescription Notes</label><textarea id="notes" name="notes" rows="2" maxlength="5000" class="input-control mt-2">{{ old('notes') }}</textarea><x-input-error :messages="$errors->get('notes')" /></div>
            </section>
            <section class="surface-card space-y-5 p-6">
                <div><h2 class="text-base font-bold text-slate-900">Medicine Items</h2><p class="mt-1 text-sm text-slate-500">Transcribe dosage, frequency, duration, and quantity accurately.</p></div>
                @php($itemRows = old('items', [['medicine_id' => '', 'dosage' => '', 'frequency' => '', 'duration_days' => '', 'quantity' => '', 'instructions' => '']]))
                <div id="recorded-items" class="space-y-4">
                    @foreach ($itemRows as $index => $item)
                        <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4 md:grid-cols-2">
                            <div class="md:col-span-2"><label class="field-label">Medicine <span class="text-rose-600">*</span></label><select name="items[{{ $index }}][medicine_id]" class="input-control mt-2" required><option value="">Select a medicine</option>@foreach ($medicines as $medicine)<option value="{{ $medicine->id }}" @selected((string) ($item['medicine_id'] ?? '') === (string) $medicine->id)>{{ $medicine->medicine_name }}{{ $medicine->strength ? ' · '.$medicine->strength : '' }}</option>@endforeach</select>@error("items.$index.medicine_id")<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror</div>
                            <div><label class="field-label">Dosage <span class="text-rose-600">*</span></label><input name="items[{{ $index }}][dosage]" value="{{ $item['dosage'] ?? '' }}" maxlength="100" class="input-control mt-2" required>@error("items.$index.dosage")<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror</div>
                            <div><label class="field-label">Frequency <span class="text-rose-600">*</span></label><input name="items[{{ $index }}][frequency]" value="{{ $item['frequency'] ?? '' }}" maxlength="100" class="input-control mt-2" required>@error("items.$index.frequency")<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror</div>
                            <div><label class="field-label">Duration (days)</label><input name="items[{{ $index }}][duration_days]" type="number" min="1" max="65535" value="{{ $item['duration_days'] ?? '' }}" class="input-control mt-2"></div>
                            <div><label class="field-label">Quantity <span class="text-rose-600">*</span></label><input name="items[{{ $index }}][quantity]" type="number" min="0.001" step="0.001" value="{{ $item['quantity'] ?? '' }}" class="input-control mt-2" required>@error("items.$index.quantity")<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror</div>
                            <div class="md:col-span-2"><label class="field-label">Instructions</label><textarea name="items[{{ $index }}][instructions]" maxlength="2000" rows="2" class="input-control mt-2">{{ $item['instructions'] ?? '' }}</textarea></div>
                        </div>
                    @endforeach
                </div>
                <template id="medicine-row-template">
                    <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4 md:grid-cols-2">
                        <div class="md:col-span-2"><label class="field-label">Medicine <span class="text-rose-600">*</span></label><select name="items[__INDEX__][medicine_id]" class="input-control mt-2" required><option value="">Select a medicine</option>@foreach ($medicines as $medicine)<option value="{{ $medicine->id }}">{{ $medicine->medicine_name }}{{ $medicine->strength ? ' · '.$medicine->strength : '' }}</option>@endforeach</select></div>
                        <div><label class="field-label">Dosage <span class="text-rose-600">*</span></label><input name="items[__INDEX__][dosage]" maxlength="100" class="input-control mt-2" required></div>
                        <div><label class="field-label">Frequency <span class="text-rose-600">*</span></label><input name="items[__INDEX__][frequency]" maxlength="100" class="input-control mt-2" required></div>
                        <div><label class="field-label">Duration (days)</label><input name="items[__INDEX__][duration_days]" type="number" min="1" max="65535" class="input-control mt-2"></div>
                        <div><label class="field-label">Quantity <span class="text-rose-600">*</span></label><input name="items[__INDEX__][quantity]" type="number" min="0.001" step="0.001" class="input-control mt-2" required></div>
                        <div class="md:col-span-2"><label class="field-label">Instructions</label><textarea name="items[__INDEX__][instructions]" maxlength="2000" rows="2" class="input-control mt-2"></textarea></div>
                        <button type="button" class="text-left text-sm font-semibold text-rose-600" data-remove-item>Remove medicine</button>
                    </div>
                </template>
                <button id="add-medicine-row" type="button" class="btn-secondary">Add Another Medicine</button>
                <x-input-error :messages="$errors->get('items')" />
                <div><label for="original_image" class="field-label">Original handwritten prescription image (optional)</label><input id="original_image" name="original_image" type="file" accept="image/jpeg,image/png,image/webp" class="input-control mt-2 py-2"><p class="mt-1 text-xs text-slate-500">JPG, PNG, or WebP; maximum 10 MB.</p><x-input-error :messages="$errors->get('original_image')" /></div>
                <label class="flex items-start gap-3 text-sm leading-6 text-slate-700"><input type="checkbox" name="clarification_confirmed" value="1" required @checked(old('clarification_confirmed')) class="mt-1 rounded border-slate-300 text-[#117D73] focus:ring-[#117D73]"><span>I transcribed the legible original, asked the doctor about unclear instructions, and did not guess.</span></label>
                <x-input-error :messages="$errors->get('clarification_confirmed')" />
                <button type="submit" class="btn-primary">Record Handwritten Prescription</button>
            </section>
        </form>
    @endif
</div>
<script>
(() => {
    const rows = document.getElementById('recorded-items');
    const template = document.getElementById('medicine-row-template');
    const add = document.getElementById('add-medicine-row');
    if (!rows || !template || !add) return;
    let index = rows.children.length;
    add.addEventListener('click', () => {
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index++)));
    });
    rows.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove-item]');
        if (remove && rows.children.length > 1) remove.closest('.grid').remove();
    });
})();
</script>
@endsection
