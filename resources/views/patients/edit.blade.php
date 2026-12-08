@extends('layouts.app')

@section('title', 'Edit Patient')
@section('description', 'Update patient information.')

@section('content')
@php($patient = $patient ?? ($data ?? null))
<div class="mx-auto max-w-5xl space-y-5">
    <div>
        <a href="{{ route('role.patients.show', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]) }}"
           class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-[#07345F]">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to patient
        </a>
    </div>

    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#117D73] text-white shadow-sm">
                <x-icon name="pencil" class="h-5 w-5" />
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Edit Patient</h1>
                <p class="mt-1 text-sm text-slate-600">Update the patient record and contact information.</p>
            </div>
        </div>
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
            <a href="{{ route('role.patients.show', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]) }}" class="btn-secondary">Cancel</a>
            <x-loading-button loading="Saving changes">Save Changes</x-loading-button>
        </div>
    </form>
</div>
@endsection
