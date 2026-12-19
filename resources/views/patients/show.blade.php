@extends('layouts.app')

@section('title', 'Patient Details')
@section('description', 'View patient personal, contact, and emergency information.')

@section('content')
@php($patient = $patient ?? ($data ?? null))
@php($isReceptionistView = strtolower((string) request()->route('roleSlug')) === 'receptionist')

<div class="mx-auto max-w-5xl space-y-5">
    <x-crud.page-heading
        title="Patient Details"
        description="View patient personal, contact, address, and emergency information."
        :back-url="$isReceptionistView ? null : route('role.patients.index', ['roleSlug' => request()->route('roleSlug')])"
        back-label="Back to Patients"
    >
        @if ($isReceptionistView)
            <a href="{{ route('role.patients.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">
                <x-icon name="arrow-left" class="h-4 w-4" /> Back to Patients
            </a>
        @endif
    </x-crud.page-heading>

    <x-crud.panel>
        <div class="flex items-center gap-4 border-b border-slate-100 pb-5">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[linear-gradient(135deg,#dff5f3,#dbeafe)] text-lg font-bold text-[#117D73]">
                {{ strtoupper(substr(trim($patient->full_name ?: 'P'), 0, 1)) }}
            </span>
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ $patient->full_name }}</h2>
                <p class="mt-1 font-mono text-sm text-slate-500">{{ $patient->patient_code }}</p>
            </div>
            @can('view', [\App\Models\PatientMedicalRecord::class, $patient])
                <a href="{{ route('role.medical-records.show', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]) }}" class="btn-secondary ml-auto">
                    <x-icon name="file-heart" class="mr-2 h-4 w-4" />Medical Record
                </a>
            @endcan
        </div>

        <div class="grid gap-6 pt-5 sm:grid-cols-2">
            <section>
                <h3 class="text-sm font-semibold text-slate-900">Personal Information</h3>
                <dl class="mt-4 space-y-4">
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Date of Birth</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->date_of_birth?->format('M d, Y') ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Gender</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->genderOption?->label ?: $patient->genderOption?->value ?: '—' }}</dd></div>
                </dl>
            </section>

            <section>
                <h3 class="text-sm font-semibold text-slate-900">Contact Information</h3>
                <dl class="mt-4 space-y-4">
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Phone</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->phone ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Email</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->email ?: '—' }}</dd></div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-slate-400">Residential Address</dt>
                        <dd class="mt-1 text-sm leading-6 text-slate-700">
                            @if ($patient->residentialAddress)
                                {{ collect([
                                    $patient->residentialAddress->address_line_1,
                                    $patient->residentialAddress->address_line_2,
                                    $patient->residentialAddress->building_name,
                                    $patient->residentialAddress->unit_number,
                                    $patient->residentialAddress->landmark,
                                ])->filter()->join(', ') ?: 'Address #' . $patient->residentialAddress->id }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="sm:col-span-2 border-t border-slate-100 pt-5">
                <h3 class="text-sm font-semibold text-slate-900">Emergency Contact</h3>
                <dl class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Name</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->emergency_contact_name ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Phone</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->emergency_contact_phone ?: '—' }}</dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Relationship</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->emergency_contact_relationship ?: '—' }}</dd></div>
                </dl>
            </section>
        </div>
    </x-crud.panel>
</div>
@endsection
