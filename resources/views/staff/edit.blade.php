@extends('layouts.app')

@section('title', 'Edit Staff')
@section('description', 'Update staff role and employment information.')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <a href="{{ route('role.staff.index', ['roleSlug' => request()->route('roleSlug')]) }}"
       class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-[#07345F]">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to staff
    </a>

    <form action="{{ route('role.staff.update', ['roleSlug' => request()->route('roleSlug'), 'staff' => $staff->id]) }}"
          method="POST" class="space-y-5">
        @csrf
        @method('PUT')
        @include('staff._form')

        <div class="flex justify-end gap-3">
            <a href="{{ route('role.staff.show', ['roleSlug' => request()->route('roleSlug'), 'staff' => $staff->id]) }}" class="btn-secondary">Cancel</a>
            <x-loading-button loading="Saving staff">Save Changes</x-loading-button>
        </div>
    </form>
</div>
@endsection
