
@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div>
        <a href="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-[#07345F]">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Departments
        </a>

        <h1 class="mt-4 text-xl font-bold tracking-tight text-slate-900">
            Create Department
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            Add a new department to the hospital.
        </p>
    </div>

    {{-- Form --}}
    <div class="surface-card p-6">
        <form method="POST"
              action="{{ route('role.departments.store', ['roleSlug' => request()->route('roleSlug')]) }}"
              class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                {{-- Department Code --}}
                <div>
                    <label for="department_code" class="mb-2 block text-sm font-medium text-slate-700">
                        Department Code <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="department_code"
                        type="text"
                        name="department_code"
                        value="{{ old('department_code') }}"
                        class="input-control"
                        placeholder="e.g. DEPT-001"
                        maxlength="50"
                        required
                    >
                    @error('department_code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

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

                {{-- Phone --}}
                <div>
                    <label for="phone" class="mb-2 block text-sm font-medium text-slate-700">
                        Contact Phone
                    </label>
                    <input
                        id="phone"
                        type="text"
                        name="phone"
                        value="{{ old('phone') }}"
                        class="input-control"
                        placeholder="Enter department phone number"
                        maxlength="30"
                    >
                    @error('phone')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Location --}}
                <div>
                    <label for="location" class="mb-2 block text-sm font-medium text-slate-700">
                        Location
                    </label>
                    <input
                        id="location"
                        type="text"
                        name="location"
                        value="{{ old('location') }}"
                        class="input-control"
                        placeholder="e.g. Block A, 2nd Floor"
                        maxlength="255"
                    >
                    @error('location')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Status --}}
                <div class="md:col-span-2">
                    <label for="status_option_id" class="mb-2 block text-sm font-medium text-slate-700">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="status_option_id"
                        name="status_option_id"
                        class="input-control"
                        required
                    >
                        <option value="">Select department status</option>
                        @foreach ($statusOptions as $option)
                            <option value="{{ $option->id }}"
                                @selected(old('status_option_id') == $option->id)>
                                {{ $option->label ?: $option->value }}
                            </option>
                        @endforeach
                    </select>
                    @error('status_option_id')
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
