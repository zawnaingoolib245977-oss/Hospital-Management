@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">
                Department Management
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage hospital departments and their information.
            </p>
        </div>

        @can('departments.manage')
            <a href="{{ route('role.departments.create', ['roleSlug' => request()->route('roleSlug')]) }}"
               class="btn-primary inline-flex items-center gap-2">
                <x-icon name="plus" class="h-4 w-4" />
                Add Department
            </a>
        @endcan
    </div>

    {{-- Statistics --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="surface-card p-5">
            <p class="text-sm font-medium text-slate-500">Total Departments</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">
                {{ $totalDepartments }}
            </p>
        </div>

        <div class="surface-card p-5">
            <p class="text-sm font-medium text-slate-500">Active Departments</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">
                {{ $activeDepartments }}
            </p>
        </div>

        <div class="surface-card p-5">
            <p class="text-sm font-medium text-slate-500">Inactive Departments</p>
            <p class="mt-2 text-2xl font-bold text-slate-500">
                {{ $inactiveDepartments }}
            </p>
        </div>

        <div class="surface-card p-5">
            <p class="text-sm font-medium text-slate-500">Pending Departments</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">
                {{ $pendingDepartments }}
            </p>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Search and Filter --}}
    <form method="GET"
          action="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
          class="surface-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">

        <div class="relative min-w-0 flex-1">
            <x-icon name="search"
                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />

            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                class="input-control pl-9"
                placeholder="Search department code, name, phone or location..."
                aria-label="Search departments"
            >
        </div>

        <div class="w-full sm:w-48">
            <select name="status" class="input-control">
                <option value="">All Statuses</option>
                @foreach ($statusOptions as $option)
                    <option value="{{ $option->id }}"
                        @selected((string) request('status') === (string) $option->id)>
                        {{ $option->label ?: $option->value }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary inline-flex items-center gap-2">
                <x-icon name="filter" class="h-4 w-4" />
                Apply Filters
            </button>

            <a href="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
               class="btn-secondary">
                Clear Filters
            </a>
        </div>
    </form>

    {{-- Department Results --}}
    <div class="surface-card overflow-hidden">
        @if ($departments->count())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider">Department</th>
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider">Contact</th>
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider">Location</th>
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider">Staff</th>
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider">Status</th>
                            <th class="px-5 py-4 text-right text-xs font-semibold uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($departments as $department)
                            @php
                                $statusKey = $department->statusOption?->key;
                            @endphp

                            <tr class="transition hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800">
                                        {{ $department->name }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $department->department_code }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-sm text-slate-600">
                                    {{ $department->phone ?: '—' }}
                                </td>

                                <td class="px-5 py-4 text-sm text-slate-600">
                                    {{ $department->location ?: '—' }}
                                </td>

                                <td class="px-5 py-4 text-sm font-medium text-slate-700">
                                    {{ $department->staff_count }}
                                </td>

                                <td class="px-5 py-4">
                                    @if ($statusKey === 'active')
                                        <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                            {{ $department->statusOption?->label ?? 'Active' }}
                                        </span>
                                    @elseif ($statusKey === 'pending')
                                        <span class="inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                                            {{ $department->statusOption?->label ?? 'Pending' }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                            {{ $department->statusOption?->label ?? 'Unknown' }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('role.departments.show', ['roleSlug' => request()->route('roleSlug'), 'department' => $department->id]) }}"
                                           class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-[#07345F]"
                                           title="View department">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>

                                        @can('departments.manage')
                                            <a href="{{ route('role.departments.edit', ['roleSlug' => request()->route('roleSlug'), 'department' => $department->id]) }}"
                                               class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-[#117D73]"
                                               title="Edit department">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>

                                            <x-crud.delete-button
                                                :action="route('role.departments.destroy', ['roleSlug' => request()->route('roleSlug'), 'department' => $department->id])"
                                                title="Delete department?"
                                                :message="'Are you sure you want to delete ' . $department->name . '? This action cannot be undone.'"
                                                :aria-label="'Delete ' . $department->name"
                                            />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 px-5 py-4">
                {{ $departments->links() }}
            </div>
        @else
            <div class="px-6 py-14 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <x-icon name="building-2" class="h-6 w-6" />
                </div>

                <h3 class="mt-4 text-sm font-semibold text-slate-800">
                    No departments found
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    There are no departments matching your search criteria.
                </p>

                @can('departments.manage')
                    <a href="{{ route('role.departments.create', ['roleSlug' => request()->route('roleSlug')]) }}"
                       class="btn-primary mt-5 inline-flex items-center gap-2">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add Department
                    </a>
                @endcan
            </div>
        @endif
    </div>

</div>
@endsection
