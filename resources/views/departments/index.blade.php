@extends('layouts.app')

@section('title', 'Department Management')
@section('description', 'Manage hospital departments, status, and assigned staff.')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex items-start gap-3">
            <div class="mt-0.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#07345F]/10 text-[#07345F]">
                <x-icon name="building-2" class="h-5 w-5" />
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#117D73]">ZENVORA Administration</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#07345F]">Department Management</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Manage hospital departments, contact details, locations, and availability.
                </p>
            </div>
        </div>

        @can('departments.manage')
            <a href="{{ route('role.departments.create', ['roleSlug' => request()->route('roleSlug')]) }}"
               class="btn-primary inline-flex w-full items-center justify-center gap-2 sm:w-auto">
                <x-icon name="plus" class="h-4 w-4" />
                Add Department
            </a>
        @endcan
    </div>

    {{-- Statistics --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="surface-card relative overflow-hidden p-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-slate-500">Total Departments</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-[#07345F]">{{ $totalDepartments }}</p>
                    <p class="mt-1 text-xs text-slate-400">All registered departments</p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#07345F]/10 text-[#07345F]">
                    <x-icon name="building-2" class="h-5 w-5" />
                </div>
            </div>
            <span class="absolute inset-x-0 bottom-0 h-1 bg-[#07345F]"></span>
        </div>

        <div class="surface-card relative overflow-hidden p-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-slate-500">Active Departments</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-emerald-700">{{ $activeDepartments }}</p>
                    <p class="mt-1 text-xs text-slate-400">Currently operational</p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <x-icon name="check-circle" class="h-5 w-5" />
                </div>
            </div>
            <span class="absolute inset-x-0 bottom-0 h-1 bg-emerald-500"></span>
        </div>

        <div class="surface-card relative overflow-hidden p-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-slate-500">Inactive Departments</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-700">{{ $inactiveDepartments }}</p>
                    <p class="mt-1 text-xs text-slate-400">Not currently active</p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                    <x-icon name="pause-circle" class="h-5 w-5" />
                </div>
            </div>
            <span class="absolute inset-x-0 bottom-0 h-1 bg-slate-300"></span>
        </div>

        <div class="surface-card relative overflow-hidden p-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-slate-500">Pending Departments</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-amber-700">{{ $pendingDepartments }}</p>
                    <p class="mt-1 text-xs text-slate-400">Awaiting activation or setup</p>
                </div>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <x-icon name="clock" class="h-5 w-5" />
                </div>
            </div>
            <span class="absolute inset-x-0 bottom-0 h-1 bg-amber-400"></span>
        </div>
    </div>

    {{-- Search and Filter --}}
    <div class="surface-card overflow-hidden">
        <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-4">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#07345F]">Search &amp; Filter</h2>
                    <p class="text-xs text-slate-500">Find departments by code, name, phone, location, or status.</p>
                </div>
                @if (request('search') || request('status'))
                    <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-[#E5F5F3] px-3 py-1 text-xs font-medium text-[#117D73]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#117D73]"></span>
                        Filters applied
                    </span>
                @endif
            </div>
        </div>

        <form method="GET"
              action="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
              class="p-5">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-6">
                    <label for="department-search" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Search
                    </label>
                    <div class="relative">
                        <x-icon name="search"
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input
                            id="department-search"
                            type="search"
                            name="search"
                            value="{{ request('search') }}"
                            class="input-control pl-9"
                            placeholder="Search by code, name, phone, or location..."
                            aria-label="Search departments"
                        >
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label for="department-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Status
                    </label>
                    <select id="department-status" name="status" class="input-control">
                        <option value="">All Statuses</option>
                        @foreach ($statusOptions as $option)
                            <option value="{{ $option->id }}"
                                @selected((string) request('status') === (string) $option->id)>
                                {{ $option->label ?: $option->value }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row lg:col-span-3">
                    <button type="submit" class="btn-primary inline-flex w-full items-center justify-center gap-2">
                        <x-icon name="filter" class="h-4 w-4" />
                        Apply
                    </button>

                    <a href="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                       class="btn-secondary inline-flex w-full items-center justify-center gap-2">
                        <x-icon name="x" class="h-4 w-4" />
                        Clear
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Department Results --}}
    <div class="surface-card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-[#07345F]">Department List</h2>
                <p class="text-xs text-slate-500">
                    Showing {{ $departments->firstItem() ?? 0 }} to {{ $departments->lastItem() ?? 0 }} of {{ $departments->total() }} departments
                </p>
            </div>
            @if (request('search') || request('status'))
                <a href="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-medium text-[#117D73] hover:text-[#07345F]">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                    Reset filters
                </a>
            @endif
        </div>

        @if ($departments->count())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/80">
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Department Code</th>
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Department Name</th>
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Location</th>
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Phone</th>
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Staff Count</th>
                            <th class="px-5 py-4 text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                            <th class="px-5 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($departments as $department)
                            @php
                                $statusKey = strtolower((string) ($department->statusOption?->key ?? ''));
                                $statusLabel = $department->statusOption?->label ?? 'Unknown';
                            @endphp

                            <tr class="transition-colors hover:bg-[#F7FBFC]">
                                <td class="px-5 py-4 align-middle">
                                    <span class="inline-flex rounded-md bg-[#07345F]/5 px-2.5 py-1 font-mono text-xs font-semibold text-[#07345F]">
                                        {{ $department->department_code }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 align-middle">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-800">{{ $department->name }}</p>
                                        @if (!empty($department->description))
                                            <p class="mt-1 max-w-xs truncate text-xs text-slate-500" title="{{ $department->description }}">
                                                {{ $department->description }}
                                            </p>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-middle text-sm text-slate-600">
                                    <div class="flex min-w-[160px] items-start gap-2">
                                        <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                                        <span>{{ $department->location ?: '—' }}</span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-middle text-sm text-slate-600">
                                    <div class="flex min-w-[140px] items-center gap-2">
                                        <x-icon name="phone" class="h-4 w-4 shrink-0 text-slate-400" />
                                        <span>{{ $department->phone ?: '—' }}</span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-middle">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        <x-icon name="users" class="h-3.5 w-3.5 text-[#117D73]" />
                                        {{ $department->staff_count }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 align-middle">
                                    @if ($statusKey === 'active')
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                            {{ $statusLabel }}
                                        </span>
                                    @elseif ($statusKey === 'pending')
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            {{ $statusLabel }}
                                        </span>
                                    @elseif ($statusKey === 'inactive')
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                            {{ $statusLabel }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-600">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                            {{ $statusLabel }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 align-middle">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('role.departments.show', ['roleSlug' => request()->route('roleSlug'), 'department' => $department->id]) }}"
                                           class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-transparent text-slate-500 transition hover:border-slate-200 hover:bg-slate-100 hover:text-[#07345F]"
                                           title="View department"
                                           aria-label="View {{ $department->name }}">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>

                                        @can('departments.manage')
                                            <a href="{{ route('role.departments.edit', ['roleSlug' => request()->route('roleSlug'), 'department' => $department->id]) }}"
                                               class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-transparent text-slate-500 transition hover:border-[#117D73]/20 hover:bg-[#E5F5F3] hover:text-[#117D73]"
                                               title="Edit department"
                                               aria-label="Edit {{ $department->name }}">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>

                                            @if ($statusKey === 'active')
                                                <x-crud.confirm-action-button
                                                    :action="route('role.departments.deactivate', ['roleSlug' => request()->route('roleSlug'), 'department' => $department->id])"
                                                    method="PATCH"
                                                    title="Deactivate department?"
                                                    :message="'Deactivate ' . $department->name . '? It will be hidden from public selection and cannot be assigned to new appointments, but existing records will be preserved.'"
                                                    confirm-text="Deactivate"
                                                    icon="pause-circle"
                                                    :aria-label="'Deactivate ' . $department->name"
                                                    button-class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-transparent text-slate-500 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-700"
                                                    confirm-button-class="bg-amber-600 hover:bg-amber-700 focus:ring-amber-500 w-full justify-center sm:w-auto"
                                                />
                                            @else
                                                <x-crud.confirm-action-button
                                                    :action="route('role.departments.reactivate', ['roleSlug' => request()->route('roleSlug'), 'department' => $department->id])"
                                                    method="PATCH"
                                                    title="Reactivate department?"
                                                    :message="'Reactivate ' . $department->name . '? It will become available for selection again.'"
                                                    confirm-text="Reactivate"
                                                    icon="check-circle"
                                                    :aria-label="'Reactivate ' . $department->name"
                                                    button-class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-transparent text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700"
                                                    confirm-button-class="bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500 w-full justify-center sm:w-auto"
                                                />
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-4">
                {{ $departments->links() }}
            </div>
        @else
            <div class="px-6 py-14 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#07345F]/5 text-[#07345F]">
                    <x-icon name="building-2" class="h-7 w-7" />
                </div>

                <h3 class="mt-4 text-base font-semibold text-[#07345F]">
                    No departments found
                </h3>

                <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                    @if (request('search') || request('status'))
                        No departments match your current search or status filter. Try adjusting or clearing the filters.
                    @else
                        There are no departments to display yet. Add a department to get started.
                    @endif
                </p>

                <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    @if (request('search') || request('status'))
                        <a href="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                           class="btn-secondary inline-flex items-center gap-2">
                            <x-icon name="x" class="h-4 w-4" />
                            Clear Filters
                        </a>
                    @endif

                    @can('departments.manage')
                        <a href="{{ route('role.departments.create', ['roleSlug' => request()->route('roleSlug')]) }}"
                           class="btn-primary inline-flex items-center gap-2">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add Department
                        </a>
                    @endcan
                </div>
            </div>
        @endif
    </div>

</div>
@endsection
