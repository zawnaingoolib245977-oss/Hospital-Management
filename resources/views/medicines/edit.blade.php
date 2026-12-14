@extends('layouts.app')

@section('title', 'Edit Medicine')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <x-crud.page-heading title="Edit Medicine" description="Update medicine catalog information." :back-url="route('role.medicines.show', ['roleSlug' => request()->route('roleSlug'), 'medicine' => $medicine->id])" back-label="Back to Medicine" />

    <x-crud.panel>
        <form method="POST" action="{{ route('role.medicines.update', ['roleSlug' => request()->route('roleSlug'), 'medicine' => $medicine->id]) }}" class="space-y-6">
            @csrf
            @method('PUT')
            @include('medicines._form')

            <div class="flex justify-end gap-3">
                <a href="{{ route('role.medicines.show', ['roleSlug' => request()->route('roleSlug'), 'medicine' => $medicine->id]) }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </x-crud.panel>
</div>
@endsection
