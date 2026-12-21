@extends('layouts.app')

@section('title', 'Edit Department')
@section('description', 'Update department information and status.')

@section('content')
<div class="mx-auto max-w-3xl">
    <x-crud.page-heading
        title="Edit department"
        description="Update department information and status."
        :back-url="route('role.departments.index', ['roleSlug' => request()->route('roleSlug')])"
        back-label="Back to Departments"
    />
    <x-crud.panel>
        @php($department = $department ?? ($data ?? null))

        {{-- Form --}}
        <form method="POST"
              action="{{ route('role.departments.update', ['roleSlug' => request()->route('roleSlug'), 'department' => $department->id]) }}"
              class="space-y-6">
            @csrf
            @method('PUT')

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
                        value="{{ old('department_code', $department->department_code) }}"
                        class="input-control bg-slate-50"
                        maxlength="50"
                        readonly
                        aria-readonly="true"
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
                        value="{{ old('name', $department->name) }}"
                        class="input-control"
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
                        value="{{ old('phone', $department->phone) }}"
                        class="input-control"
                        placeholder="e.g. +95 1 234 5678"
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
                        value="{{ old('location', $department->location) }}"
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
                                @selected(old('status_option_id', $department->status_option_id) == $option->id)>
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
                    >{{ old('description', $department->description) }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            {{-- Actions --}}
            <x-crud.form-actions
                :cancel-url="route('role.departments.index', ['roleSlug' => request()->route('roleSlug')])"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
