@extends('layouts.app')

@section('title', 'Consultation')
@section('description', 'Review and complete a patient consultation.')

@section('content')
@php
    $visit = $consultation->patientVisit;
    $patient = $visit?->patient;
    $doctor = $consultation->doctorProfile;
    $visitStatus = $visit?->statusOption?->key;
    $canComplete = $visitStatus === 'in_consultation'
        && auth()->check()
        && ! auth()->user()->hasRole(['Hospital Admin', 'super-admin']);

    $oldDiagnoses = old('diagnoses');
    $diagnosisRows = [];
    $primaryDiagnosisIndex = null;

    if (is_array($oldDiagnoses)) {
        foreach (array_values($oldDiagnoses) as $diagnosis) {
            if (! is_array($diagnosis)) {
                continue;
            }

            $diagnosisRows[] = [
                'diagnosis_name' => (string) ($diagnosis['diagnosis_name'] ?? ''),
                'description' => (string) ($diagnosis['description'] ?? ''),
            ];

            if (
                $primaryDiagnosisIndex === null
                && filter_var($diagnosis['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ) {
                $primaryDiagnosisIndex = count($diagnosisRows) - 1;
            }
        }
    }

    $diagnosisErrors = [];

    foreach ($errors->getMessages() as $key => $messages) {
        if (preg_match('/^diagnoses\.(\d+)\.(diagnosis_name|description)$/', $key, $matches)) {
            $diagnosisErrors[(int) $matches[1]][$matches[2]] = $messages[0] ?? '';
        }
    }
@endphp

<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Consultation</p>
                <h1 class="mt-1 font-mono text-lg font-bold text-slate-900">{{ $consultation->consultation_code }}</h1>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('role.consultations.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary inline-flex items-center gap-2">
                    <x-icon name="arrow-left" class="h-4 w-4" /> Back to Consultation Records
                </a>
            @if ($visitStatus === 'in_consultation')
                <span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">In Consultation</span>
            @elseif ($visitStatus === 'completed')
                <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Completed</span>
            @elseif ($visitStatus)
                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $visit->statusOption?->label ?: ucwords(str_replace('_', ' ', $visitStatus)) }}</span>
            @endif
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="surface-card p-6 lg:col-span-1">
            <h2 class="text-base font-bold text-slate-900">Patient & Visit</h2>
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
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Queue</dt>
                    <dd class="mt-1 font-bold text-[#117D73]">{{ $visit?->queue_number ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Visit Date</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-800">{{ $visit?->visit_date ? $visit->visit_date->format('M d, Y') : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Consulted At</dt>
                    <dd class="mt-1 text-sm text-slate-600">{{ $consultation->consulted_at ? $consultation->consulted_at->format('M d, Y g:i A') : '—' }}</dd>
                </div>
            </dl>
        </section>

        <section class="surface-card p-6 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-bold text-slate-900">Clinical Information</h2>
                @can('viewVitals', $visit)
                    <a href="{{ route('role.patient-visits.vitals.show', ['roleSlug' => request()->route('roleSlug'), 'patientVisit' => $visit->id]) }}" class="btn-secondary">View Vital Signs</a>
                @endcan
            </div>

            @if ($canComplete)
                <form method="POST" action="{{ route('role.consultations.complete', ['roleSlug' => request()->route('roleSlug'), 'consultation' => $consultation->id]) }}" class="mt-5 space-y-5">
                    @csrf
                    @method('PATCH')

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="chief_complaint" class="field-label">Chief Complaint</label>
                            <textarea id="chief_complaint" name="chief_complaint" rows="3" maxlength="10000" class="input-control">{{ old('chief_complaint', $consultation->chief_complaint) }}</textarea>
                            <x-input-error :messages="$errors->get('chief_complaint')" />
                        </div>
                        <div>
                            <label for="symptoms" class="field-label">Symptoms</label>
                            <textarea id="symptoms" name="symptoms" rows="3" maxlength="10000" class="input-control">{{ old('symptoms', $consultation->symptoms) }}</textarea>
                            <x-input-error :messages="$errors->get('symptoms')" />
                        </div>
                        <div>
                            <label for="medical_history" class="field-label">Medical History</label>
                            <textarea id="medical_history" name="medical_history" rows="3" maxlength="10000" class="input-control">{{ old('medical_history', $consultation->medical_history) }}</textarea>
                            <x-input-error :messages="$errors->get('medical_history')" />
                        </div>
                        <div>
                            <label for="physical_examination" class="field-label">Physical Examination</label>
                            <textarea id="physical_examination" name="physical_examination" rows="3" maxlength="10000" class="input-control">{{ old('physical_examination', $consultation->physical_examination) }}</textarea>
                            <x-input-error :messages="$errors->get('physical_examination')" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ([
                            'temperature' => ['Temperature', 'number', 'step="0.1" min="0" max="999.9"'],
                            'pulse_rate' => ['Pulse Rate', 'number', 'step="1" min="0" max="65535"'],
                            'respiratory_rate' => ['Respiratory Rate', 'number', 'step="1" min="0" max="65535"'],
                            'oxygen_saturation' => ['Oxygen Saturation', 'number', 'step="0.01" min="0" max="100"'],
                            'systolic_bp' => ['Systolic BP', 'number', 'step="1" min="0" max="65535"'],
                            'diastolic_bp' => ['Diastolic BP', 'number', 'step="1" min="0" max="65535"'],
                            'weight' => ['Weight', 'number', 'step="0.01" min="0" max="9999.99"'],
                            'height' => ['Height', 'number', 'step="0.01" min="0" max="999.99"'],
                        ] as $field => [$label, $type, $attributes])
                            <div>
                                <label for="{{ $field }}" class="field-label">{{ $label }}</label>
                                <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" {!! $attributes !!} value="{{ old($field, $consultation->{$field}) }}" class="input-control">
                                <x-input-error :messages="$errors->get($field)" />
                            </div>
                        @endforeach
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="assessment" class="field-label">Assessment</label>
                            <textarea id="assessment" name="assessment" rows="4" maxlength="10000" class="input-control">{{ old('assessment', $consultation->assessment) }}</textarea>
                            <x-input-error :messages="$errors->get('assessment')" />
                        </div>
                        <div>
                            <label for="treatment_plan" class="field-label">Treatment Plan</label>
                            <textarea id="treatment_plan" name="treatment_plan" rows="4" maxlength="10000" class="input-control">{{ old('treatment_plan', $consultation->treatment_plan) }}</textarea>
                            <x-input-error :messages="$errors->get('treatment_plan')" />
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 p-4 sm:p-5" x-data="consultationDiagnoses(@js($diagnosisRows), @js($primaryDiagnosisIndex), @js($diagnosisErrors))">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">Diagnoses</h3>
                                <p class="mt-1 text-xs text-slate-500">Optional. Add one or more diagnoses and mark at most one as primary.</p>
                            </div>
                            <button type="button" class="btn-secondary" @click="addDiagnosis()">Add Diagnosis</button>
                        </div>

                        <p x-cloak x-show="diagnoses.length === 0" class="mt-4 rounded-lg border border-dashed border-slate-200 px-3 py-4 text-sm text-slate-500">
                            No diagnoses added. Diagnoses are optional.
                        </p>

                        <template x-for="(diagnosis, index) in diagnoses" :key="diagnosis.key">
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <label :for="'diagnosis_name_' + index" class="field-label">
                                            Diagnosis Name <span class="text-rose-600">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            :id="'diagnosis_name_' + index"
                                            :name="'diagnoses[' + index + '][diagnosis_name]'"
                                            x-model="diagnosis.diagnosis_name"
                                            maxlength="255"
                                            :required="diagnosis.diagnosis_name.trim() !== '' || diagnosis.description.trim() !== '' || primaryIndex === index"
                                            class="input-control"
                                        >
                                        <p
                                            x-show="errorFor(index, 'diagnosis_name') !== ''"
                                            x-text="errorFor(index, 'diagnosis_name')"
                                            class="mt-1.5 text-sm text-rose-600"
                                        ></p>
                                    </div>
                                    <div>
                                        <label :for="'diagnosis_description_' + index" class="field-label">Description</label>
                                        <textarea
                                            :id="'diagnosis_description_' + index"
                                            :name="'diagnoses[' + index + '][description]'"
                                            x-model="diagnosis.description"
                                            rows="2"
                                            maxlength="10000"
                                            class="input-control"
                                        ></textarea>
                                        <p
                                            x-show="errorFor(index, 'description') !== ''"
                                            x-text="errorFor(index, 'description')"
                                            class="mt-1.5 text-sm text-rose-600"
                                        ></p>
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                        <input
                                            type="radio"
                                            name="primary_diagnosis_index"
                                            :value="index"
                                            :checked="primaryIndex === index"
                                            @change="primaryIndex = index"
                                        >
                                        Mark as primary
                                    </label>
                                    <button
                                        type="button"
                                        class="text-sm font-semibold text-rose-600 hover:text-rose-700"
                                        @click="removeDiagnosis(index)"
                                    >
                                        Remove diagnosis
                                    </button>
                                </div>

                                <input type="hidden" :name="'diagnoses[' + index + '][is_primary]'" :value="primaryIndex === index ? 1 : 0">
                            </div>
                        </template>

                        <x-input-error :messages="$errors->get('diagnoses')" />
                    </div>

                    <div>
                        <label for="doctor_notes" class="field-label">Doctor Notes</label>
                        <textarea id="doctor_notes" name="doctor_notes" rows="4" maxlength="10000" class="input-control">{{ old('doctor_notes', $consultation->doctor_notes) }}</textarea>
                        <x-input-error :messages="$errors->get('doctor_notes')" />
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Complete Consultation</button>
                    </div>
                </form>
            @else
                <dl class="mt-5 grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Chief Complaint</dt><dd class="mt-1 text-slate-800">{{ $consultation->chief_complaint ?: '—' }}</dd></div>
                    <div class="md:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Symptoms</dt><dd class="mt-1 text-slate-800">{{ $consultation->symptoms ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Medical History</dt><dd class="mt-1 text-slate-800">{{ $consultation->medical_history ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Physical Examination</dt><dd class="mt-1 text-slate-800">{{ $consultation->physical_examination ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Temperature</dt><dd class="mt-1 text-slate-800">{{ $consultation->temperature !== null ? number_format((float) $consultation->temperature, 1) : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pulse Rate</dt><dd class="mt-1 text-slate-800">{{ $consultation->pulse_rate ?? '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Respiratory Rate</dt><dd class="mt-1 text-slate-800">{{ $consultation->respiratory_rate ?? '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Blood Pressure</dt><dd class="mt-1 text-slate-800">{{ $consultation->systolic_bp !== null && $consultation->diastolic_bp !== null ? $consultation->systolic_bp.'/'.$consultation->diastolic_bp : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Weight</dt><dd class="mt-1 text-slate-800">{{ $consultation->weight !== null ? number_format((float) $consultation->weight, 2) : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Height</dt><dd class="mt-1 text-slate-800">{{ $consultation->height !== null ? number_format((float) $consultation->height, 2) : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">BMI</dt><dd class="mt-1 text-slate-800">{{ $consultation->calculated_bmi !== null ? number_format($consultation->calculated_bmi, 2) : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Oxygen Saturation</dt><dd class="mt-1 text-slate-800">{{ $consultation->oxygen_saturation !== null ? number_format((float) $consultation->oxygen_saturation, 2).'%' : '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Assessment</dt><dd class="mt-1 text-slate-800">{{ $consultation->assessment ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Treatment Plan</dt><dd class="mt-1 text-slate-800">{{ $consultation->treatment_plan ?: '—' }}</dd></div>
                    <div class="md:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Diagnoses</dt>
                        <dd class="mt-1 space-y-2 text-slate-800">
                            @forelse ($consultation->diagnoses as $diagnosis)
                                <div class="rounded-lg border border-slate-200 bg-slate-50/60 px-3 py-2">
                                    <p class="font-semibold">
                                        {{ $diagnosis->diagnosis_name }}
                                        @if ($diagnosis->is_primary)
                                            <span class="ml-2 inline-flex rounded-full bg-[#E5F5F3] px-2 py-0.5 text-xs font-semibold text-[#117D73]">Primary</span>
                                        @endif
                                    </p>
                                    @if ($diagnosis->description)
                                        <p class="mt-1 text-sm text-slate-600">{{ $diagnosis->description }}</p>
                                    @endif
                                </div>
                            @empty
                                <p>—</p>
                            @endforelse
                        </dd>
                    </div>
                    <div class="md:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Doctor Notes</dt><dd class="mt-1 text-slate-800">{{ $consultation->doctor_notes ?: '—' }}</dd></div>
                </dl>
            @endif
        </section>
    </div>

    <section class="surface-card p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Prescription</h2>
                @if ($consultation->prescription)
                    <p class="mt-1 text-sm text-slate-500">A prescription has been issued for this consultation.</p>
                @elseif ($visitStatus === 'completed')
                    <p class="mt-1 text-sm text-slate-500">Create the prescription for this completed consultation.</p>
                @else
                    <p class="mt-1 text-sm text-slate-500">A prescription can be created after the consultation is completed.</p>
                @endif
            </div>

            @if ($consultation->prescription)
                @can('prescriptions.view')
                    <a href="{{ route('role.prescriptions.show', ['roleSlug' => request()->route('roleSlug'), 'prescription' => $consultation->prescription->id]) }}" class="btn-secondary inline-flex items-center gap-2">
                        <x-icon name="file-heart" class="h-4 w-4" /> View Prescription
                    </a>
                @endcan
            @else
                @can('create', [\App\Models\Prescription::class, $consultation])
                    <a href="{{ route('role.prescriptions.create', ['roleSlug' => request()->route('roleSlug'), 'consultation' => $consultation->id]) }}" class="btn-primary inline-flex items-center gap-2">
                        <x-icon name="plus" class="h-4 w-4" /> Create Prescription
                    </a>
                @endcan
            @endif
        </div>
    </section>
</div>

<script>
    function consultationDiagnoses(initialRows, initialPrimaryIndex, initialErrors) {
        let nextKey = 0;

        const makeRow = (row = {}) => ({
            key: nextKey++,
            diagnosis_name: String(row.diagnosis_name ?? ''),
            description: String(row.description ?? ''),
        });

        const rows = Array.isArray(initialRows) ? initialRows : [];
        const errors = initialErrors && typeof initialErrors === 'object' ? initialErrors : {};

        return {
            diagnoses: rows.map(makeRow),
            primaryIndex: Number.isInteger(initialPrimaryIndex) ? initialPrimaryIndex : null,
            errors,
            addDiagnosis() {
                this.diagnoses.push(makeRow());
            },
            removeDiagnosis(index) {
                this.diagnoses.splice(index, 1);

                if (this.primaryIndex === index) {
                    this.primaryIndex = null;
                } else if (this.primaryIndex !== null && this.primaryIndex > index) {
                    this.primaryIndex -= 1;
                }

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
