@extends('layouts.app')

@section('title', 'Vital Signs')
@section('description', 'Record and review patient vital signs.')

@section('content')
@php
    $visitStatus = $patientVisit->statusOption?->key;
    $bmi = $consultation?->calculated_bmi;
    $vitalFields = [
        'systolic_bp' => ['Systolic BP (mmHg)', 'number', '1', '0', '65535'],
        'diastolic_bp' => ['Diastolic BP (mmHg)', 'number', '1', '0', '65535'],
        'pulse_rate' => ['Heart Rate (bpm)', 'number', '1', '0', '65535'],
        'temperature' => ['Temperature (°C)', 'number', '0.1', '0', '999.9'],
        'respiratory_rate' => ['Respiratory Rate (/min)', 'number', '1', '0', '65535'],
        'oxygen_saturation' => ['SpO₂ (%)', 'number', '0.01', '0', '100'],
        'weight' => ['Weight (kg)', 'number', '0.01', '0', '9999.99'],
        'height' => ['Height (cm)', 'number', '0.01', '0', '999.99'],
    ];
@endphp

<div class="mx-auto max-w-5xl space-y-6">
    <section class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}" class="text-sm font-semibold text-[#117D73]">← Back to Dashboard</a>
        <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Patient Visit · Queue {{ $patientVisit->queue_number ?: '—' }}</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900">{{ $patientVisit->patient?->full_name ?: 'Unknown Patient' }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $patientVisit->patient?->patient_code ?: '—' }} · {{ $patientVisit->doctorProfile?->staff?->name ?: $patientVisit->doctorProfile?->staff?->full_name ?: 'Unassigned doctor' }}</p>
            </div>
            <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700">{{ $patientVisit->statusOption?->label ?: ucwords(str_replace('_', ' ', (string) $visitStatus)) }}</span>
        </div>
    </section>

    <section class="surface-card p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Vital Signs</h2>
                <p class="mt-1 text-sm text-slate-500">Enter weight in kilograms and height in centimeters. BMI is calculated automatically.</p>
            </div>
            @if ($consultation?->vitals_recorded_at)
                <p class="text-right text-xs text-slate-500">Last recorded by <span class="font-semibold text-slate-700">{{ $consultation->vitalsRecorder?->name ?: $consultation->vitalsRecorder?->full_name ?: 'Unknown user' }}</span><br>{{ $consultation->vitals_recorded_at->format('M j, Y g:i A') }}</p>
            @endif
        </div>

        @if ($canUpdateVitals)
            <form method="POST" action="{{ route('role.patient-visits.vitals.update', ['roleSlug' => request()->route('roleSlug'), 'patientVisit' => $patientVisit->id]) }}" class="mt-6 space-y-6">
                @csrf
                @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($vitalFields as $field => [$label, $type, $step, $min, $max])
                        <div>
                            <label for="{{ $field }}" class="field-label">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" step="{{ $step }}" min="{{ $min }}" max="{{ $max }}" value="{{ old($field, $consultation?->{$field}) }}" class="input-control" @if (in_array($field, ['weight', 'height'], true)) data-bmi-input @endif>
                            <x-input-error :messages="$errors->get($field)" />
                        </div>
                    @endforeach
                    <div>
                        <label for="bmi_preview" class="field-label">BMI (kg/m²)</label>
                        <input id="bmi_preview" type="text" value="{{ $bmi !== null ? number_format((float) $bmi, 2) : '' }}" class="input-control bg-slate-50" readonly>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('role.patient-visits.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Return to Queue</a>
                    <button type="submit" class="btn-primary">Save Vital Signs</button>
                </div>
            </form>
        @else
            <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($vitalFields as $field => [$label])
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 font-semibold text-slate-800">{{ $consultation?->{$field} ?? '—' }}{{ $field === 'oxygen_saturation' ? '%' : '' }}</dd>
                    </div>
                @endforeach
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">BMI (kg/m²)</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $bmi !== null ? number_format((float) $bmi, 2) : '—' }}</dd>
                </div>
            </dl>
            <div class="mt-6"><a href="{{ route('role.patient-visits.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Return to Queue</a></div>
        @endif
    </section>
</div>

<script>
    (() => {
        const weight = document.getElementById('weight');
        const height = document.getElementById('height');
        const bmi = document.getElementById('bmi_preview');
        if (!weight || !height || !bmi) return;
        const updateBmi = () => {
            const kg = Number(weight.value);
            const cm = Number(height.value);
            bmi.value = kg > 0 && cm > 0 ? (kg / ((cm / 100) ** 2)).toFixed(2) : '';
        };
        weight.addEventListener('input', updateBmi);
        height.addEventListener('input', updateBmi);
        updateBmi();
    })();
</script>
@endsection
