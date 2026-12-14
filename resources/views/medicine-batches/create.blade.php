@extends('layouts.app')

@section('title', 'Create Medicine Batch')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <x-crud.page-heading title="Create Medicine Batch" description="Add batch and expiry information for an existing medicine." :back-url="route('role.medicine-batches.index', ['roleSlug' => request()->route('roleSlug')])" back-label="Back to Batches" />

    <x-crud.panel>
        <form method="POST" action="{{ route('role.medicine-batches.store', ['roleSlug' => request()->route('roleSlug')]) }}" class="space-y-6">
            @csrf
            @include('medicine-batches._form')

            <div class="flex justify-end gap-3">
                <a href="{{ route('role.medicine-batches.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Create Batch</button>
            </div>
        </form>
    </x-crud.panel>
</div>
@endsection
