
@extends('layouts.app')

@section('content')
<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('role.departments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
               class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-[#07345F]">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to Departments
            </a>

            <h1 class="mt-4 text-xl font-bold tracking-tight text-slate-900">
                Department Details
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                View department information and assigned staff count.
            </p>
        </div>

        @can('departments.manage')
            <a href="{{ route('role.departments.edit', ['roleSlug' => request()->route('roleSlug'), 'department' => $department->id]) }}"
               class="btn-primary inline-flex items-center gap-2">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit Department
            </a>
        @endcan
    </div>

    {{-- Department Information --}}
    <div class="surface-card overflow-hidden">

        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Department
                    </p>
                    <h2 class="mt-1 text-lg font-bold text-slate-900">
                        {{ $department->name }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $department->department_code }}
                    </p>
                </div>

                @php
                    $statusKey = $department->statusOption?->key;
                @endphp

                @if ($statusKey === 'active')
                    <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                        {{ $department->statusOption?->label ?? 'Active' }}
                    </span>
                @elseif ($statusKey === 'pending')
                    <span class="inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                        {{ $department->statusOption?->label ?? 'Pending' }}
                    </span>
                @else
                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                        {{ $department->statusOption?->label ?? 'Unknown' }}
                    </span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 p-6 sm:grid-cols-2">

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Department Code
                </p>
                <p class="mt-2 text-sm font-medium text-slate-800">
                    {{ $department->department_code }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Department Name
                </p>
                <p class="mt-2 text-sm font-medium text-slate-800">
                    {{ $department->name }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Contact Phone
                </p>
                <p class="mt-2 text-sm font-medium text-slate-800">
                    {{ $department->phone ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Location
                </p>
                <p class="mt-2 text-sm font-medium text-slate-800">
                    {{ $department->location ?: '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Assigned Staff
                </p>
                <p class="mt-2 text-sm font-medium text-slate-800">
                    {{ $department->staff_count }}
                    {{ $department->staff_count === 1 ? 'staff member' : 'staff members' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Status
                </p>
                <p class="mt-2 text-sm font-medium text-slate-800">
                    {{ $department->statusOption?->label ?? 'Unknown' }}
                </p>
            </div>

            <div class="sm:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Description
                </p>
                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                    {{ $department->description ?: 'No description provided.' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Created At
                </p>
                <p class="mt-2 text-sm text-slate-700">
                    {{ $department->created_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                    Last Updated
                </p>
                <p class="mt-2 text-sm text-slate-700">
                    {{ $department->updated_at?->format('d M Y, h:i A') ?? '—' }}
                </p>
            </div>

        </div>
    </div>

</div>
@endsection
