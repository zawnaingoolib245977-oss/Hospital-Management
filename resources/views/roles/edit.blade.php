@extends('layouts.app')

@section('title', 'Edit Role')
@section('description', 'Update hospital role details and access permissions.')

@section('content')
<div class="mx-auto max-w-4xl">

    <x-crud.page-heading
        title="Edit Role"
        description="Update this hospital role and configure its access permissions."
        :back-url="route('role.roles.index', ['roleSlug' => request()->route('roleSlug')])"
        back-label="Back to Roles"
    />

    <form
        action="{{ route('role.roles.update', ['roleSlug' => request()->route('roleSlug'), 'role' => $role]) }}"
        method="POST"
        class="space-y-5"
        x-data="{ submitting: false }"
        @submit="submitting = true"
    >
        @csrf
        @method('PUT')

        {{-- Role Details --}}
        <x-crud.panel>
            <div>
                <h2 class="text-sm font-semibold text-slate-900">
                    Role Details
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Update the name of this hospital role.
                </p>
            </div>

            <div class="mt-5">
                <x-crud.field
                    name="name"
                    label="Role Name"
                    :value="old('name', $role->name)"
                    placeholder="e.g. Senior Doctor"
                    maxlength="255"
                    is-required
                    autofocus
                />
            </div>
        </x-crud.panel>

        {{-- Permissions --}}
        <x-crud.panel :padding="false">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">
                            Role Permissions
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Select the permissions members assigned to this role will receive.
                        </p>
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="btn-secondary min-h-9 px-3 text-xs"
                            @click="$el.closest('.surface-card').querySelectorAll('.permission-checkbox').forEach(input => { if (!input.disabled) input.checked = true })"
                        >
                            Select All
                        </button>

                        <button
                            type="button"
                            class="btn-secondary min-h-9 px-3 text-xs"
                            @click="$el.closest('.surface-card').querySelectorAll('.permission-checkbox').forEach(input => { if (!input.disabled) input.checked = false })"
                        >
                            Clear
                        </button>
                    </div>
                </div>

                {{-- Permission Search --}}
                <div class="relative mt-4">
                    <x-icon
                        name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                    />

                    <input
                        type="search"
                        x-data
                        x-on:input="$dispatch('permission-search', $event.target.value)"
                        class="input-control pl-9"
                        placeholder="Search permissions..."
                        aria-label="Search permissions"
                    >
                </div>
            </div>

            <div
                class="max-h-[32rem] space-y-6 overflow-y-auto p-5 sm:p-6"
                x-data="{ search: '' }"
                @permission-search.window="search = $event.detail.toLowerCase().trim()"
            >
                @php
                    $permissionGroups = $permissions->groupBy(
                        fn ($permission) => \Illuminate\Support\Str::headline(
                            \Illuminate\Support\Str::before($permission->name, '.')
                        )
                    );

                    $selectedPermissions = collect(
                        old('permissions', $role->permissions->modelKeys())
                    )->map(fn ($id) => (int) $id)->all();
                @endphp

                @forelse ($permissionGroups as $module => $group)
                    <fieldset
                        class="rounded-xl border border-slate-100 p-4"
                        x-show="$el.querySelectorAll('[data-permission]:not([hidden])').length > 0"
                    >
                        <legend class="px-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            {{ $module }}
                        </legend>

                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($group as $permission)
                                <label
                                    class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-100 p-3 transition hover:border-teal-200 hover:bg-teal-50/30"
                                    data-permission="{{ strtolower($permission->name) }}"
                                    x-show="!search || $el.dataset.permission.includes(search)"
                                    x-cloak
                                >
                                    <input
                                        type="checkbox"
                                        class="permission-checkbox mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                        name="permissions[]"
                                        value="{{ $permission->id }}"
                                        @checked(in_array($permission->id, $selectedPermissions, true))
                                    >

                                    <span class="min-w-0">
                                        <span class="block text-sm font-medium text-slate-700">
                                            {{ \Illuminate\Support\Str::headline(
                                                \Illuminate\Support\Str::after($permission->name, '.')
                                            ) }}
                                        </span>

                                        <span class="mt-0.5 block truncate text-xs text-slate-500">
                                            {{ $permission->name }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @empty
                    <x-crud.empty-state
                        icon="key-round"
                        title="No permissions available"
                        description="There are currently no permissions available for your account."
                    />
                @endforelse

                <x-input-error :messages="$errors->get('permissions')" />
                <x-input-error :messages="$errors->get('permissions.*')" />
            </div>
        </x-crud.panel>

        {{-- Form Actions --}}
        <x-crud.form-actions
            :cancel-url="route('role.roles.index', ['roleSlug' => request()->route('roleSlug')])"
            submit-label="Save Changes"
            loading-label="Saving Changes"
        />
    </form>
</div>
@endsection
