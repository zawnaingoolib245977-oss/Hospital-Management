@extends('layouts.app')

@section('title', 'Doctor Schedules')
@section('description', 'Manage recurring weekly schedules for the selected doctor.')

@section('content')
@php
    $weekdayNames = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
    $doctorName = $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Unknown Doctor');
@endphp

<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('role.doctors.show', ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-[#07345F]">
                    <x-icon name="arrow-left" class="h-4 w-4" /> Back to Doctor
                </a>
                <h2 class="mt-3 text-lg font-bold text-slate-900">Schedules for {{ $doctorName }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $doctor->staff?->department?->name ?: 'No department' }} · {{ $doctor->license_number }}</p>
            </div>
            @can('doctors.manage')
                <a href="{{ route('role.doctors.schedules.create', ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id]) }}" class="btn-primary inline-flex items-center gap-2">
                    <x-icon name="plus" class="h-4 w-4" /> Add Schedule
                </a>
            @endcan
        </div>
    </div>

    <div class="surface-card overflow-hidden">
        @if ($schedules->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4">Weekday</th>
                            <th class="px-5 py-4">Start</th>
                            <th class="px-5 py-4">End</th>
                            <th class="px-5 py-4">Slot Duration</th>
                            <th class="px-5 py-4">Status</th>
                            <th class="px-5 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($schedules as $schedule)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 font-semibold text-slate-800">{{ $weekdayNames[$schedule->day_of_week] ?? 'Unknown' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($schedule->start_time)->format('g:i A') }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($schedule->end_time)->format('g:i A') }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $schedule->slot_duration_minutes }} minutes</td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $schedule->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $schedule->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        @can('doctors.manage')
                                            <a href="{{ route('role.doctors.schedules.edit', ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id, 'schedule' => $schedule->id]) }}" class="icon-button" title="Edit schedule">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                            <form method="POST" action="{{ route($schedule->is_active ? 'role.doctors.schedules.deactivate' : 'role.doctors.schedules.reactivate', ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id, 'schedule' => $schedule->id]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="icon-button" title="{{ $schedule->is_active ? 'Deactivate' : 'Reactivate' }} schedule">
                                                    <x-icon name="{{ $schedule->is_active ? 'pause-circle' : 'check-circle' }}" class="h-4 w-4" />
                                                </button>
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
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E9F5F4] text-[#117D73]"><x-icon name="calendar-clock" class="h-6 w-6" /></span>
                <h3 class="mt-4 font-semibold text-slate-900">No schedules configured</h3>
                <p class="mt-1 text-sm text-slate-500">Add a recurring schedule before booking appointments for this doctor.</p>
            </div>
        @endif
    </div>
</div>
@endsection
