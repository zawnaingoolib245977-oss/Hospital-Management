@extends('layouts.app')

@section('title', 'Staff Management')
@section('description', 'Manage hospital staff, their roles and department assignments.')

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

    <div class="relative z-10 space-y-4">
        @can('staff.create')
            @if (Route::has('role.staff.create'))
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('role.staff.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary ml-auto inline-flex items-center gap-2 whitespace-nowrap">
                        <x-icon name="plus" class="h-4 w-4" /> Add New Staff
                    </a>
                </div>
            @endif
        @endcan

        {{-- Statistics --}}
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <div class="surface-card relative overflow-hidden p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">Total Staff</p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-[#07345F]">{{ $totalStaff }}</p>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#07345F]/10 text-[#07345F]">
                        <x-icon name="users-round" class="h-[18px] w-[18px]" />
                    </div>
                </div>
                <span class="absolute inset-x-0 bottom-0 h-0.5 bg-[#07345F]"></span>
            </div>

            <div class="surface-card relative overflow-hidden p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">Active Staff</p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-emerald-700">{{ $activeStaff }}</p>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <x-icon name="user-check" class="h-[18px] w-[18px]" />
                    </div>
                </div>
                <span class="absolute inset-x-0 bottom-0 h-0.5 bg-emerald-500"></span>
            </div>

            <div class="surface-card relative overflow-hidden p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">Inactive Staff</p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-amber-700">{{ $inactiveStaff }}</p>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <x-icon name="user-round-x" class="h-[18px] w-[18px]" />
                    </div>
                </div>
                <span class="absolute inset-x-0 bottom-0 h-0.5 bg-amber-400"></span>
            </div>

            <div class="surface-card relative overflow-hidden p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">Departments</p>
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-sky-700">{{ $departmentCount }}</p>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                        <x-icon name="building-2" class="h-[18px] w-[18px]" />
                    </div>
                </div>
                <span class="absolute inset-x-0 bottom-0 h-0.5 bg-sky-400"></span>
            </div>
        </div>

    <form method="GET" action="{{ route('role.staff.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
        <div class="relative min-w-0 flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ request('search') }}" class="input-control pl-9" placeholder="Search Staff...">
        </div>
        <div class="w-full sm:w-52">
            <select name="department" class="input-control w-full">
                <option value="">All Departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full sm:w-44">
            <select name="status" class="input-control w-full">
                <option value="">All Statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary inline-flex items-center gap-2 whitespace-nowrap"><x-icon name="filter" class="h-4 w-4" />Search</button>
            <a href="{{ route('role.staff.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary whitespace-nowrap">Clear</a>
        </div>
    </form>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif

    <div class="surface-card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-[#07345F]">Staff List</h2>
                <p class="mt-0.5 text-sm text-slate-500">
                    Showing {{ $staffs->firstItem() ?? 0 }} to {{ $staffs->lastItem() ?? 0 }} of {{ $staffs->total() }} staff members
                </p>
            </div>
        </div>

        @if ($staffs->count())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left">
                    <thead><tr class="border-b border-slate-100 bg-slate-50/80">
                        <th class="px-5 py-4 text-sm font-semibold text-slate-600">#</th>
                        <th class="px-5 py-4 text-sm font-semibold text-slate-600">Photo</th>
                        <th class="px-5 py-4 text-sm font-semibold text-slate-600">Name</th>
                        <th class="px-5 py-4 text-sm font-semibold text-slate-600">Position</th>
                        <th class="px-5 py-4 text-sm font-semibold text-slate-600">Department</th>
                        <th class="px-5 py-4 text-sm font-semibold text-slate-600">Contact</th>
                        <th class="px-5 py-4 text-sm font-semibold text-slate-600">Status</th>
                        <th class="px-5 py-4 text-right text-sm font-semibold text-slate-600">Actions</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($staffs as $index => $member)
                        @php
                            $name = $member->user?->name ?: $member->employee_code;
                            $position = $member->position;
                            $status = $member->employmentStatusOption?->key;
                            $initial = strtoupper(substr(trim($name), 0, 1));
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4 text-sm text-slate-500">{{ $staffs->firstItem() + $index }}</td>
                            <td class="px-5 py-4"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-[linear-gradient(135deg,#dff5f3,#dbeafe)] text-sm font-bold text-[#117D73]">{{ $initial }}</span></td>
                            <td class="px-5 py-4"><p class="font-semibold text-slate-800">{{ $name }}</p><p class="text-xs text-slate-500">{{ $member->user?->email ?: $member->employee_code }}</p></td>
                            <td class="px-5 py-4"><span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">{{ $position }}</span></td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $member->department?->name ?: '—' }}</td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $member->phone ?: $member->user?->email ?: '—' }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($status === 'inactive' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">{{ $status ? ucwords(str_replace('-', ' ', $status)) : 'Unknown' }}</span>
                            </td>
                            <td class="px-5 py-4"><div class="flex justify-end gap-1.5">
                                <a href="{{ route('role.staff.show', ['roleSlug' => request()->route('roleSlug'), 'staff' => $member->id]) }}" class="icon-button" title="View staff"><x-icon name="eye" class="h-4 w-4" /></a>
                                
                                @can('staff.manage-status')
                                    @if (Route::has('role.staff.edit'))
                                        <a href="{{ route('role.staff.edit', [
                                            'roleSlug' => request()->route('roleSlug'),
                                            'staff' => $member->id,
                                        ]) }}" class="icon-button" title="Edit staff">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endif
                                @endcan

                                @can('staff.manage-status')
                                    @if ($status === 'active')
                                        <x-crud.confirm-action-button
                                            :action="route('role.staff.deactivate', ['roleSlug' => request()->route('roleSlug'), 'staff' => $member->id])"
                                            method="PATCH"
                                            title="Deactivate staff member?"
                                            :message="'Deactivate ' . $name . '? Existing staff records and any linked user account will be preserved.'"
                                            confirm-text="Deactivate"
                                            icon="pause-circle"
                                            :aria-label="'Deactivate ' . $name"
                                            button-class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-transparent text-slate-500 transition hover:border-amber-200 hover:bg-amber-50 hover:text-amber-700"
                                            confirm-button-class="bg-amber-600 hover:bg-amber-700 focus:ring-amber-500 w-full justify-center sm:w-auto"
                                        />
                                    @elseif ($status === 'inactive')
                                        <x-crud.confirm-action-button
                                            :action="route('role.staff.reactivate', ['roleSlug' => request()->route('roleSlug'), 'staff' => $member->id])"
                                            method="PATCH"
                                            title="Reactivate staff member?"
                                            :message="'Reactivate ' . $name . '? The staff member will be marked as active.'"
                                            confirm-text="Reactivate"
                                            icon="check-circle"
                                            :aria-label="'Reactivate ' . $name"
                                            button-class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-transparent text-slate-500 transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-700"
                                            confirm-button-class="bg-emerald-600 hover:bg-emerald-700 focus:ring-emerald-500 w-full justify-center sm:w-auto"
                                        />
                                    @endif
                                @endcan
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $staffs->links() }}</div>
        @else
            <div class="px-6 py-16 text-center"><span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E9F5F4] text-[#117D73]"><x-icon name="users-round" class="h-6 w-6" /></span><h3 class="mt-4 font-semibold text-slate-900">No staff found</h3><p class="mt-1 text-sm text-slate-500">Add a staff member or adjust your filters.</p></div>
        @endif
    </div>
</div>
@endsection
