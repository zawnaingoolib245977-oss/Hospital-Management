
@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">
                Create Department
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Add a new department to the hospital.
            </p>
        </div>

        <a href="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
           class="btn-secondary inline-flex shrink-0 items-center gap-2">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Departments
        </a>
    </div>

    {{-- Form --}}
    <div class="surface-card p-6">
        <form method="POST"
              action="{{ route('role.departments.store', ['roleSlug' => request()->route('roleSlug')]) }}"
              class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                {{-- Department Name --}}
                <div>
                    <label for="name" class="mb-2 block text-sm font-medium text-slate-700">
                        Department Name <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        class="input-control"
                        placeholder="e.g. Cardiology"
                        maxlength="255"
                        required
                    >
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="md:col-span-2">
                    <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                        Description
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                        class="input-control"
                        placeholder="Enter a brief description of this department..."
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- Actions --}}
            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                   class="btn-secondary">
                    Cancel
                </a>

                <button type="submit" class="btn-primary inline-flex items-center gap-2">
                    <x-icon name="check" class="h-4 w-4" />
                    Create Department
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
