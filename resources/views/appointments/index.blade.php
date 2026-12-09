@extends('layouts.app')

@section('title', 'Appointment Management')
@section('description', 'View and manage hospital appointments.')

@section('content')
@php
    $appointmentPaginator = $appointments;
    $appointmentRecords = method_exists($appointmentPaginator, 'getCollection')
        ? $appointmentPaginator->getCollection()
        : $appointmentPaginator;
@endphp

<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#117D73] text-white shadow-sm">
                    <x-icon name="calendar-check" class="h-6 w-6" />
                </span>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Appointment Management</h2>
                    <p class="mt-1 text-sm text-slate-600">Review scheduled, confirmed, completed, cancelled, and no-show appointments.</p>
                </div>
            </div>

            @can('appointments.create')
                <a href="{{ route('role.appointments.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary inline-flex items-center gap-2 whitespace-nowrap">
                    <x-icon name="plus" class="h-4 w-4" /> Create Appointment
                </a>
            @endcan
        </div>
    </div>

    <form method="GET" action="{{ route('role.appointments.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card grid gap-3 p-4 md:grid-cols-[minmax(220px,1fr)_180px_180px_auto] md:items-center">
        <div class="relative min-w-0">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ $search }}" class="input-control pl-9" placeholder="Code, patient, doctor or reason">
        </div>

        <input type="date" name="date" value="{{ $selectedDate }}" class="input-control">

        <select name="status" class="input-control">
            <option value="">All statuses</option>
            @foreach ($appointmentStatuses as $status)
                <option value="{{ $status->key }}" @selected($selectedStatus === $status->key)>{{ $status->label ?: $status->value }}</option>
            @endforeach
        </select>

        <div class="flex flex-wrap gap-2">
            <button type="submit" class="btn-primary inline-flex items-center gap-2">
                <x-icon name="filter" class="h-4 w-4" /> Filter
            </button>
            <a href="{{ route('role.appointments.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($appointmentRecords->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4">#</th>
                            <th class="px-5 py-4">Appointment</th>
                            <th class="px-5 py-4">Patient</th>
                            <th class="px-5 py-4">Doctor</th>
                            <th class="px-5 py-4">Date & Time</th>
                            <th class="px-5 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($appointmentRecords as $index => $appointment)
                            @php
                                $patientInitial = strtoupper(substr(trim($appointment->patient?->full_name ?: 'P'), 0, 1));
                                $doctorName = $appointment->doctorProfile?->staff?->user?->name
                                    ?: ($appointment->doctorProfile?->staff?->full_name ?: 'Unknown Doctor');
                                $statusLabel = $appointment->statusOption?->label
                                    ?: $appointment->statusOption?->value
                                    ?: 'Unknown';
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 text-sm text-slate-500">{{ method_exists($appointmentPaginator, 'firstItem') ? $appointmentPaginator->firstItem() + $index : $index + 1 }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-mono text-xs font-semibold text-slate-700">{{ $appointment->appointment_code }}</p>
                                    <p class="mt-1 max-w-48 truncate text-xs text-slate-500">{{ $appointment->reason ?: 'No reason provided' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[linear-gradient(135deg,#dff5f3,#dbeafe)] text-xs font-bold text-[#117D73]">{{ $patientInitial }}</span>
                                        <div>
                                            <p class="font-semibold text-slate-800">{{ $appointment->patient?->full_name ?: 'Unknown Patient' }}</p>
                                            <p class="text-xs text-slate-500">{{ $appointment->patient?->patient_code ?: '—' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $doctorName }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($appointment->start_time)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($appointment->end_time)->format('g:i A') }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $appointment->statusOption?->key === 'cancelled' ? 'bg-rose-50 text-rose-700' : ($appointment->statusOption?->key === 'confirmed' ? 'bg-sky-50 text-sky-700' : ($appointment->statusOption?->key === 'completed' ? 'bg-emerald-50 text-emerald-700' : ($appointment->statusOption?->key === 'no_show' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700'))) }}">{{ $statusLabel }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (method_exists($appointmentPaginator, 'links'))
                <div class="border-t border-slate-100 px-5 py-4">{{ $appointmentPaginator->links() }}</div>
            @endif
        @else
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E9F5F4] text-[#117D73]">
                    <x-icon name="calendar-check" class="h-6 w-6" />
                </span>
                <h3 class="mt-4 font-semibold text-slate-900">No appointments found</h3>
                <p class="mt-1 text-sm text-slate-500">Create an appointment or adjust the filters.</p>
                @can('appointments.create')
                    <a href="{{ route('role.appointments.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary mt-5 inline-flex items-center gap-2"><x-icon name="plus" class="h-4 w-4" /> Create Appointment</a>
                @endcan
            </div>
        @endif
    </div>
</div>
@endsection
