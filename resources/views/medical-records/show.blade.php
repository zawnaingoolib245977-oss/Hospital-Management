@extends('layouts.app')

@section('title', 'Medical Record')
@section('description', 'Longitudinal medical information and encounter history.')

@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <x-crud.page-heading
        title="Medical Record"
        :description="$patient->full_name . ' · ' . $patient->patient_code"
        :back-url="route('role.patients.show', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id])"
        back-label="Back to Patient"
        :action-url="$medicalRecord && $canUpdateRecord ? route('role.medical-records.edit', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]) : (!$medicalRecord && $canCreateRecord ? route('role.medical-records.create', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]) : null)"
        :action-label="$medicalRecord ? 'Edit Record' : 'Create Record'"
        action-icon="pencil"
    />

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif

    <section class="surface-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">Longitudinal Health Information</h2>
                <p class="mt-1 text-sm text-slate-500">Personal medical information maintained for this patient.</p>
            </div>
            @if ($medicalRecord)
                <span class="rounded-full bg-teal-50 px-3 py-1 font-mono text-xs font-semibold text-teal-800">{{ $medicalRecord->record_number }}</span>
            @endif
        </div>
        <div class="grid gap-5 p-6 sm:grid-cols-2">
            <div><p class="field-label">Blood Group</p><p class="mt-1 text-sm text-slate-700">{{ $medicalRecord?->bloodGroupOption?->label ?: $medicalRecord?->bloodGroupOption?->value ?: 'Not recorded' }}</p></div>
            @foreach (['allergies' => 'Allergies', 'chronic_conditions' => 'Chronic Conditions', 'past_medical_history' => 'Past Medical History', 'family_medical_history' => 'Family Medical History', 'notes' => 'Additional Notes'] as $field => $label)
                <div class="{{ in_array($field, ['past_medical_history', 'family_medical_history', 'notes'], true) ? 'sm:col-span-2' : '' }}">
                    <p class="field-label">{{ $label }}</p>
                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $medicalRecord?->{$field} ?: 'Not recorded' }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="space-y-4">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Medical History</h2>
            <p class="mt-1 text-sm text-slate-500">Consultations, diagnoses, prescriptions, and vital signs from existing visits.</p>
        </div>
        @forelse ($history as $visit)
            @php($consultation = $visit->consultation)
            <article class="surface-card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-teal-700">{{ ($consultation?->consulted_at ?? $visit->visit_date)?->format('M d, Y · g:i A') ?? 'Date not recorded' }}</p>
                        <h3 class="mt-1 font-mono text-sm font-bold text-slate-900">{{ $consultation->consultation_code }}</h3>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $visit->doctorProfile?->staff?->name ?: 'Doctor not recorded' }}</span>
                </div>
                <div class="grid gap-5 pt-4 sm:grid-cols-2">
                    <div class="space-y-3">
                        <div><p class="field-label">Chief Complaint</p><p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $consultation->chief_complaint ?: '—' }}</p></div>
                        <div><p class="field-label">Assessment</p><p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $consultation->assessment ?: '—' }}</p></div>
                        <div><p class="field-label">Treatment Plan</p><p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $consultation->treatment_plan ?: '—' }}</p></div>
                    </div>
                    <div class="space-y-3">
                        <div>
                            <p class="field-label">Diagnoses</p>
                            @forelse ($consultation->diagnoses as $diagnosis)
                                <p class="mt-1 text-sm text-slate-700">{{ $diagnosis->diagnosis_name }}{{ $diagnosis->is_primary ? ' · Primary' : '' }}@if($diagnosis->description) — {{ $diagnosis->description }}@endif</p>
                            @empty <p class="mt-1 text-sm text-slate-500">No diagnoses recorded.</p> @endforelse
                        </div>
                        <div>
                            <p class="field-label">Vital Signs</p>
                            <p class="mt-1 text-sm leading-6 text-slate-700">Temp {{ $consultation->temperature ?? '—' }} ° · Pulse {{ $consultation->pulse_rate ?? '—' }} · Resp {{ $consultation->respiratory_rate ?? '—' }} · BP {{ $consultation->systolic_bp ?? '—' }}/{{ $consultation->diastolic_bp ?? '—' }} · SpO₂ {{ $consultation->oxygen_saturation ?? '—' }}% · Weight {{ $consultation->weight ?? '—' }} kg · Height {{ $consultation->height ?? '—' }} cm · BMI {{ $consultation->calculated_bmi ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="field-label">Prescription</p>
                            @if ($consultation->prescription)
                                <p class="mt-1 text-sm text-slate-700">{{ $consultation->prescription->prescription_code }} · {{ $consultation->prescription->prescribed_at?->format('M d, Y') }}</p>
                                @foreach ($consultation->prescription->items as $item)
                                    <p class="mt-1 text-sm text-slate-600">{{ $item->medicine?->medicine_name ?: 'Medicine' }} · {{ $item->dosage }} {{ $item->frequency ? '· '.$item->frequency : '' }}</p>
                                @endforeach
                            @else <p class="mt-1 text-sm text-slate-500">No prescription recorded.</p> @endif
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="surface-card border-dashed p-8 text-center text-sm text-slate-500">No consultation history is recorded for this patient.</div>
        @endforelse
    </section>
</div>
@endsection
