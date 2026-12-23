@extends('layouts.app')

@section('title', 'Add New Staff')
@section('description', 'Create a staff account and assign department and role information.')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-[#117D73]">Staff Management</p>
            <h1 class="mt-1 text-xl font-bold text-slate-900">Add New Staff</h1>
            <p class="mt-1 text-sm text-slate-500">Create a staff account and assign department and role information.</p>
        </div>
        <a href="{{ route('role.staff.index', ['roleSlug' => request()->route('roleSlug')]) }}"
           class="btn-secondary inline-flex shrink-0 items-center gap-2">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Staff
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Please review the highlighted fields and try again.
        </div>
    @endif

    <form action="{{ route('role.staff.store', ['roleSlug' => request()->route('roleSlug')]) }}"
          method="POST" class="space-y-5" x-data="{ submitting: false }" @submit="submitting = true">
        @include('staff._form')

        <div class="flex justify-end gap-3">
            <a href="{{ route('role.staff.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Cancel</a>
            <x-loading-button loading="Creating staff">Create Staff</x-loading-button>
        </div>
    </form>
</div>
@endsection
