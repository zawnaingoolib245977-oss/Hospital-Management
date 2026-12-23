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
    $medicineOptions = $medicineOptions->map(function (array $option) use ($medicines): array {
        $medicine = $medicines->firstWhere('id', (int) $option['id']);
        $option['name'] = (string) ($medicine?->medicine_name ?? 'Medicine');
        $option['brand_name'] = (string) ($medicine?->brand_name ?? '');
        $option['quantity_type'] = \App\Support\UnitQuantity::classification($medicine?->unit_of_measure) === 'integer' ? 'integer' : 'decimal';
        $option['strength'] = (string) ($medicine?->strength ?? '');
        $option['search'] = implode(' ', array_filter([
            $option['label'],
            $option['meta'],
            $medicine?->brand_name,
            $medicine?->generic_name,
            $medicine?->strength,
        ]));
        return $option;
    })->values();
@endphp

<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <a href="{{ route('role.consultations.show', ['roleSlug' => request()->route('roleSlug'), 'consultation' => $consultation->id]) }}" class="mb-3 inline-flex items-center gap-2 text-sm font-semibold text-[#117D73]"><x-icon name="arrow-left" class="h-4 w-4" /> Back to consultation</a>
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

        <section class="surface-card p-6 lg:col-span-2" x-data="prescriptionItems(@js($itemRows), @js($itemErrors), @js($medicineOptions), 'prescription-draft:{{ auth()->id() }}:{{ $consultation->id }}')" x-init="restoreDraft()">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Prescription Items</h2>
                    <p class="mt-1 text-sm text-slate-500">Only active medicines from the catalog can be prescribed.</p>
                </div>
                <a href="{{ route('role.medicines.index', ['roleSlug' => request()->route('roleSlug'), 'prescription_context' => $medicineCatalogContext]) }}" class="text-sm font-semibold text-[#117D73] hover:text-[#07345F]" @click="preserveDraft()">View medicine catalog</a>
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
                >
                    @csrf

                    <div class="space-y-5">
                        <div class="relative rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                            <label for="medicine-search" class="field-label">Search active medicines</label>
                            <p class="mb-2 text-xs text-slate-500">Search by name, generic name, brand, or strength.</p>
                            <input
                                id="medicine-search"
                                x-ref="medicineSearch"
                                x-model="searchQuery"
                                @input="searchChanged()"
                                @focus="showResults = searchQuery.trim() !== ''"
                                @keydown.escape="showResults = false"
                                type="search"
                                autocomplete="off"
                                role="combobox"
                                :aria-expanded="showResults && filteredMedicines().length > 0"
                                aria-controls="medicine-search-results"
                                aria-autocomplete="list"
                                class="input-control w-full"
                                placeholder="Search medicine name, brand, generic name, or strength"
                            >
                            <div
                                id="medicine-search-results"
                                x-cloak
                                x-show="showResults && searchQuery.trim() !== ''"
                                class="absolute inset-x-4 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-xl sm:inset-x-5"
                                role="listbox"
                                aria-label="Medicine search results"
                            >
                                <template x-for="medicine in filteredMedicines()" :key="medicine.id">
                                    <button
                                        type="button"
                                        class="block w-full rounded-lg px-3 py-2.5 text-left transition hover:bg-teal-50 focus:bg-teal-50 focus:outline-none"
                                        role="option"
                                        @click="selectMedicine(medicine)"
                                    >
                                        <span class="block text-sm font-semibold text-slate-900" x-text="medicine.label"></span>
                                        <span class="mt-0.5 block text-xs text-slate-500" x-text="medicineDetails(medicine)"></span>
                                    </button>
                                </template>
                                <p x-show="filteredMedicines().length === 0" class="px-3 py-3 text-sm text-slate-500">No active medicines match that search.</p>
                            </div>
                            <p x-show="selectionMessage !== ''" x-text="selectionMessage" class="mt-2 text-sm text-rose-600" role="alert"></p>
                            <p x-show="draftErrors.medicine_id" x-text="draftErrors.medicine_id" class="mt-1.5 text-sm text-rose-600" role="alert"></p>

                            <div x-show="draft.medicine_id !== ''" x-cloak class="mt-5 border-t border-slate-100 pt-4">
                                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-teal-700" x-text="editingIndex === null ? 'Medicine details' : 'Edit selected medicine'"></p>
                                        <h3 class="mt-1 font-semibold text-slate-900" x-text="medicineLabel(draft.medicine_id)"></h3>
                                        <p class="mt-1 text-xs text-slate-500" x-text="medicineDetails(medicineById(draft.medicine_id))"></p>
                                    </div>
                                    <button type="button" class="text-sm font-medium text-slate-500 hover:text-slate-800" @click="cancelDraft()">Cancel</button>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="draft-dosage" class="field-label">Dosage <span class="text-rose-600">*</span></label>
                                        <input id="draft-dosage" type="text" x-model="draft.dosage" maxlength="100" placeholder="e.g. 1 tablet" class="input-control" autocomplete="off">
                                        <p x-show="draftErrors.dosage" x-text="draftErrors.dosage" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>
                                    <div>
                                        <label for="draft-frequency" class="field-label">Frequency <span class="text-rose-600">*</span></label>
                                        <input id="draft-frequency" type="text" x-model="draft.frequency" maxlength="100" placeholder="e.g. Twice daily" class="input-control" autocomplete="off">
                                        <p x-show="draftErrors.frequency" x-text="draftErrors.frequency" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>
                                    <div>
                                        <label for="draft-duration" class="field-label">Duration (days)</label>
                                        <input id="draft-duration" type="number" x-model="draft.duration_days" min="1" max="65535" step="1" placeholder="e.g. 5" class="input-control">
                                        <p x-show="draftErrors.duration_days" x-text="draftErrors.duration_days" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>
                                    <div>
                                        <label for="draft-quantity" class="field-label">Quantity <span class="text-rose-600">*</span></label>
                                        <input id="draft-quantity" type="number" x-model="draft.quantity" min="0.001" max="999999999.999" :step="medicineById(draft.medicine_id)?.quantity_type === 'integer' ? '1' : '0.001'" placeholder="e.g. 10" class="input-control">
                                        <p x-show="draftErrors.quantity" x-text="draftErrors.quantity" class="mt-1.5 text-sm text-rose-600"></p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="draft-instructions" class="field-label">Instructions</label>
                                        <textarea id="draft-instructions" x-model="draft.instructions" rows="2" maxlength="2000" placeholder="e.g. Take after meals with water" class="input-control"></textarea>
                                    </div>
                                </div>
                                <div class="mt-4 flex justify-end">
                                    <button type="button" class="btn-primary" @click="saveDraft()" x-text="editingIndex !== null ? 'Save Medicine Changes' : (items.length > 0 ? 'Add Medicine' : 'Add Medicine')"></button>
                                </div>
                            </div>
                        </div>

                        <section class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:p-5" aria-labelledby="selected-medicines-heading">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <h3 id="selected-medicines-heading" class="text-sm font-bold text-slate-900">Selected Medicines</h3>
                                    <p class="mt-1 text-xs text-slate-500">Review or edit each item before creating the prescription.</p>
                                </div>
                                <span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-slate-600" x-text="items.length + (items.length === 1 ? ' medicine' : ' medicines')"></span>
                            </div>
                            <div x-show="items.length === 0" class="mt-4 rounded-lg border border-dashed border-slate-300 bg-white px-4 py-6 text-center text-sm text-slate-500">
                                Search for a medicine above to start your prescription.
                            </div>
                            <div class="mt-4 space-y-3">
                                <template x-for="(item, index) in items" :key="item.key">
                                    <article class="rounded-lg border border-slate-200 bg-white p-4">
                                        <input type="hidden" :name="'items[' + index + '][medicine_id]'" :value="item.medicine_id">
                                        <input type="hidden" :name="'items[' + index + '][dosage]'" :value="item.dosage">
                                        <input type="hidden" :name="'items[' + index + '][frequency]'" :value="item.frequency">
                                        <input type="hidden" :name="'items[' + index + '][duration_days]'" :value="item.duration_days">
                                        <input type="hidden" :name="'items[' + index + '][quantity]'" :value="item.quantity">
                                        <input type="hidden" :name="'items[' + index + '][instructions]'" :value="item.instructions">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-400" x-text="'Medicine ' + (index + 1)"></span>
                                                    <h4 class="font-semibold text-slate-900" x-text="medicineLabel(item.medicine_id)"></h4>
                                                </div>
                                                <p class="mt-1 text-xs text-slate-500" x-text="medicineDetails(medicineById(item.medicine_id))"></p>
                                                <p class="mt-2 text-sm text-slate-700"><span class="font-medium" x-text="item.dosage"></span><span> · </span><span x-text="item.frequency"></span><span x-show="item.duration_days"> · <span x-text="item.duration_days + ' days'"></span></span><span> · Qty </span><span x-text="item.quantity"></span></p>
                                                <p x-show="item.instructions" class="mt-1 text-xs text-slate-500"><span class="font-semibold">Instructions:</span> <span x-text="item.instructions"></span></p>
                                                <template x-for="(message, field) in errors[index] || {}" :key="field">
                                                    <p class="mt-1 text-xs text-rose-600" x-text="message"></p>
                                                </template>
                                            </div>
                                            <div class="flex shrink-0 items-center gap-2">
                                                <button type="button" class="btn-secondary px-3 py-2 text-xs" @click="editMedicine(index)">Edit</button>
                                                <button type="button" class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50" @click="removeItem(index)">Remove</button>
                                            </div>
                                        </div>
                                    </article>
                                </template>
                            </div>
                        </section>
                    </div>
                    <x-input-error :messages="$errors->get('items')" />

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <button type="button" class="btn-secondary" @click="draft.medicine_id ? saveDraft() : addItem()">Add Another Medicine</button>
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
    function prescriptionItems(initialRows, initialErrors, medicineOptions, storageKey) {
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

        const rows = Array.isArray(initialRows) ? initialRows : [];
        const errors = initialErrors && typeof initialErrors === 'object' ? initialErrors : {};
        const medicines = Array.isArray(medicineOptions) ? medicineOptions : [];
        let savedDraft = null;
        try {
            savedDraft = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
        } catch (error) {
            savedDraft = null;
        }
        const makeDraft = (row = {}) => ({
            medicine_id: String(row.medicine_id ?? ''),
            dosage: String(row.dosage ?? ''),
            frequency: String(row.frequency ?? ''),
            duration_days: String(row.duration_days ?? ''),
            quantity: String(row.quantity ?? ''),
            instructions: String(row.instructions ?? ''),
        });

        return {
            items: (Array.isArray(savedDraft?.items) ? savedDraft.items : rows).map(makeRow),
            medicines,
            errors,
            searchQuery: String(savedDraft?.searchQuery ?? ''),
            showResults: false,
            selectionMessage: '',
            editingIndex: Number.isInteger(savedDraft?.editingIndex) ? savedDraft.editingIndex : null,
            draft: makeDraft(savedDraft?.draft ?? {}),
            draftErrors: {},
            preserveDraft() {
                try {
                    sessionStorage.setItem(storageKey, JSON.stringify({
                        items: this.items,
                        draft: this.draft,
                        editingIndex: this.editingIndex,
                        searchQuery: this.searchQuery,
                        notes: document.getElementById('notes')?.value ?? '',
                    }));
                } catch (error) {
                    // The browser may disable session storage; ordinary back navigation still works.
                }
            },
            restoreDraft() {
                if (! savedDraft) return;

                const notes = document.getElementById('notes');
                if (notes && typeof savedDraft.notes === 'string') notes.value = savedDraft.notes;

                try {
                    sessionStorage.removeItem(storageKey);
                } catch (error) {
                    // Ignore unavailable session storage.
                }
            },
            medicineById(id) {
                return this.medicines.find((medicine) => medicine.id === String(id)) ?? null;
            },
            medicineLabel(id) {
                return this.medicineById(id)?.label ?? 'Select a medicine';
            },
            medicineDetails(medicine) {
                return medicine ? [medicine.meta, medicine.brand_name].filter(Boolean).join(' · ') : '';
            },
            filteredMedicines() {
                const query = this.searchQuery.trim().toLocaleLowerCase();
                if (!query) return [];

                return this.medicines
                    .filter((medicine) => String(medicine.search ?? medicine.label).toLocaleLowerCase().includes(query))
                    .slice(0, 30);
            },
            searchChanged() {
                this.selectionMessage = '';
                this.showResults = this.searchQuery.trim() !== '';
            },
            selectMedicine(medicine) {
                if (this.items.some((item, index) => index !== this.editingIndex && item.medicine_id === medicine.id)) {
                    this.selectionMessage = 'This medicine is already selected.';
                    return;
                }

                this.draft.medicine_id = medicine.id;
                this.searchQuery = '';
                this.showResults = false;
                this.selectionMessage = '';
                this.draftErrors = {};
                this.$nextTick(() => document.getElementById('draft-dosage')?.focus());
            },
            saveDraft() {
                const errors = {};
                if (!this.draft.medicine_id) errors.medicine_id = 'Select a medicine.';
                if (!this.draft.dosage.trim()) errors.dosage = 'Enter the dosage.';
                if (!this.draft.frequency.trim()) errors.frequency = 'Enter the frequency.';
                if (this.draft.duration_days && (!Number.isInteger(Number(this.draft.duration_days)) || Number(this.draft.duration_days) < 1 || Number(this.draft.duration_days) > 65535)) errors.duration_days = 'Duration must be between 1 and 65535 days.';
                if (!this.draft.quantity || Number(this.draft.quantity) <= 0 || Number(this.draft.quantity) > 999999999.999) errors.quantity = 'Enter a quantity greater than zero.';
                else if (this.medicineById(this.draft.medicine_id)?.quantity_type === 'integer' && !Number.isInteger(Number(this.draft.quantity))) errors.quantity = 'Enter a whole number for this medicine.';
                if (Object.keys(errors).length) {
                    this.draftErrors = errors;
                    return;
                }

                if (this.editingIndex === null) {
                    this.items.push(makeRow(this.draft));
                } else {
                    this.items.splice(this.editingIndex, 1, makeRow({ ...this.draft, key: this.items[this.editingIndex].key }));
                }
                this.editingIndex = null;
                this.draft = makeDraft();
                this.draftErrors = {};
                this.searchQuery = '';
                this.showResults = false;
                this.$nextTick(() => this.$refs.medicineSearch?.focus());
            },
            editMedicine(index) {
                this.editingIndex = index;
                this.draft = makeDraft(this.items[index]);
                this.draftErrors = {};
                this.$nextTick(() => document.getElementById('draft-dosage')?.focus());
            },
            cancelDraft() {
                this.editingIndex = null;
                this.draft = makeDraft();
                this.draftErrors = {};
            },
            addItem() {
                this.editingIndex = null;
                this.draft = makeDraft();
                this.searchQuery = '';
                this.showResults = false;
                this.$nextTick(() => this.$refs.medicineSearch?.focus());
            },
            removeItem(index) {
                this.items.splice(index, 1);
                this.shiftErrors(index);
                if (this.editingIndex === index) this.cancelDraft();
                else if (this.editingIndex !== null && this.editingIndex > index) this.editingIndex--;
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
