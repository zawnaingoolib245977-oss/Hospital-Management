@extends('layouts.app')

@section('title', 'Edit Patient')
@section('description', 'Update patient information.')

@section('content')
@php($patient = $patient ?? ($data ?? null))
@php($isReceptionistView = strtolower((string) request()->route('roleSlug')) === 'receptionist')
@php($patientBackUrl = $isReceptionistView
    ? route('role.patients.index', ['roleSlug' => request()->route('roleSlug')])
    : route('role.patients.show', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]))
<div class="mx-auto max-w-5xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-semibold tracking-tight text-slate-900">Edit Patient</h1>
            <p class="mt-1 text-sm text-slate-500">Update the patient record and contact information.</p>
        </div>
        <a href="{{ $patientBackUrl }}" class="btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" />
            {{ $isReceptionistView ? 'Back to Patients' : 'Back to Patient' }}
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Please review the highlighted fields and try again.
        </div>
    @endif

    <form
        action="{{ route('role.patients.update', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]) }}"
        method="POST"
        class="space-y-5"
        x-data="{ submitting: false }"
        @submit="submitting = true"
    >
        @method('PUT')
        @include('patients._form', ['patient' => $patient])

        <div class="flex justify-end gap-3">
            <a href="{{ $patientBackUrl }}" class="btn-secondary">Cancel</a>
            <x-loading-button loading="Saving changes">Save Changes</x-loading-button>
        </div>
    </form>
</div>
@endsection
