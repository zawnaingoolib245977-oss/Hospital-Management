@extends('layouts.app')

@section('title', 'Edit Medicine Batch')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <x-crud.page-heading title="Edit Medicine Batch" description="Update batch, pricing, and remaining quantity information." :back-url="route('role.medicine-batches.show', ['roleSlug' => request()->route('roleSlug'), 'batch' => $batch->id])" back-label="Back to Batch" />

    <x-crud.panel>
        <form method="POST" action="{{ route('role.medicine-batches.update', ['roleSlug' => request()->route('roleSlug'), 'batch' => $batch->id]) }}" class="space-y-6">
            @csrf
            @method('PUT')
            @include('medicine-batches._form')

            <div class="flex justify-end gap-3">
                <a href="{{ route('role.medicine-batches.show', ['roleSlug' => request()->route('roleSlug'), 'batch' => $batch->id]) }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </x-crud.panel>
</div>
@endsection
