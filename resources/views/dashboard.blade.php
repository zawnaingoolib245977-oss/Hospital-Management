@extends('layouts.app')

@section('title', 'Dashboard')
@section('description', '')

@push('styles')
<style>
    .admin-hero-gradient {
        background:
            radial-gradient(60% 55% at 12% 30%, rgba(120,170,175,.55) 0%, transparent 65%),
            radial-gradient(50% 50% at 90% 85%, rgba(205,160,160,.55) 0%, transparent 70%),
            linear-gradient(135deg, #cdbfb9 0%, #d9b9b4 55%, #c9a9a7 100%);
    }
</style>
@endpush

@section('content')
@php
    $firstName = explode(' ', auth()->user()->name)[0];
    $isHospitalAdmin = $activeRole instanceof \App\Models\Role
        && strtolower((string) $activeRole->name) === 'hospital admin';
    $isPharmacist = $activeRole instanceof \App\Models\Role
        && strtolower((string) $activeRole->name) === 'pharmacist';

    // Hospital Admin gets the healthcare-themed blue/teal organic-curves treatment
    // (same palette as User Management). Other role dashboards keep their existing styling.
    $dashboardBgClass = $isHospitalAdmin
        ? 'border-[#E2ECF3] bg-gradient-to-br from-[#F3F8FD] via-[#F8FBFE] to-[#EFF8F6]'
        : 'border-neutral-200 bg-[#F7FAFA]';
    $curveTopA = $isHospitalAdmin ? '#DCEBFA' : '#E5F5F3';
    $curveTopB = $isHospitalAdmin ? '#DDF0EB' : '#D9B9B4';
    $curveTopC = $isHospitalAdmin ? '#EAF3FA' : '#CDBFB9';
    $curveBottomA = $isHospitalAdmin ? '#E0EDF9' : '#E5F5F3';
    $curveBottomB = $isHospitalAdmin ? '#DDF0EB' : '#D9B9B4';

    $toneStyles = [
        'indigo' => [
            'icon' => 'bg-[#E5F5F3] text-[#0e0e0e]',
            'accent' => 'bg-[#0e0e0e]',
        ],
        'emerald' => [
            'icon' => 'bg-[#E5F5F3] text-[#117D73]',
            'accent' => 'bg-[#117D73]',
        ],
        'amber' => [
            'icon' => 'bg-amber-50 text-amber-600',
            'accent' => 'bg-amber-500',
        ],
        'violet' => [
            'icon' => 'bg-violet-50 text-violet-600',
            'accent' => 'bg-violet-500',
        ],
        'rose' => [
            'icon' => 'bg-rose-50 text-rose-600',
            'accent' => 'bg-rose-500',
        ],
    ];

    $appointmentTrend = $appointmentTrend ?? collect();
    $upcomingAppointments = $upcomingAppointments ?? collect();
    $receptionistDashboardSection = $receptionistDashboard ?? null;
    $todayWaitingQueue = $todayWaitingQueue ?? collect();
    $recentConsultations = $recentConsultations ?? collect();
    $todayAppointmentSummary = $todayAppointmentSummary ?? [
        'total' => 0,
        'pending' => 0,
        'confirmed' => 0,
        'completed' => 0,
        'cancelled' => 0,
        'no_show' => 0,
    ];
@endphp

<div class="relative isolate overflow-hidden rounded-3xl border p-4 shadow-sm sm:p-6 {{ $dashboardBgClass }}">
    {{-- Organic Curves Background Decoration (full dashboard wrapper; stays behind content) --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 overflow-hidden">
            {{-- Upper-right curves --}}
            <svg class="absolute -right-20 -top-24 h-[420px] w-[520px] opacity-80" viewBox="0 0 520 420" fill="none" preserveAspectRatio="xMidYMid slice">
                <path d="M520 0H250C290 65 250 115 315 165C380 215 455 190 465 270C475 330 445 370 480 420H520V0Z" fill="{{ $curveTopA }}"/>
                <path d="M520 0H350C385 70 340 125 390 165C440 205 490 210 495 275C500 335 480 380 505 420H520V0Z" fill="{{ $curveTopB }}" opacity="0.85"/>
                <path d="M520 0H440C465 75 420 120 455 175C490 230 510 260 510 320V420H520V0Z" fill="{{ $curveTopC }}"/>
            </svg>

            {{-- Lower-left curves --}}
            <svg class="absolute -bottom-28 -left-24 h-[350px] w-[470px] opacity-75" viewBox="0 0 470 350" fill="none" preserveAspectRatio="xMidYMid slice">
                <path d="M0 350V190C65 130 130 145 185 195C240 245 290 260 345 225C400 190 435 220 470 255V350H0Z" fill="{{ $curveBottomA }}"/>
                <path d="M0 350V265C75 205 140 220 195 265C250 310 310 315 365 280C410 250 445 270 470 295V350H0Z" fill="{{ $curveBottomB }}" opacity="0.85"/>
            </svg>

            {{-- Extra curves so the decoration reads across the full dashboard height (long content) --}}
            <svg class="absolute -right-16 top-[38%] h-[320px] w-[420px] opacity-60" viewBox="0 0 420 320" fill="none" preserveAspectRatio="xMidYMid slice">
                <path d="M420 0H220C250 55 210 95 260 140C320 190 385 175 395 240C405 285 385 300 400 320H420V0Z" fill="{{ $curveTopA }}"/>
                <path d="M420 40H300C330 85 295 120 335 155C375 190 405 205 410 255V320H420V40Z" fill="{{ $curveTopB }}" opacity="0.85"/>
            </svg>
            <svg class="absolute -left-20 bottom-[28%] h-[280px] w-[380px] opacity-60" viewBox="0 0 380 280" fill="none" preserveAspectRatio="xMidYMid slice">
                <path d="M0 280V150C55 100 110 115 155 155C205 200 255 210 300 180C340 155 365 170 380 195V280H0Z" fill="{{ $curveBottomA }}"/>
                <path d="M0 280V205C65 160 120 175 165 210C210 245 260 245 305 220C340 200 365 210 380 230V280H0Z" fill="{{ $curveBottomB }}" opacity="0.85"/>
            </svg>
        </div>

    <div class="relative z-10 space-y-7">

@if (isset($doctorDashboard) && !empty($doctorDashboard['doctor']))
    @php
        $dashboardDoctor = $doctorDashboard['doctor'];
        $dashboardDepartment = $dashboardDoctor->staff?->department?->name;
    @endphp
    <section class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#DCEBFA] bg-white/90 px-5 py-4 shadow-sm" aria-label="Doctor profile summary">
        <div>
            <h1 class="text-lg font-bold tracking-tight text-[#07345F]">Dr. {{ $dashboardDoctor->staff?->name ?: $dashboardDoctor->staff?->full_name ?: auth()->user()->name }}</h1>
            <p class="mt-1 text-sm text-slate-600"><span class="font-semibold text-[#117D73]">Department</span><span class="mx-1.5 text-slate-300">·</span>{{ $dashboardDepartment ?: 'Not assigned' }}</p>
        </div>

    </section>
@endif


{{-- Statistics --}}
<section aria-labelledby="overview-heading">
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h2 id="overview-heading" class="text-base font-bold tracking-tight text-slate-800">
                {{ $isSuperAdmin ? 'System Overview' : (isset($doctorDashboard) ? 'Doctor Overview' : ($receptionistDashboardSection ? 'Receptionist Overview' : ($isPharmacist ? 'Medicine Overview' : 'Hospital Overview'))) }}
            </h2>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
        @forelse ($stats as $stat)
            @php
                $tone = $toneStyles[$stat['tone']] ?? $toneStyles['indigo'];
            @endphp


        <article class="group relative flex min-h-[88px] items-center justify-between gap-3 overflow-hidden rounded-2xl border border-neutral-200 bg-white px-4 py-3 shadow-sm transition-all duration-200 hover:border-neutral-400 hover:shadow-md">

            {{-- Left accent --}}
            <div class="absolute inset-y-2.5 left-0 w-[3px] rounded-r-full {{ $tone['accent'] }} opacity-80"></div>

            {{-- Statistic information --}}
            <div class="min-w-0 flex-1 pl-1">
                <p class="line-clamp-2 text-xs font-medium leading-4 text-slate-500">
                    {{ $stat['label'] }}
                </p>

                <p class="mt-1.5 text-2xl font-medium leading-none tracking-tight tabular-nums text-[#0e0e0e]">
                    {{ number_format($stat['value']) }}
                </p>
            </div>

            {{-- Icon --}}
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $tone['icon'] }} transition-transform duration-200 group-hover:scale-105">
                <x-icon :name="$stat['icon']" class="h-4 w-4" />
            </span>

        </article>

        @empty
            <div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                <x-icon name="layout-dashboard" class="mx-auto h-8 w-8 text-slate-300" />

                <p class="mt-3 text-sm font-semibold text-slate-700">
                    No dashboard statistics available
                </p>

                <p class="mt-1 text-xs text-slate-500">
                    Your current role does not have access to dashboard statistics.
                </p>
            </div>
        @endforelse
    </div>
</section>

    @if (isset($doctorDashboard))
        @php
            $doctorConsultationFee = ($doctorDashboard['doctor'] ?? null)?->consultation_fee;
        @endphp
        <section aria-labelledby="doctor-consultation-fee-heading" class="mb-7">
            <article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-neutral-200 bg-white px-5 py-4 shadow-sm">
                <div>
                    <h2 id="doctor-consultation-fee-heading" class="text-xs font-medium text-slate-500">My Consultation Fee</h2>
                    @if (is_numeric($doctorConsultationFee) && (float) $doctorConsultationFee > 0)
                        <p class="mt-1 text-xl font-semibold tracking-tight text-[#0e0e0e]"><x-currency-amount :amount="$doctorConsultationFee" /></p>
                    @else
                        <p class="mt-1 text-sm font-medium text-slate-600">Not configured</p>
                    @endif
                </div>
                <!-- <span class="rounded-full bg-neutral-100 px-3 py-1 text-[11px] font-medium text-neutral-600">Read only</span> -->
            </article>
        </section>

        {{-- Doctor: Today's Appointment Summary --}}
        <section aria-labelledby="doctor-today-heading">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 id="doctor-today-heading" class="text-base font-bold tracking-tight text-slate-800">Today's Appointments</h2>
                    <p class="mt-1 text-xs text-slate-500">Summary of appointments assigned to you today</p>
                </div>

                @can('appointments.view')
                    <a href="{{ route('role.appointments.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                       class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#117D73] hover:text-[#0e0e0e]">
                        <x-icon name="eye" class="h-4 w-4" />
                        View appointments
                    </a>
                @endcan
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                @foreach ([
                    ['label' => 'Total', 'value' => $todayAppointmentSummary['total'] ?? 0, 'tone' => 'indigo'],
                    ['label' => 'Pending', 'value' => $todayAppointmentSummary['pending'] ?? 0, 'tone' => 'amber'],
                    ['label' => 'Confirmed', 'value' => $todayAppointmentSummary['confirmed'] ?? 0, 'tone' => 'indigo'],
                    ['label' => 'Completed', 'value' => $todayAppointmentSummary['completed'] ?? 0, 'tone' => 'emerald'],
                    ['label' => 'Cancelled', 'value' => $todayAppointmentSummary['cancelled'] ?? 0, 'tone' => 'rose'],
                    ['label' => 'No Show', 'value' => $todayAppointmentSummary['no_show'] ?? 0, 'tone' => 'violet'],
                ] as $summary)
                    @php
                        $summaryTone = $toneStyles[$summary['tone']] ?? $toneStyles['indigo'];
                    @endphp
                    <article class="rounded-xl border border-slate-200/80 bg-white px-4 py-3 shadow-sm">
                        <p class="text-xs font-medium text-slate-500">{{ $summary['label'] }}</p>
                        <p class="mt-1 text-xl font-medium text-[#0e0e0e]">{{ number_format((int) $summary['value']) }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Doctor: Today's Waiting Queue --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" aria-labelledby="doctor-waiting-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <x-icon name="users-round" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 id="doctor-waiting-heading" class="text-sm font-bold text-slate-800">Today's Waiting Queue</h2>
                        <p class="mt-1 text-xs text-slate-500">Patients checked in and waiting for you</p>
                    </div>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                    {{ $todayWaitingQueue->count() }} waiting
                </span>
            </div>

            @if ($todayWaitingQueue->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[52rem] text-left">
                        <thead class="bg-slate-50/80">
                            <tr class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th class="px-5 py-3.5 sm:px-6">Queue</th>
                                                                <th class="px-5 py-3.5">Patient</th>
                                <th class="px-5 py-3.5">Appointment</th>
                                <th class="px-5 py-3.5">Checked In</th>
                                <th class="px-5 py-3.5 text-right sm:px-6">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($todayWaitingQueue as $visit)
                                @php
                                    $appointment = $visit->appointment;
                                @endphp
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#E9F5F4] text-sm font-bold text-[#117D73]">
                                            {{ $visit->queue_number }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-sm font-semibold text-slate-800">{{ $visit->patient?->full_name ?: 'Unknown Patient' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $visit->patient?->patient_code ?: '—' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-mono text-xs font-semibold text-slate-700">{{ $appointment?->appointment_code ?: '—' }}</p>
                                        @if ($appointment)
                                            <p class="mt-1 text-xs text-slate-500">
                                                {{ \Illuminate\Support\Carbon::parse($appointment->start_time)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($appointment->end_time)->format('g:i A') }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-700">
                                        {{ $visit->checked_in_at ? $visit->checked_in_at->format('g:i A') : '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-right sm:px-6">
                                        <div class="flex justify-end gap-2">
                                            @if ($appointment)
                                                @can('appointments.view')
                                                    <a href="{{ route('role.appointments.show', ['roleSlug' => request()->route('roleSlug'), 'id' => $appointment->id]) }}"
                                                       class="icon-button" title="View appointment">
                                                        <x-icon name="eye" class="h-4 w-4" />
                                                    </a>
                                                @endcan
                                            @endif

                                            @can('start', [\App\Models\Consultation::class, $visit])
                                                <form method="POST" action="{{ route('role.consultations.start', ['roleSlug' => request()->route('roleSlug'), 'patientVisit' => $visit->id]) }}">
                                                    @csrf
                                                    <button type="submit" class="btn-primary px-3 py-1.5 text-xs">Start Consultation</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <x-icon name="calendar-check" class="h-5 w-5" />
                    </span>
                    <p class="mt-3 text-sm font-semibold text-slate-700">No patients are waiting</p>
                    <p class="mt-1 text-xs text-slate-500">Your waiting queue is clear for today.</p>
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" aria-labelledby="doctor-schedule-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5">
                <div>
                    <h2 id="doctor-schedule-heading" class="text-sm font-bold text-slate-800">My Weekly Schedule</h2>
                    <p class="mt-1 text-xs text-slate-500">Your active appointment hours and slot lengths</p>
                </div>
                <a href="{{ route('role.doctor-schedules.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary">Manage Schedule</a>
            </div>
            @if (($weeklySchedules ?? collect())->isNotEmpty())
                <div class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($weeklySchedules as $schedule)
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                            <p class="font-semibold text-slate-800">{{ ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$schedule->day_of_week] ?? 'Unknown day' }}</p>
                            <p class="mt-1 text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($schedule->start_time)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($schedule->end_time)->format('g:i A') }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $schedule->slot_duration_minutes }} minute slots</p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="px-5 py-8 text-sm text-slate-500">No active schedule configured.</p>
            @endif
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            {{-- Doctor: Upcoming Appointments --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Upcoming Appointments</h2>
                        <p class="mt-1 text-xs text-slate-500">Your next scheduled appointments</p>
                    </div>
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <x-icon name="calendar-clock" class="h-5 w-5" />
                    </span>
                </div>

                @if ($upcomingAppointments->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach ($upcomingAppointments as $appointment)
                            <div class="px-5 py-4 transition hover:bg-slate-50/70">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-800">{{ $appointment->patient?->full_name ?: 'Unknown Patient' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $appointment->appointment_code }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                        {{ $appointment->statusOption?->label ?: $appointment->statusOption?->value ?: 'Unknown' }}
                                    </span>
                                </div>
                                <div class="mt-3 flex flex-wrap items-center gap-x-4 text-xs text-slate-500">
                                    <span>{{ \Illuminate\Support\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}</span>
                                    <span>{{ \Illuminate\Support\Carbon::parse($appointment->start_time)->format('g:i A') }}</span>
                                </div>
                                @can('appointments.view')
                                    <a href="{{ route('role.appointments.show', ['roleSlug' => request()->route('roleSlug'), 'id' => $appointment->id]) }}"
                                       class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[#117D73] hover:text-[#0e0e0e]">
                                        <x-icon name="eye" class="h-3.5 w-3.5" /> View appointment
                                    </a>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="px-5 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700">No upcoming appointments</p>
                        <p class="mt-1 text-xs text-slate-500">Your schedule will appear here.</p>
                    </div>
                @endif
            </div>

            {{-- Doctor: Recent Consultations --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Recent Consultations</h2>
                        <p class="mt-1 text-xs text-slate-500">Latest consultations for your patients</p>
                    </div>
                    @can('consultations.view')
                        <a href="{{ route('role.consultations.index', ['roleSlug' => request()->route('roleSlug')]) }}"
                           class="inline-flex items-center gap-1 text-xs font-semibold text-[#117D73] hover:text-[#0e0e0e]">
                            <x-icon name="eye" class="h-3.5 w-3.5" /> View all
                        </a>
                    @endcan
                </div>

                @if ($recentConsultations->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach ($recentConsultations as $consultation)
                            @php
                                $consultationVisit = $consultation->patientVisit;
                                $consultationPatient = $consultationVisit?->patient;
                            @endphp
                            <div class="px-5 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-800">{{ $consultationPatient?->full_name ?: 'Unknown Patient' }}</p>
                                        <p class="mt-1 font-mono text-xs text-slate-500">{{ $consultation->consultation_code }}</p>
                                    </div>
                                    @can('consultations.view')
                                        <a href="{{ route('role.consultations.show', ['roleSlug' => request()->route('roleSlug'), 'consultation' => $consultation->id]) }}"
                                           class="icon-button shrink-0" title="View consultation">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                </div>
                                <p class="mt-3 text-xs text-slate-500">
                                    {{ $consultation->consulted_at ? $consultation->consulted_at->format('M d, Y g:i A') : '—' }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="px-5 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700">No consultation records yet</p>
                        <p class="mt-1 text-xs text-slate-500">Recent consultations will appear here.</p>
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if ($receptionistDashboardSection)
        @include('dashboard.partials.receptionist')
    @endif


    {{-- Super Admin: Recent Users --}}
    @if ($isSuperAdmin)
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <x-icon name="users-round" class="h-5 w-5" />
                    </span>

                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Recent User Registrations</h2>
                        <p class="mt-1 text-xs text-slate-500">Latest accounts registered in the system</p>
                    </div>
                </div>

                @can('viewAny', \App\Models\User::class)
                    <a href="{{ route('role.users.index') }}"
                       class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#117D73] transition hover:text-[#0e0e0e]">
                        <x-icon name="eye" class="h-4 w-4" />
                        View all users
                    </a>
                @endcan
            </div>

            @if ($recentUsers->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[38rem] text-left">
                        <thead class="bg-slate-50/80">
                            <tr class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th class="px-5 py-3.5 sm:px-6">User</th>
                                <th class="px-5 py-3.5">Email Address</th>
                                <th class="px-5 py-3.5 text-right sm:px-6">Registered</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recentUsers as $recentUser)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-sm font-bold text-indigo-700">
                                                {{ strtoupper(substr($recentUser->name ?: $recentUser->email, 0, 1)) }}
                                            </span>

                                            <span class="text-sm font-semibold text-slate-800">
                                                {{ $recentUser->name }}
                                            </span>
                                        </div>
                                    </td>
                                                                        <td class="px-5 py-4 text-sm text-slate-500">
                                        {{ $recentUser->email }}
                                    </td>

                                    <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-slate-500 sm:px-6">
                                        {{ $recentUser->created_at?->diffForHumans() }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-14 text-center">
                    <x-icon name="users" class="mx-auto h-9 w-9 text-slate-300" />
                    <p class="mt-3 text-sm font-semibold text-slate-700">No registrations yet</p>
                    <p class="mt-1 text-xs text-slate-500">New accounts will appear here.</p>
                </div>
            @endif
        </section>
    @endif

    {{-- Hospital Dashboard --}}
    @if (!$isSuperAdmin && !isset($doctorDashboard) && !$receptionistDashboardSection)

        {{-- Appointment Overview --}}
        @if ($appointmentTrend->isNotEmpty())
            <section class="grid gap-6 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">

                {{-- Seven Day Appointment Chart --}}
                <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Appointment Overview</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Appointments scheduled over the next 7 days
                            </p>
                        </div>

                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-[#117D73]">
                            <x-icon name="chart-column" class="h-5 w-5" />
                        </span>
                    </div>

                    @php
                        $maxAppointments = max(1, (int) $appointmentTrend->max('total'));
                    @endphp

                    <div class="mt-8 flex h-48 items-end justify-between gap-2 sm:gap-4">
                        @foreach ($appointmentTrend as $day)
                            @php
                                $barHeight = $day->total > 0
                                    ? max(8, ($day->total / $maxAppointments) * 100)
                                    : 3;
                            @endphp

                            <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end">
                                <span class="mb-2 text-xs font-semibold text-slate-600">
                                    {{ $day->total }}
                                </span>

                                <div class="flex h-[75%] w-full items-end justify-center">
                                    <div
                                        class="w-full max-w-9 rounded-t-lg transition-all duration-300 {{ $day->date === now()->toDateString() ? 'bg-[#117D73]' : 'bg-[#A9E0E3]' }}"
                                        style="height: {{ $barHeight }}%;"
                                        title="{{ $day->total }} appointments"
                                    ></div>
                                </div>

                                <span class="mt-3 text-xs font-medium text-slate-500">
                                    {{ $day->label }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 flex items-center gap-5 border-t border-slate-100 pt-4">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-[#117D73]"></span>
                            <span class="text-xs text-slate-500">Today</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-[#A9E0E3]"></span>
                            <span class="text-xs text-slate-500">Following days</span>
                        </div>
                    </div>
                </div>

                {{-- Upcoming Appointments --}}
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-5">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Upcoming Appointments</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Next scheduled patient visits
                            </p>
                        </div>

                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <x-icon name="calendar-clock" class="h-5 w-5" />
                        </span>
                    </div>

                    @if ($upcomingAppointments->isNotEmpty())
                        <div class="divide-y divide-slate-100">
                            @foreach ($upcomingAppointments as $appointment)
                                @php
                                    $doctorName = collect([
                                        $appointment->doctor_first_name,
                                        $appointment->doctor_middle_name,
                                        $appointment->doctor_last_name,
                                    ])->filter()->implode(' ');
                                @endphp

                                <div class="px-5 py-4 transition hover:bg-slate-50/70">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex min-w-0 items-start gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#117D73]">
                                                <x-icon name="user-round" class="h-5 w-5" />
                                            </span>

                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-800">
                                                    {{ $appointment->patient_name }}
                                                </p>

                                                <p class="mt-1 truncate text-xs text-slate-500">
                                                    Dr. {{ $doctorName ?: 'Not assigned' }}
                                                </p>
                                            </div>
                                        </div>

                                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                            {{ $appointment->status_label }}
                                        </span>
                                    </div>

                                    <div class="ml-[3.25rem] mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-icon name="calendar" class="h-3.5 w-3.5 text-[#117D73]" />
                                            {{ \Illuminate\Support\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}
                                        </span>

                                        <span class="inline-flex items-center gap-1.5">
                                            <x-icon name="clock" class="h-3.5 w-3.5 text-[#117D73]" />
                                            {{ \Illuminate\Support\Carbon::parse($appointment->start_time)->format('g:i A') }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-5 py-12 text-center">
                            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                <x-icon name="calendar-check" class="h-5 w-5" />
                            </span>

                            <p class="mt-3 text-sm font-semibold text-slate-700">
                                No upcoming appointments
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Scheduled appointments will appear here.
                            </p>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if ($isHospitalAdmin && $canViewAppointments)
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" aria-labelledby="guest-requests-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
                    <div>
                        <h2 id="guest-requests-heading" class="text-sm font-bold text-slate-800">Guest Appointment Requests</h2>
                        <p class="mt-1 text-xs text-slate-500">OTP verified requests awaiting staff review</p>
                    </div>
                    <a href="{{ route('role.guest-pending-bookings.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="text-sm font-semibold text-[#117D73] hover:text-[#0e0e0e]">Review requests</a>
                </div>

                @if ($pendingGuestBookings->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[58rem] text-left">
                            <thead class="bg-slate-50/80"><tr class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th class="px-5 py-3">Patient details</th><th class="px-5 py-3">Doctor / Department</th><th class="px-5 py-3">Requested date/time</th><th class="px-5 py-3">OTP</th><th class="px-5 py-3">Request status</th><th class="px-5 py-3"></th>
                            </tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($pendingGuestBookings as $request)
                                    <tr class="text-sm text-slate-700">
                                        <td class="px-5 py-4"><div class="font-semibold">{{ $request->patient_name }}</div><div class="mt-1 text-xs text-slate-500">{{ $request->patient_phone ?: 'No phone' }}{{ $request->patient_email ? ' · '.$request->patient_email : '' }}</div></td>
                                        <td class="px-5 py-4"><div>Dr. {{ $request->doctor_name }}</div><div class="mt-1 text-xs text-slate-500">{{ $request->department_name }}</div></td>
                                        <td class="px-5 py-4 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($request->appointment_date)->format('M d, Y') }}<div class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($request->start_time)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($request->end_time)->format('g:i A') }}</div></td>
                                        <td class="px-5 py-4"><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Verified</span></td>
                                        <td class="px-5 py-4"><span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">{{ ucfirst($request->review_status) }}{{ $request->match_status === 'manual_review' ? ' · Manual review required' : '' }}</span></td>
                                        <td class="px-5 py-4 text-right"><a class="font-semibold text-[#117D73]" href="{{ route('role.guest-pending-bookings.show', ['roleSlug' => request()->route('roleSlug'), 'pending' => $request->id]) }}">Review</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="px-5 py-8 text-center text-sm text-slate-500">No pending guest requests</p>
                @endif
            </section>
        @endif

        {{-- Recent Patients --}}
        @if ($canViewPatients)
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-[#117D73]">
                            <x-icon name="user-round" class="h-5 w-5" />
                        </span>

                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Recently Registered Patients</h2>
                            <p class="mt-1 text-xs text-slate-500">Latest patient registrations</p>
                        </div>
                    </div>

                    <span class="rounded-full bg-teal-50 px-3 py-1.5 text-xs font-semibold text-[#117D73]">
                        Patient Overview
                    </span>
                </div>

                @if ($recentPatients->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[38rem] text-left">
                            <thead class="bg-slate-50/80">
                                <tr class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="px-5 py-3.5 sm:px-6">Patient</th>
                                    <th class="px-5 py-3.5">Patient ID</th>
                                    <th class="px-5 py-3.5 text-right sm:px-6">Registration Date</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentPatients as $patient)
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="px-5 py-4 sm:px-6">
                                            <div class="flex items-center gap-3">
                                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-teal-50 text-sm font-bold text-[#117D73]">
                                                    {{ strtoupper(substr($patient->full_name, 0, 1)) }}
                                                </span>

                                                <span class="text-sm font-semibold text-slate-800">
                                                    {{ $patient->full_name }}
                                                </span>
                                            </div>
                                        </td>

                                        <td class="px-5 py-4">
                                            <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-xs font-medium text-slate-600">
                                                {{ $patient->patient_code }}
                                                                                            </span>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-slate-500 sm:px-6">
                                            {{ \Illuminate\Support\Carbon::parse($patient->created_at)->format('M d, Y') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-14 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-[#117D73]">
                            <x-icon name="users-round" class="h-6 w-6" />
                        </span>

                        <p class="mt-3 text-sm font-semibold text-slate-700">
                            No patients registered yet
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            New patient records will appear here.
                        </p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Medicine Expiry Monitoring --}}
        @if ($canViewPharmacy)
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <x-icon name="pill" class="h-5 w-5" />
                        </span>

                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Medicine Expiry Monitoring</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Track medicine batches approaching their expiry date
                            </p>
                        </div>
                    </div>

                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                        <x-icon name="circle-alert" class="h-3.5 w-3.5" />
                        Expiry Monitoring
                    </span>
                </div>

                @if ($expiringMedicines->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[52rem] text-left">
                            <thead class="bg-slate-50/80">
                                <tr class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="px-5 py-3.5 sm:px-6">Medicine</th>
                                    <th class="px-5 py-3.5">Batch Number</th>
                                    <th class="px-5 py-3.5">Expiry Date</th>
                                    <th class="px-5 py-3.5 text-right">Remaining Stock</th>
                                    <th class="px-5 py-3.5 text-right sm:px-6">Alert</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach ($expiringMedicines as $medicine)
                                    @php
                                        $daysRemaining = (int) now()->startOfDay()->diffInDays(
                                            \Illuminate\Support\Carbon::parse($medicine->expiry_date)->startOfDay(),
                                            false
                                        );
                                    @endphp

                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="px-5 py-4 sm:px-6">
                                            <p class="text-sm font-semibold text-slate-800">
                                                {{ $medicine->medicine_name }}
                                            </p>

                                            <p class="mt-1 text-xs text-slate-400">
                                                {{ $medicine->medicine_code }}
                                            </p>
                                        </td>

                                        <td class="px-5 py-4">
                                            <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-xs text-slate-600">
                                                {{ $medicine->batch_number }}
                                            </span>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            <p class="text-sm font-medium text-slate-700">
                                                {{ \Illuminate\Support\Carbon::parse($medicine->expiry_date)->format('M d, Y') }}
                                            </p>

                                            <p class="mt-1 text-xs text-slate-400">
                                                {{ $daysRemaining }} days remaining
                                            </p>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-right">
                                            <span class="text-sm font-semibold text-slate-700">
                                                {{ number_format((float) $medicine->quantity_remaining, 3) }}
                                            </span>

                                            <span class="ml-1 text-xs text-slate-400">
                                                {{ $medicine->unit_of_measure }}
                                            </span>
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                                            @if ($daysRemaining <= 30)
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                                    Urgent
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                                    Warning
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-3.5 sm:px-6">
                        <x-icon name="info" class="h-4 w-4 shrink-0 text-slate-400" />

                        <p class="text-xs leading-5 text-slate-500">
                            This list shows batches with remaining stock that expire within the next 90 days.
                            Expired batches are counted separately in the overview.
                        </p>
                    </div>
                @else
                    <div class="px-6 py-14 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                            <x-icon name="shield-check" class="h-6 w-6" />
                        </span>

                        <p class="mt-3 text-sm font-semibold text-slate-700">
                            No upcoming expiry alerts
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            No medicine batches with remaining stock are expiring within 90 days.
                        </p>
                    </div>
                @endif
            </section>
        @endif
    @endif

    @if ($isHospitalAdmin && auth()->user()->can('reports.view'))
        <section aria-labelledby="admin-financial-reports-heading" class="mt-6">
            <h2 id="admin-financial-reports-heading" class="mb-3 text-base font-bold tracking-tight text-slate-800">Financial Reports</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                <a href="{{ route('role.reports.index', ['roleSlug' => request()->route('roleSlug'), 'report' => 'cash-collection']) }}" class="surface-card flex items-center justify-between gap-4 p-5 transition hover:border-[#117D73] hover:shadow-md">
                    <span class="flex items-center gap-3"><span class="rounded-xl bg-[#E5F5F3] p-3 text-[#117D73]"><x-icon name="banknote" class="h-5 w-5" /></span><span><span class="block font-semibold text-slate-900">Daily Cash Collection</span><span class="mt-1 block text-sm text-slate-500">View daily cash receipts</span></span></span>
                    <x-icon name="arrow-right" class="h-5 w-5 shrink-0 text-slate-400" />
                </a>
                <a href="{{ route('role.reports.index', ['roleSlug' => request()->route('roleSlug'), 'report' => 'doctor-fees']) }}" class="surface-card flex items-center justify-between gap-4 p-5 transition hover:border-[#117D73] hover:shadow-md">
                    <span class="flex items-center gap-3"><span class="rounded-xl bg-[#E5F5F3] p-3 text-[#117D73]"><x-icon name="chart-no-axes-combined" class="h-5 w-5" /></span><span><span class="block font-semibold text-slate-900">Doctor Fee Report</span><span class="mt-1 block text-sm text-slate-500">Consultation fees by doctor and date</span></span></span>
                    <x-icon name="arrow-right" class="h-5 w-5 shrink-0 text-slate-400" />
                </a>
            </div>
        </section>
    @endif

    {{-- Dashboard Footer --}}
    <div class="flex flex-col gap-1 border-t border-slate-200/80 pt-5 text-center sm:flex-row sm:items-center sm:justify-between sm:text-left">
        <p class="text-xs text-slate-400">
            Intelligent Healthcare
        </p>

        <p class="text-xs text-slate-400">
            Intelligent Healthcare, Better Tomorrow
        </p>
    </div>
    </div>
</div>
@endsection
