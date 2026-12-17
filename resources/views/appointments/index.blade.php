
@extends('layouts.app')

@section('title', 'Appointment Management')
@section('description', 'View and manage hospital appointments.')

@section('content')
@php
    $roleSlug = request()->route('roleSlug');
    $appointmentPaginator = $appointments;
    $appointmentRecords = method_exists($appointmentPaginator, 'getCollection')
        ? $appointmentPaginator->getCollection()
        : $appointmentPaginator;

    $totalAppointments = method_exists($appointmentPaginator, 'total')
        ? (int) $appointmentPaginator->total()
        : $appointmentRecords->count();
    $pendingCount = $appointmentRecords->filter(fn ($item) => $item->statusOption?->key === 'pending')->count();
    $confirmedCount = $appointmentRecords->filter(fn ($item) => $item->statusOption?->key === 'confirmed')->count();
    $completedCount = $appointmentRecords->filter(fn ($item) => $item->statusOption?->key === 'completed')->count();
    $closedCount = $appointmentRecords->filter(fn ($item) => in_array($item->statusOption?->key, ['rejected', 'cancelled', 'no_show'], true))->count();

    $hasActiveFilters = $search !== '' || $selectedDateFrom !== '' || $selectedDateTo !== '' || $selectedStatus !== '';
    $user = auth()->user();
    $canViewAppointment = $user?->can('appointments.view') ?? false;
    $canUpdateAppointment = $user?->can('appointments.update') ?? false;
    $canCheckInVisit = $user?->can('visits.create') ?? false;
    $canCancelAppointment = $user?->can('appointments.cancel') ?? false;
    $cancelModalAppointments = collect();
@endphp

<div class="relative isolate overflow-hidden rounded-3xl border border-[#E2ECF3] bg-gradient-to-br from-[#F3F8FD] via-[#F8FBFE] to-[#EFF8F6] p-4 shadow-sm sm:p-6">

    {{-- Organic Curves Background --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 overflow-hidden">

        {{-- Upper-right organic curves --}}
        <svg
            class="absolute -right-20 -top-24 h-[420px] w-[520px] opacity-80"
            viewBox="0 0 520 420"
            fill="none"
            preserveAspectRatio="xMidYMid slice"
        >
            <path
                d="M520 0H250C290 65 250 115 315 165C380 215 455 190 465 270C475 330 445 370 480 420H520V0Z"
                fill="#DCEBFA"
            />
            <path
                d="M520 0H350C385 70 340 125 390 165C440 205 490 210 495 275C500 335 480 380 505 420H520V0Z"
                fill="#DDF0EB"
                opacity="0.85"
            />
            <path
                d="M520 0H440C465 75 420 120 455 175C490 230 510 260 510 320V420H520V0Z"
                fill="#EAF3FA"
            />
        </svg>

        {{-- Lower-left organic curves --}}
        <svg
            class="absolute -bottom-28 -left-24 h-[350px] w-[470px] opacity-75"
            viewBox="0 0 470 350"
            fill="none"
            preserveAspectRatio="xMidYMid slice"
        >
            <path
                d="M0 350V190C65 130 130 145 185 195C240 245 290 260 345 225C400 190 435 220 470 255V350H0Z"
                fill="#E0EDF9"
            />
            <path
                d="M0 350V265C75 205 140 220 195 265C250 310 310 315 365 280C410 250 445 270 470 295V350H0Z"
                fill="#DDF0EB"
                opacity="0.85"
            />
        </svg>

    </div>

    {{-- Appointment Page Content --}}
    <div class="relative z-10 space-y-5">

        @unless(($activeRole ?? null)?->name === 'Doctor')
            {{-- Page Header --}}
            <section class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-r from-[#07345F] to-[#0B496B] px-5 py-4 shadow-md shadow-[#07345F]/10 sm:px-6 sm:py-5">
                <div class="pointer-events-none absolute -right-10 -top-16 h-44 w-44 rounded-full border-[24px] border-white/[0.06]"></div>
                <div class="pointer-events-none absolute -bottom-20 right-32 h-40 w-40 rounded-full bg-[#117D73]/25 blur-3xl"></div>

                <div class="relative flex flex-wrap items-center justify-between gap-4">
                    <div class="flex min-w-0 items-center gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/10 text-teal-200 shadow-sm">
                            <x-icon name="calendar-check" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-teal-200/90">ZENVORA Healthcare</p>
                            <h2 class="mt-0.5 text-lg font-bold tracking-tight text-white sm:text-xl">Appointment Management</h2>
                            <p class="mt-0.5 text-xs text-blue-100/80 sm:text-sm">Review scheduled, confirmed, completed, cancelled, and no-show appointments.</p>
                        </div>
                    </div>

                    @can('appointments.create')
                        <a href="{{ route('role.appointments.create', ['roleSlug' => $roleSlug]) }}"
                           class="inline-flex min-h-[2.5rem] shrink-0 items-center gap-2 whitespace-nowrap rounded-lg bg-[#117D73] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0C6963] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-200 focus-visible:ring-offset-2 focus-visible:ring-offset-[#07345F]">
                            <x-icon name="plus" class="h-4 w-4" />
                            Create Appointment
                        </a>
                    @endcan
                </div>
            </section>

            {{-- Compact Appointment Summary Cards --}}
            <section aria-label="Appointment summary" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
                @foreach ([
                    [
                        'label' => 'Total Matching',
                        'value' => $totalAppointments,
                        'meta' => $appointmentRecords->count() . ' shown on page',
                        'icon' => 'calendar-check',
                        'accent' => 'bg-[#07345F]',
                        'iconClass' => 'bg-[#07345F]/10 text-[#07345F]',
                    ],
                    [
                        'label' => 'Pending',
                        'value' => $pendingCount,
                        'meta' => 'Awaiting confirmation',
                        'icon' => 'clock-3',
                        'accent' => 'bg-amber-500',
                        'iconClass' => 'bg-amber-50 text-amber-600',
                    ],
                    [
                        'label' => 'Confirmed',
                        'value' => $confirmedCount,
                        'meta' => 'Ready for visit',
                        'icon' => 'check-circle',
                        'accent' => 'bg-[#117D73]',
                        'iconClass' => 'bg-[#E5F5F3] text-[#117D73]',
                    ],
                    [
                        'label' => 'Completed',
                        'value' => $completedCount,
                        'meta' => 'Finished visits',
                        'icon' => 'check',
                        'accent' => 'bg-emerald-500',
                        'iconClass' => 'bg-emerald-50 text-emerald-600',
                    ],
                    [
                        'label' => 'Cancelled / No Show',
                        'value' => $closedCount,
                        'meta' => 'On current page',
                        'icon' => 'x',
                        'accent' => 'bg-rose-500',
                        'iconClass' => 'bg-rose-50 text-rose-600',
                    ],
                ] as $card)
                    <article class="surface-card group relative flex items-center justify-between gap-3 overflow-hidden px-3.5 py-3 transition-all duration-200 hover:border-[#117D73]/40 hover:shadow-md">
                        <div class="absolute inset-y-2.5 left-0 w-[3px] rounded-r-full {{ $card['accent'] }} opacity-85"></div>
                        <div class="min-w-0 flex-1 pl-1.5">
                            <p class="truncate text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                            <p class="mt-1 text-xl font-bold leading-none tracking-tight tabular-nums text-[#07345F]">{{ number_format($card['value']) }}</p>
                            <p class="mt-1 truncate text-[11px] text-slate-400">{{ $card['meta'] }}</p>
                        </div>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $card['iconClass'] }} transition-transform duration-200 group-hover:scale-105">
                            <x-icon :name="$card['icon']" class="h-4 w-4" />
                        </span>
                    </article>
                @endforeach
            </section>
        @endunless

        {{-- Doctor Waiting Queue --}}
        @if ($doctorWaitingQueue !== null && ($activeRole ?? null)?->name !== 'Doctor')
            <section class="surface-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#E5F5F3] text-[#117D73]">
                            <x-icon name="users-round" class="h-4 w-4" />
                        </span>
                        <div>
                            <h2 class="text-sm font-bold text-[#07345F]">Today's Waiting Queue</h2>
                            <p class="text-xs text-slate-500">Patients checked in and waiting to be seen.</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">
                        {{ $doctorWaitingQueue->count() }} waiting
                    </span>
                </div>

                @if ($doctorWaitingQueue->isNotEmpty())
                    <div class="w-full min-w-0">
                        <table class="w-full table-fixed text-left">
                            <thead>
                                <tr class="table-heading border-b border-slate-100 uppercase tracking-wider">
                                    <th class="w-[12%] px-2 py-2.5">Queue</th>
                                    <th class="w-[34%] px-2 py-2.5">Patient</th>
                                    <th class="w-[32%] px-2 py-2.5">Appointment</th>
                                    <th class="w-[22%] px-2 py-2.5">Checked In</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($doctorWaitingQueue as $visit)
                                    <tr class="hover:bg-[#F7FBFC]">
                                        <td class="px-2 py-2.5">
                                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#E9F5F4] text-xs font-bold text-[#117D73]">{{ $visit->queue_number }}</span>
                                        </td>
                                        <td class="px-2 py-2.5">
                                            <p class="truncate text-xs font-semibold text-slate-800">{{ $visit->patient?->full_name ?: 'Unknown Patient' }}</p>
                                            <p class="truncate font-mono text-[11px] text-slate-500">{{ $visit->patient?->patient_code ?: '—' }}</p>
                                        </td>
                                        <td class="px-2 py-2.5">
                                            <p class="truncate font-mono text-[11px] font-semibold text-[#07345F]">{{ $visit->appointment?->appointment_code ?: '—' }}</p>
                                            @if ($visit->appointment)
                                                <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ \Illuminate\Support\Carbon::parse($visit->appointment->start_time)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($visit->appointment->end_time)->format('g:i A') }}</p>
                                            @endif
                                        </td>
                                        <td class="px-2 py-2.5 text-xs text-slate-700">{{ $visit->checked_in_at ? $visit->checked_in_at->format('g:i A') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-8 text-center text-sm text-slate-500">No patients are waiting in your queue right now.</div>
                @endif
            </section>
        @endif

        {{-- Search & Filter Section --}}
        <section class="surface-card overflow-hidden" aria-label="Filter appointments">
            <div class="flex flex-col gap-2 border-b border-slate-100 bg-slate-50/70 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">

                @if ($hasActiveFilters)
                    <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-[#E5F5F3] px-3 py-1 text-xs font-medium text-[#117D73]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#117D73]"></span>
                        Filters applied
                    </span>
                @endif
            </div>

            <form method="GET" action="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="p-4 sm:p-5">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                    <div class="min-w-0 sm:col-span-2 lg:col-span-4">
                        <label for="appointment-search" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Search</label>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input id="appointment-search" type="search" name="search" value="{{ $search }}" class="input-control pl-9" placeholder="Code, patient, doctor, phone, email..." aria-label="Search appointments">
                        </div>
                    </div>

                    <div class="min-w-0 lg:col-span-2">
                        <label for="appointment-date-from" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">From Date</label>
                        <input id="appointment-date-from" type="date" name="date_from" value="{{ $selectedDateFrom }}" class="input-control" title="From Date" aria-label="From Date">
                    </div>

                    <div class="min-w-0 lg:col-span-2">
                        <label for="appointment-date-to" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">To Date</label>
                        <input id="appointment-date-to" type="date" name="date_to" value="{{ $selectedDateTo }}" class="input-control" title="To Date" aria-label="To Date">
                    </div>

                    <div class="min-w-0 lg:col-span-2">
                        <label for="appointment-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Status</label>
                        <select id="appointment-status" name="status" class="input-control" aria-label="Appointment status">
                            <option value="">All statuses</option>
                            @foreach ($appointmentStatuses as $status)
                                <option value="{{ $status->key }}" @selected($selectedStatus === $status->key)>{{ $status->label ?: $status->value }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2 sm:col-span-2 lg:col-span-2">
                        <button type="submit" class="btn-primary flex-1 px-3">
                            <x-icon name="filter" class="h-4 w-4" />
                            Filter
                        </button>
                        <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="btn-secondary flex-1 px-3">
                            Clear
                        </a>
                    </div>
                </div>

                @if ($errors->has('date_from') || $errors->has('date_to'))
                    <div class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1">
                        <x-input-error :messages="$errors->get('date_from')" />
                        <x-input-error :messages="$errors->get('date_to')" />
                    </div>
                @endif
            </form>
        </section>

        {{-- Appointments Table --}}
        <section class="surface-card overflow-hidden" aria-label="Appointment list">
            <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#07345F]">Appointment List</h2>
                    @if ($appointmentRecords->isNotEmpty())
                        <p class="text-xs text-slate-500">
                            Showing {{ method_exists($appointmentPaginator, 'firstItem') ? $appointmentPaginator->firstItem() : 1 }}
                            to {{ method_exists($appointmentPaginator, 'lastItem') ? $appointmentPaginator->lastItem() : $appointmentRecords->count() }}
                            of {{ number_format($totalAppointments) }} appointments
                        </p>
                    @endif
                </div>
                @if ($hasActiveFilters)
                    <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}"
                       class="inline-flex items-center gap-1.5 text-xs font-medium text-[#117D73] hover:text-[#07345F]">
                        <x-icon name="x" class="h-3.5 w-3.5" />
                        Reset filters
                    </a>
                @endif
            </div>

            @if ($appointmentRecords->isNotEmpty())
                <div class="w-full min-w-0">
                    <table class="w-full table-fixed text-left">
                        <thead>
                            <tr class="table-heading border-b border-slate-100 uppercase tracking-wider">
                                <th class="w-[17%] px-2 py-2.5">Appointment</th>
                                <th class="w-[20%] px-2 py-2.5">Patient</th>
                                <th class="w-[19%] px-2 py-2.5">Doctor / Department</th>
                                <th class="w-[18%] px-2 py-2.5">Date &amp; Time</th>
                                <th class="w-[14%] px-2 py-2.5">Status</th>
                                <th class="w-[12%] px-2 py-2.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($appointmentRecords as $appointment)
                                @php
                                    $patientName = $appointment->patient?->full_name ?: 'Unknown Patient';
                                    $patientCode = $appointment->patient?->patient_code ?: '—';
                                    $patientInitial = strtoupper(substr(trim($patientName), 0, 1)) ?: 'P';
                                    $doctorName = $appointment->doctorProfile?->staff?->user?->name
                                        ?: ($appointment->doctorProfile?->staff?->full_name ?: 'Unknown Doctor');
                                    $departmentName = $appointment->doctorProfile?->staff?->department?->name ?: 'Not assigned';
                                    $statusKey = $appointment->statusOption?->key;
                                    $statusLabel = $appointment->statusOption?->label
                                        ?: $appointment->statusOption?->value
                                        ?: 'Unknown';

                                    $statusBadgeClasses = match ($statusKey) {
                                        'pending' => 'border-amber-200 bg-amber-50 text-amber-700',
                                        'confirmed' => 'border-sky-200 bg-sky-50 text-sky-700',
                                        'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                        'cancelled', 'rejected' => 'border-rose-200 bg-rose-50 text-rose-700',
                                        'no_show' => 'border-violet-200 bg-violet-50 text-violet-700',
                                        default => 'border-slate-200 bg-slate-100 text-slate-700',
                                    };
                                    $statusDotClass = match ($statusKey) {
                                        'pending' => 'bg-amber-500',
                                        'confirmed' => 'bg-sky-500',
                                        'completed' => 'bg-emerald-500',
                                        'cancelled', 'rejected' => 'bg-rose-500',
                                        'no_show' => 'bg-violet-500',
                                        default => 'bg-slate-400',
                                    };

                                    $showConfirm = $statusKey === 'pending' && $canUpdateAppointment;
                                    $showCheckIn = $statusKey === 'confirmed' && ! $appointment->checked_in_at && $canCheckInVisit;
                                    $showComplete = $statusKey === 'confirmed' && $canUpdateAppointment;
                                    $showNoShow = $statusKey === 'confirmed' && $canUpdateAppointment;
                                    $showCancel = in_array($statusKey, ['pending', 'confirmed'], true) && $canCancelAppointment;
                                    $hasStatusActions = $showConfirm || $showCheckIn || $showComplete || $showNoShow || $showCancel;
                                    $hasManageActions = $canViewAppointment || $hasStatusActions;

                                    if ($showCancel) {
                                        $cancelModalAppointments->push($appointment);
                                    }
                                @endphp

                                <tr class="transition-colors hover:bg-[#F7FBFC]">
                                    <td class="px-2 py-2.5 align-middle">
                                        <span class="inline-flex max-w-full items-center truncate rounded-md bg-[#07345F]/5 px-2 py-0.5 font-mono text-xs font-semibold text-[#07345F]">
                                            {{ $appointment->appointment_code }}
                                        </span>
                                        <p class="mt-1 truncate text-xs text-slate-500" title="{{ $appointment->reason ?: 'No reason provided' }}">
                                            {{ $appointment->reason ?: 'No reason provided' }}
                                        </p>
                                    </td>

                                    <td class="px-2 py-2.5 align-middle">
                                        <div class="flex min-w-0 items-center gap-1.5">
                                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#E5F5F3] text-[11px] font-bold text-[#117D73]">
                                                {{ $patientInitial }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-semibold text-slate-800" title="{{ $patientName }}">
                                                    {{ $patientName }}
                                                </p>
                                                <p class="truncate font-mono text-[11px] text-slate-500" title="{{ $patientCode }}">
                                                    {{ $patientCode }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-2 py-2.5 align-middle">
                                        <p class="truncate text-xs font-medium text-slate-800" title="{{ $doctorName }}">
                                            {{ $doctorName }}
                                        </p>
                                        <p class="mt-0.5 truncate text-[11px] text-slate-500" title="{{ $departmentName }}">
                                            {{ $departmentName }}
                                        </p>
                                    </td>

                                    <td class="px-2 py-2.5 align-middle">
                                        <p class="whitespace-nowrap text-xs font-semibold text-slate-800">
                                            {{ \Illuminate\Support\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}
                                        </p>
                                        <p class="mt-0.5 whitespace-nowrap text-[11px] text-slate-500">
                                            {{ \Illuminate\Support\Carbon::parse($appointment->start_time)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($appointment->end_time)->format('g:i A') }}
                                        </p>
                                    </td>

                                    <td class="px-2 py-2.5 align-middle">
                                        <span class="inline-flex max-w-full items-center gap-1 whitespace-nowrap rounded-full border px-1.5 py-1 text-[10px] font-semibold {{ $statusBadgeClasses }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $statusDotClass }}"></span>
                                            {{ $statusLabel }}
                                        </span>
                                    </td>

                                    <td class="px-2 py-2.5 text-right align-middle">
                                        @if ($hasManageActions)
                                            <div
                                                class="relative inline-block text-left"
                                                x-data="{
                                                    open: false,
                                                    top: 0,
                                                    left: 0,
                                                    toggle() {
                                                        if (this.open) {
                                                            this.open = false;
                                                            return;
                                                        }
                                                        const rect = this.$refs.trigger.getBoundingClientRect();
                                                        this.open = true;
                                                        this.$nextTick(() => {
                                                            const menu = this.$refs.menu;
                                                            const menuWidth = menu.offsetWidth || 208;
                                                            const menuHeight = menu.offsetHeight || 180;
                                                            const openUp = (window.innerHeight - rect.bottom) < (menuHeight + 12) && rect.top > (menuHeight + 12);
                                                            this.top = openUp ? Math.max(8, rect.top - menuHeight - 6) : (rect.bottom + 6);
                                                            this.left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
                                                        });
                                                    }
                                                }"
                                                @click.outside="open = false"
                                                @keydown.escape.window="open = false"
                                                @scroll.window="open = false"
                                                @resize.window="open = false"
                                            >
                                                <button
                                                    type="button"
                                                    x-ref="trigger"
                                                    @click="toggle()"
                                                    :aria-expanded="open"
                                                    aria-haspopup="menu"
                                                    aria-label="Manage {{ $appointment->appointment_code }}"
                                                    class="inline-flex items-center gap-1 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-semibold text-[#07345F] shadow-sm transition hover:border-[#117D73]/40 hover:bg-[#F0F8F8] hover:text-[#117D73] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#117D73]"
                                                >
                                                    Manage
                                                    <x-icon name="chevron-down" class="h-3.5 w-3.5 transition-transform duration-150" ::class="{ 'rotate-180': open }" />
                                                </button>

                                                <div
                                                    x-cloak
                                                    x-ref="menu"
                                                    x-show="open"
                                                    x-transition:enter="transition ease-out duration-150"
                                                    x-transition:enter-start="opacity-0 scale-95"
                                                    x-transition:enter-end="opacity-100 scale-100"
                                                    x-transition:leave="transition ease-in duration-100"
                                                    x-transition:leave-start="opacity-100 scale-100"
                                                    x-transition:leave-end="opacity-0 scale-95"
                                                    :style="`top: ${top}px; left: ${left}px;`"
                                                    role="menu"
                                                    class="fixed z-50 w-52 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-xl shadow-slate-900/10"
                                                >
                                                    @if ($canViewAppointment)
                                                        <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'id' => $appointment->id]) }}"
                                                           role="menuitem"
                                                           class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-[#E5F5F3] hover:text-[#0C6963]">
                                                            <x-icon name="eye" class="h-3.5 w-3.5 text-[#117D73]" />
                                                            View Details
                                                        </a>
                                                    @endif

                                                    @if ($canViewAppointment && $hasStatusActions)
                                                        <div class="my-1 border-t border-slate-100"></div>
                                                    @endif

                                                    @if ($showConfirm)
                                                        <form method="POST" action="{{ route('role.appointments.confirm', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                    role="menuitem"
                                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-sky-700 transition hover:bg-sky-50">
                                                                <x-icon name="check-circle" class="h-3.5 w-3.5" />
                                                                Confirm
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if ($showCheckIn)
                                                        <form method="POST" action="{{ route('role.appointments.check-in', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                    role="menuitem"
                                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-[#117D73] transition hover:bg-[#E5F5F3]">
                                                                <x-icon name="users-round" class="h-3.5 w-3.5" />
                                                                Check In
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if ($showComplete)
                                                        <form method="POST" action="{{ route('role.appointments.complete', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                    role="menuitem"
                                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-emerald-700 transition hover:bg-emerald-50">
                                                                <x-icon name="check" class="h-3.5 w-3.5" />
                                                                Complete
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if ($showNoShow)
                                                        <form method="POST" action="{{ route('role.appointments.no-show', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                    role="menuitem"
                                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-amber-700 transition hover:bg-amber-50">
                                                                <x-icon name="clock-3" class="h-3.5 w-3.5" />
                                                                No Show
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if ($showCancel)
                                                        <button
                                                            type="button"
                                                            role="menuitem"
                                                            @click="open = false; $dispatch('open-modal', 'cancel-appointment-{{ $appointment->id }}')"
                                                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-rose-700 transition hover:bg-rose-50"
                                                        >
                                                            <x-icon name="x" class="h-3.5 w-3.5" />
                                                            Cancel
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if (method_exists($appointmentPaginator, 'links'))
                    <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-3.5">{{ $appointmentPaginator->links() }}</div>
                @endif
            @else
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E9F5F4] text-[#117D73]">
                        <x-icon name="calendar-check" class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 font-semibold text-[#07345F]">No appointments found</h3>
                    <p class="mt-1 text-sm text-slate-500">Create an appointment or adjust the filters.</p>
                    @can('appointments.create')
                        <a href="{{ route('role.appointments.create', ['roleSlug' => $roleSlug]) }}" class="btn-primary mt-5 inline-flex items-center gap-2">
                            <x-icon name="plus" class="h-4 w-4" /> Create Appointment
                        </a>
                    @endcan
                </div>
            @endif
        </section>
    </div>
</div>

{{-- Cancellation Reason Modals --}}
@foreach ($cancelModalAppointments as $appointment)
    <x-modal :name="'cancel-appointment-' . $appointment->id" maxWidth="md">
        <form method="POST" action="{{ route('role.appointments.cancel', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}" class="p-6">
            @csrf
            @method('PATCH')

            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                    <x-icon name="x" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <h3 class="text-base font-semibold text-[#07345F]">Cancel Appointment</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Provide a cancellation reason for
                        <span class="font-mono font-semibold text-slate-700">{{ $appointment->appointment_code }}</span>
                        ({{ $appointment->patient?->full_name ?: 'Unknown Patient' }}).
                    </p>
                </div>
            </div>

            <div class="mt-5">
                <label for="cancellation-reason-{{ $appointment->id }}" class="field-label">
                    Cancellation reason <span class="text-rose-600">*</span>
                </label>
                <textarea
                    id="cancellation-reason-{{ $appointment->id }}"
                    name="cancellation_reason"
                    required
                    maxlength="1000"
                    rows="3"
                    class="input-control"
                    placeholder="Enter reason for cancelling this appointment..."
                ></textarea>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-secondary-button type="button" x-on:click="$dispatch('close-modal', 'cancel-appointment-{{ $appointment->id }}')">
                    Keep Appointment
                </x-secondary-button>
                <button type="submit" class="inline-flex min-h-[2.5rem] items-center justify-center rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">
                    Cancel Appointment
                </button>
            </div>
        </form>
    </x-modal>
@endforeach
@endsection
