@extends('layouts.app')

@section('title', 'Role Management')
@section('description', 'Manage hospital roles and their permissions.')

@section('content')
<section aria-labelledby="roles-heading">

    {{-- Page Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="roles-heading" class="text-lg font-semibold tracking-tight text-slate-900">
                Role Management
            </h2>
            <p class="mt-1 text-sm text-slate-500">
                Manage hospital roles and control their access permissions.
            </p>
        </div>

        @can('create', \App\Models\Role::class)
            <a href="{{ route('role.roles.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                Create Role
            </a>
        @endcan
    </div>

    {{-- Search and Filter --}}
    <form
        method="GET"
        action="{{ route('role.roles.index', ['roleSlug' => request()->route('roleSlug')]) }}"
        class="surface-card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:items-center"
    >
        <div class="relative min-w-0 flex-1">
            <x-icon
                name="search"
                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
            />

            <input
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                class="input-control pl-9"
                placeholder="Search roles or permissions..."
                aria-label="Search roles"
            >
        </div>

        <input
            type="hidden"
            name="sort"
            value="{{ $filters['sort'] ?? 'name' }}"
        >

        <input
            type="hidden"
            name="direction"
            value="{{ $filters['direction'] ?? 'asc' }}"
        >

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary">
                <x-icon name="filter" class="h-4 w-4" />
                Apply Filters
            </button>

            <a href="{{ route('role.roles.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">
                Clear Filters
            </a>
        </div>
    </form>

    {{-- Role Results --}}
    <div id="roles-results">
        @include('roles.partials.results')
    </div>

</section>
@endsection