@extends('layouts.app')

@section('title', 'Create Medicine')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <x-crud.page-heading title="Create Medicine" description="Add a medicine to the hospital catalog." :back-url="route('role.medicines.index', ['roleSlug' => request()->route('roleSlug')])" back-label="Back to Medicines" />

    <x-crud.panel>
        <form method="POST" action="{{ route('role.medicines.store', ['roleSlug' => request()->route('roleSlug')]) }}" class="space-y-6">
            @csrf
            @include('medicines._form')

            <div class="flex justify-end gap-3">
                <a href="{{ route('role.medicines.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Create Medicine</button>
            </div>
        </form>
    </x-crud.panel>
</div>
@endsection
