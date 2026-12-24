@extends('layouts.app')

@section('title', 'Create Patient')
@section('description', 'Create a patient record without a linked User account.')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <div class="flex justify-end">
        <a href="{{ route('role.patients.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to patients
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Please review the highlighted fields and try again.
        </div>
    @endif

    <form
        action="{{ route('role.patients.store', ['roleSlug' => request()->route('roleSlug')]) }}"
        method="POST"
        class="space-y-5"
        x-data="{ submitting: false }"
        @submit="submitting = true"
    >
        @include('patients._form')

        <div class="flex justify-end gap-3">
            <a href="{{ route('role.patients.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Cancel</a>
            <x-loading-button loading="Creating patient">Create Patient</x-loading-button>
        </div>
    </form>
</div>
@endsection
