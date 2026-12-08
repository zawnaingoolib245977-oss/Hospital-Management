@extends('layouts.app')

@section('title', 'Create Doctor')
@section('description', 'Add a doctor profile to the hospital system.')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-crud.page-heading title="Create Doctor" description="Add a reusable doctor profile and professional information." :back-url="route('role.doctors.index', ['roleSlug' => request()->route('roleSlug')])" back-label="Back to Doctors" />
    <x-crud.panel>
        <form action="{{ route('role.doctors.store', ['roleSlug' => request()->route('roleSlug')]) }}" method="POST" class="space-y-5">
            @csrf
            @include('doctors._form', ['isCreate' => true])
            <x-crud.form-actions :cancel-url="route('role.doctors.index', ['roleSlug' => request()->route('roleSlug')])" submit-label="Create Doctor" loading-label="Creating Doctor" />
        </form>
    </x-crud.panel>
</div>
@endsection
