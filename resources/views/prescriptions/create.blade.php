@extends('layouts.app')

@section('title', 'Create Prescription')
@section('description', 'Prescribe medicines for a completed consultation.')

@section('content')
@php
    $visit = $consultation->patientVisit;
    $patient = $visit?->patient;
    $doctor = $consultation->doctorProfile;

    $oldItems = old('items');
    $itemRows = [];

    if (is_array($oldItems)) {
        foreach (array_values($oldItems) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $itemRows[] = [
                'medicine_id' => (string) ($item['medicine_id'] ?? ''),
                'dosage' => (string) ($item['dosage'] ?? ''),
                'frequency' => (string) ($item['frequency'] ?? ''),
                'duration_days' => (string) ($item['duration_days'] ?? ''),
                'quantity' => (string) ($item['quantity'] ?? ''),
                'instructions' => (string) ($item['instructions'] ?? ''),
            ];
        }
    }

    if ($itemRows === []) {
        $itemRows[] = [
            'medicine_id' => '',
            'dosage' => '',
            'frequency' => '',
            'duration_days' => '',
            'quantity' => '',
            'instructions' => '',
        ];
    }

    $itemErrors = [];

    foreach ($errors->getMessages() as $key => $messages) {
        if (preg_match('/^items\.(\d+)\.(medicine_id|dosage|frequency|duration_days|quantity|instructions)$/', $key, $matches)) {
            $itemErrors[(int) $matches[1]][$matches[2]] = $messages[0] ?? '';
        }
    }

    $medicineOptions = $medicines->map(fn ($medicine) => [
        'id' => (string) $medicine->id,
        'label' => trim(implode(' · ', array_filter([
            $medicine->medicine_name,
            $medicine->strength,
            $medicine->medicine_code,
        ]))),
        'meta' => trim(implode(' · ', array_filter([
            $medicine->generic_name,
            $medicine->dosage_form,
            $medicine->unit_of_measure,
        ]))),
    ])->values();
@endphp

<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <a href="{{ route('role.consultations.show', ['roleSlug' => request()->route('roleSlug'), 'consultation' => $consultation->id]) }}" class="mb-3 inline-flex items-center gap-2 text-sm font-semibold text-[#117D73]">← Back to consultation</a>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">New Prescription</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900">{{ $patient?->full_name ?: 'Unknown Patient' }}</h1>
                <p class="mt-1 text-sm text-slate-600">Consultation <span class="font-mono font-semibold">{{ $consultation->consultation_code }}</span></p>
            </div>
            <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Completed Consultation</span>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="surface-card p-6 lg:col-span-1">
            <h2 class="text-base font-bold text-slate-900">Visit Summary</h2>
            <dl class="mt-5 space-y-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Patient</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $patient?->full_name ?: 'Unknown Patient' }}</dd>
                    <dd class="mt-1 text-sm text-slate-500">{{ $patient?->patient_code ?: 'No patient code' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Doctor</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $doctor?->staff?->name ?: 'Unknown Doctor' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Consulted At</dt>
                    <dd class="mt-1 text-sm text-slate-600">{{ $consultation->consulted_at ? $consultation->consulted_at->format('M d, Y g:i A') : '—' }}</dd>
                </div>
            </dl>
        </section>

        <section class="surface-card p-6 lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Prescription Items</h2>
                    <p class="mt-1 text-sm text-slate-500">Only active medicines from the catalog can be prescribed.</p>
                </div>
                <a href="{{ route('role.medicines.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="text-sm font-semibold text-[#117D73] hover:text-[#07345F]">View medicine catalog</a>
            </div>

            @if ($medicines->isEmpty())
                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    No active medicines are available. Add or reactivate a medicine before prescribing.
                </div>
            @else
                <form
                    id="prescription-form"
                    method="POST"
                    action="{{ route('role.prescriptions.store', ['roleSlug' => request()->route('roleSlug'), 'consultation' => $consultation->id]) }}"
                    class="mt-5 space-y-5"
                    x-data="prescriptionItems(@js($itemRows), @js($itemErrors), @js($medicineOptions))"
                >
                    @csrf

                    <div class="space-y-4">
                        <template x-for="(item, index) in items" :key="item.key">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:p-5">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-sm font-semibold text-slate-900">Medicine <span x-text="index + 1"></span></p>
                                    <button
                                        type="button"
                                        class="text-sm font-semibold text-rose-600 hover:text-rose-700"
                                        @click="removeItem(index)"
                                        x-show="items.length > 1"
                                    >
                                        Remove
                                    </button>
                                </div>

                                <div class="mt-4 grid gap-4 md:grid-cols-2">
                                    <div class="md:col-span-2">
                                        <label :for="'medicine_' + index" class="field-label">Medicine <span class="text-rose-600">*</span></label>
                                        <select
                                            :id="'medicine_' + index"
                                            :name="'items[' + index + '][medicine_id]'"
                                            x-model="item.medicine_id"
                                            class="input-control"
                                            required
                                        >
                                            <option value="">Select an active medicine</option>
                                            <template x-for="medicine in medicines" :key="medicine.id">
                                                <option :value="medicine.id" x-text="medicine.label + (medicine.meta ? ' — ' + medicine.meta : '')"></option>
                                            </template>
                                        </select>
                                        <p x-show="errorFor(index, 'medicine_id') !== ''" x-text="errorFor(index, 'medicine_id')" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>

                                    <div>
                                        <label :for="'dosage_' + index" class="field-label">Dosage <span class="text-rose-600">*</span></label>
                                        <input
                                            type="text"
                                            :id="'dosage_' + index"
                                            :name="'items[' + index + '][dosage]'"
                                            x-model="item.dosage"
                                            maxlength="100"
                                            placeholder="e.g. 1 tablet"
                                            class="input-control"
                                            required
                                        >
                                        <p x-show="errorFor(index, 'dosage') !== ''" x-text="errorFor(index, 'dosage')" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>

                                    <div>
                                        <label :for="'frequency_' + index" class="field-label">Frequency <span class="text-rose-600">*</span></label>
                                        <input
                                            type="text"
                                            :id="'frequency_' + index"
                                            :name="'items[' + index + '][frequency]'"
                                            x-model="item.frequency"
                                            maxlength="100"
                                            placeholder="e.g. Twice daily"
                                            class="input-control"
                                            required
                                        >
                                        <p x-show="errorFor(index, 'frequency') !== ''" x-text="errorFor(index, 'frequency')" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>

                                    <div>
                                        <label :for="'duration_' + index" class="field-label">Duration (days)</label>
                                        <input
                                            type="number"
                                            :id="'duration_' + index"
                                            :name="'items[' + index + '][duration_days]'"
                                            x-model="item.duration_days"
                                            min="1"
                                            max="65535"
                                            step="1"
                                            placeholder="e.g. 5"
                                            class="input-control"
                                        >
                                        <p x-show="errorFor(index, 'duration_days') !== ''" x-text="errorFor(index, 'duration_days')" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>

                                    <div>
                                        <label :for="'quantity_' + index" class="field-label">Quantity <span class="text-rose-600">*</span></label>
                                        <input
                                            type="number"
                                            :id="'quantity_' + index"
                                            :name="'items[' + index + '][quantity]'"
                                            x-model="item.quantity"
                                            min="0.001"
                                            max="999999999.999"
                                            step="0.001"
                                            placeholder="e.g. 10"
                                            class="input-control"
                                            required
                                        >
                                        <p x-show="errorFor(index, 'quantity') !== ''" x-text="errorFor(index, 'quantity')" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>

                                    <div class="md:col-span-2">
                                        <label :for="'instructions_' + index" class="field-label">Instructions</label>
                                        <textarea
                                            :id="'instructions_' + index"
                                            :name="'items[' + index + '][instructions]'"
                                            x-model="item.instructions"
                                            rows="2"
                                            maxlength="2000"
                                            placeholder="e.g. Take after meals with water"
                                            class="input-control"
                                        ></textarea>
                                        <p x-show="errorFor(index, 'instructions') !== ''" x-text="errorFor(index, 'instructions')" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <x-input-error :messages="$errors->get('items')" />

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <button type="button" class="btn-secondary" @click="addItem()">Add Another Medicine</button>
                        <button type="submit" class="btn-primary">Create Prescription</button>
                    </div>
                </form>
            @endif
        </section>
    </div>

    @if (! $medicines->isEmpty())
        <section class="surface-card p-6">
            <label for="notes" class="field-label">Prescription Notes</label>
            <textarea id="notes" name="notes" rows="3" maxlength="5000" form="prescription-form" class="input-control" placeholder="Optional notes for the pharmacy or patient">{{ old('notes') }}</textarea>
            <x-input-error :messages="$errors->get('notes')" />
        </section>
    @endif
</div>

<script>
    function prescriptionItems(initialRows, initialErrors, medicineOptions) {
        let nextKey = 0;

        const makeRow = (row = {}) => ({
            key: nextKey++,
            medicine_id: String(row.medicine_id ?? ''),
            dosage: String(row.dosage ?? ''),
            frequency: String(row.frequency ?? ''),
            duration_days: String(row.duration_days ?? ''),
            quantity: String(row.quantity ?? ''),
            instructions: String(row.instructions ?? ''),
        });

        const rows = Array.isArray(initialRows) && initialRows.length > 0 ? initialRows : [{}];
        const errors = initialErrors && typeof initialErrors === 'object' ? initialErrors : {};
        const medicines = Array.isArray(medicineOptions) ? medicineOptions : [];

        return {
            items: rows.map(makeRow),
            medicines,
            errors,
            addItem() {
                this.items.push(makeRow());
            },
            removeItem(index) {
                if (this.items.length <= 1) {
                    return;
                }

                this.items.splice(index, 1);
                this.shiftErrors(index);
            },
            shiftErrors(removedIndex) {
                const shifted = {};

                Object.keys(this.errors).forEach((key) => {
                    const errorIndex = Number(key);

                    if (errorIndex < removedIndex) {
                        shifted[errorIndex] = this.errors[key];
                    } else if (errorIndex > removedIndex) {
                        shifted[errorIndex - 1] = this.errors[key];
                    }
                });

                this.errors = shifted;
            },
            errorFor(index, field) {
                return this.errors[index]?.[field] ?? '';
            },
        };
    }
</script>
@endsection
