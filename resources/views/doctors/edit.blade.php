@extends('layouts.app')

@section('title', 'Edit Doctor')
@section('description', 'Update doctor professional information.')

@section('content')
@php($doctor = $doctor ?? ($data ?? null))
<div class="mx-auto max-w-3xl">
    <x-crud.page-heading title="Edit Doctor" description="Update the doctor profile and professional information." :back-url="route('role.doctors.index', ['roleSlug' => request()->route('roleSlug')])" back-label="Back to Doctors" />
    <x-crud.panel>
        <form action="{{ route('role.doctors.update', ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id]) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')
            @include('doctors._form', ['data' => $doctor])
            <x-crud.form-actions :cancel-url="route('role.doctors.index', ['roleSlug' => request()->route('roleSlug')])" submit-label="Save Changes" loading-label="Saving Changes" />
        </form>
    </x-crud.panel>
</div>
@endsection
