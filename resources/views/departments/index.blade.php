
@extends('layouts.app')

@section('title', 'Department Management')
@section('description', 'Manage hospital departments, status, and assigned staff.')

@section('content')
<div class="relative isolate overflow-hidden rounded-3xl border border-[#E2ECF3] bg-gradient-to-br from-[#F3F8FD] via-[#F8FBFE] to-[#EFF8F6] p-4 shadow-sm sm:p-6">

    {{-- Organic Curves Background Decoration --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 overflow-hidden">

        {{-- Upper-right curves --}}
        <svg class="absolute -right-20 -top-24 h-[420px] w-[520px] opacity-80"
             viewBox="0 0 520 420"
             fill="none"
             preserveAspectRatio="xMidYMid slice">
            <path d="M520 0H250C290 65 250 115 315 165C380 215 455 190 465 270C475 330 445 370 480 420H520V0Z" fill="#DCEBFA"/>
            <path d="M520 0H350C385 70 340 125 390 165C440 205 490 210 495 275C500 335 480 380 505 420H520V0Z" fill="#DDF0EB" opacity="0.85"/>
            <path d="M520 0H440C465 75 420 120 455 175C490 230 510 260 510 320V420H520V0Z" fill="#EAF3FA"/>
        </svg>

        {{-- Lower-left curves --}}
        <svg class="absolute -bottom-28 -left-24 h-[350px] w-[470px] opacity-75"
             viewBox="0 0 470 350"
             fill="none"
             preserveAspectRatio="xMidYMid slice">
            <path d="M0 350V190C65 130 130 145 185 195C240 245 290 260 345 225C400 190 435 220 470 255V350H0Z" fill="#E0EDF9"/>
            <path d="M0 350V265C75 205 140 220 195 265C250 310 310 315 365 280C410 250 445 270 470 295V350H0Z" fill="#DDF0EB" opacity="0.85"/>
        </svg>

    </div>

    {{-- Main Content --}}
    <div class="relative z-10 space-y-4">

        {{-- Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#07345F]/10 text-[#07345F]">
                    <x-icon name="building-2" class="h-5 w-5" />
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
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">

            {{-- Total Departments --}}
            <div class="surface-card relative overflow-hidden p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">Total Departments</p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-[#07345F]">{{ $totalDepartments }}</p>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#07345F]/10 text-[#07345F]">
                        <x-icon name="building-2" class="h-[18px] w-[18px]" />
                    </div>
                </div>
                <span class="absolute inset-x-0 bottom-0 h-0.5 bg-[#07345F]"></span>
            </div>

            {{-- Active Departments --}}
            <div class="surface-card relative overflow-hidden p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">Active Departments</p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-emerald-700">{{ $activeDepartments }}</p>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <x-icon name="check-circle" class="h-[18px] w-[18px]" />
                    </div>
                </div>
                <span class="absolute inset-x-0 bottom-0 h-0.5 bg-emerald-500"></span>
            </div>

            {{-- Inactive Departments --}}
            <div class="surface-card relative overflow-hidden p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">Inactive Departments</p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-700">{{ $inactiveDepartments }}</p>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                        <x-icon name="pause-circle" class="h-[18px] w-[18px]" />
                    </div>
                </div>
                <span class="absolute inset-x-0 bottom-0 h-0.5 bg-slate-300"></span>
            </div>

            {{-- Total Doctors --}}
            <div class="surface-card relative overflow-hidden p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">Total Doctors</p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-violet-700">{{ $totalDoctors }}</p>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                        <x-icon name="stethoscope" class="h-[18px] w-[18px]" />
                    </div>
                </div>
                <span class="absolute inset-x-0 bottom-0 h-0.5 bg-violet-500"></span>
            </div>

        </div>

        {{-- Search and Filter --}}
        <div class="surface-card overflow-hidden">

            <form method="GET"
                  action="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                  class="p-5">

                @if (request('search') || request('status'))
                    <div class="mb-4 flex justify-end">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E5F5F3] px-3 py-1 text-xs font-medium text-[#117D73]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#117D73]"></span>
                            Filters applied
                        </span>
                    </div>
                @endif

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
            <h2 class="text-base font-semibold text-[#07345F]">Department List</h2>
            <p class="mt-0.5 text-sm text-slate-500">
                Showing {{ $departments->firstItem() ?? 0 }} to {{ $departments->lastItem() ?? 0 }} of {{ $departments->total() }} departments
            </p>
        </div>

        @if (request('search') || request('status'))
            <a href="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
               class="inline-flex items-center gap-1.5 text-sm font-medium text-[#117D73] hover:text-[#07345F]">
                <x-icon name="x" class="h-4 w-4" />
                Reset filters
            </a>
        @endif
    </div>

    @if ($departments->count())
        <div class="overflow-x-auto">
            <table class="w-full table-auto text-left">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80">
                        <th class="w-[17%] whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-600">
                            Department Code
                        </th>
                        <th class="w-[23%] px-5 py-4 text-sm font-semibold text-slate-600">
                            Department Name
                        </th>
                        <th class="w-[27%] px-5 py-4 text-sm font-semibold text-slate-600">
                            Doctors
                        </th>
                        <th class="w-[15%] px-5 py-4 text-sm font-semibold text-slate-600">
                            Status
                        </th>
                        <th class="w-[18%] whitespace-nowrap px-5 py-4 text-right text-sm font-semibold text-slate-600">
                            Actions
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($departments as $department)
                        @php
                            $statusKey = strtolower((string) ($department->statusOption?->key ?? ''));
                            $statusLabel = $department->statusOption?->label ?? 'Unknown';

                            $doctors = $department->doctors
                                ->sortBy(fn ($doctor) => strtolower((string) ($doctor->staff?->user?->name ?: $doctor->staff?->full_name ?: $doctor->staff?->employee_code ?: '')))
                                ->values();

                            $firstDoctors = $doctors->take(2);
                            $remainingDoctors = $doctors->slice(2)->values();

                            $remainingDoctorPayload = $remainingDoctors->map(function ($doctor) {
                                $staff = $doctor->staff;
                                $name = $staff?->user?->name ?: ($staff?->full_name ?: ($staff?->employee_code ?: 'Unknown Doctor'));

                                return [
                                    'name' => $name,
                                    'status' => strtolower((string) ($staff?->employmentStatusOption?->key ?? '')),
                                    'status_label' => $staff?->employmentStatusOption?->label ?: 'Unknown',
                                ];
                            })->all();
                        @endphp

                        <tr class="transition-colors hover:bg-[#F7FBFC]">

                            {{-- Department Code --}}
                            <td class="whitespace-nowrap px-5 py-4 align-middle">
                                <span class="inline-flex rounded-md bg-[#07345F]/5 px-2.5 py-1 font-mono text-sm font-semibold text-[#07345F]">
                                    {{ $department->department_code }}
                                </span>
                            </td>

                            {{-- Department Name --}}
                            <td class="px-5 py-4 align-middle">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-800">
                                        {{ $department->name }}
                                    </p>

                                    @if (!empty($department->description))
                                        <p class="mt-1 max-w-xs truncate text-sm text-slate-500"
                                           title="{{ $department->description }}">
                                            {{ $department->description }}
                                        </p>
                                    @endif
                                </div>
                            </td>

                            {{-- Doctors --}}
                            <td class="px-5 py-4 align-middle">
                                @if ($firstDoctors->isNotEmpty())
                                    <div class="space-y-2">
                                        @foreach ($firstDoctors as $doctor)
                                            @php
                                                $doctorName = $doctor->staff?->user?->name
                                                    ?: ($doctor->staff?->full_name ?: ($doctor->staff?->employee_code ?: 'Unknown Doctor'));
                                            @endphp

                                            <p class="text-sm font-medium text-slate-700">
                                                {{ $doctorName }}
                                            </p>
                                        @endforeach
                                    </div>

                                    @if ($remainingDoctors->isNotEmpty())
                                        <div class="relative mt-2 inline-block"
                                             x-data="{ open: false, search: '', status: '', doctors: @js($remainingDoctorPayload), filteredDoctors() { return this.doctors.filter((doctor) => { const matchesName = doctor.name.toLowerCase().includes(this.search.toLowerCase()); const matchesStatus = this.status === '' || doctor.status === this.status; return matchesName && matchesStatus; }); } }"
                                             @click.outside="open = false">

                                            <button type="button"
                                                    @click="open = !open"
                                                    class="text-sm font-semibold text-[#117D73] hover:text-[#07345F]"
                                                    aria-haspopup="dialog"
                                                    :aria-expanded="open">
                                                +{{ $remainingDoctors->count() }} more
                                            </button>

                                            <div x-cloak x-show="open" x-transition
                                                 class="absolute right-0 z-30 mt-2 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-xl"
                                                 role="dialog">

                                                <div class="space-y-2">
                                                    <input type="search"
                                                           x-model="search"
                                                           class="input-control h-9 px-3 py-1.5 text-sm"
                                                           placeholder="Search doctor name"
                                                           aria-label="Search remaining doctors">

                                                    <select x-model="status"
                                                            class="input-control h-9 px-3 py-1.5 text-sm"
                                                            aria-label="Filter remaining doctors by status">
                                                        <option value="">All Statuses</option>
                                                        <option value="active">Active</option>
                                                        <option value="inactive">Inactive</option>
                                                    </select>
                                                </div>

                                                <div class="mt-3 max-h-52 divide-y divide-slate-100 overflow-y-auto">
                                                    <template x-for="doctor in filteredDoctors()" :key="doctor.name">
                                                        <div class="flex items-center justify-between gap-3 py-2">
                                                            <span class="text-sm font-medium text-slate-800" x-text="doctor.name"></span>

                                                            <span class="rounded-full px-2 py-1 text-xs font-semibold"
                                                                  :class="doctor.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                                                  x-text="doctor.status_label"></span>
                                                        </div>
                                                    </template>

                                                    <p x-show="filteredDoctors().length === 0"
                                                       class="py-3 text-center text-sm text-slate-500">
                                                        No remaining doctors found
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-sm text-slate-500">No doctors assigned</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="whitespace-nowrap px-5 py-4 align-middle">
                                @if ($statusKey === 'active')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        {{ $statusLabel }}
                                    </span>
                                @elseif ($statusKey === 'pending')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-sm font-semibold text-amber-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        {{ $statusLabel }}
                                    </span>
                                @elseif ($statusKey === 'inactive')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        {{ $statusLabel }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        {{ $statusLabel }}
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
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

        {{-- Pagination --}}
        <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-4">
            {{ $departments->links() }}
        </div>

    @else
        {{-- Empty State --}}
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
</div>
@endsection
