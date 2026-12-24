@extends('layouts.app')

@section('title', 'Doctor Schedules')
@section('description', 'Manage recurring weekly schedules for the selected doctor.')

@section('content')
@php
    $weekdayNames = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
    $doctorName = $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Unknown Doctor');
    $selfService = $selfService ?? false;
    $scheduleRoutePrefix = $selfService ? 'role.doctor-schedules' : 'role.doctors.schedules';
@endphp

<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="{{ $selfService ? '' : 'mt-3 ' }}text-lg font-bold text-slate-900">Schedules for {{ $doctorName }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $doctor->staff?->department?->name ?: 'No department' }} · {{ $doctor->license_number }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if ($selfService)
                    <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary inline-flex items-center gap-2">
                        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Dashboard
                    </a>
                @endif
                @if ($selfService || auth()->user()?->can('doctors.manage'))
                    <a href="{{ route($scheduleRoutePrefix.'.create', $selfService ? ['roleSlug' => request()->route('roleSlug')] : ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id]) }}" class="btn-primary inline-flex items-center gap-2">
                        <x-icon name="plus" class="h-4 w-4" /> Add Schedule
                    </a>
                @endif
                @unless ($selfService)
                    <a href="{{ route('role.doctors.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary inline-flex items-center gap-2">
                        <x-icon name="arrow-left" class="h-4 w-4" /> Back to Doctors
                    </a>
                @endunless
            </div>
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
                            @if ($selfService)<th class="px-5 py-4">Blocked Time Slots</th>@endif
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
                                        @if ($selfService || auth()->user()?->can('doctors.manage'))
                                            <a href="{{ route($scheduleRoutePrefix.'.edit', $selfService ? ['roleSlug' => request()->route('roleSlug'), 'schedule' => $schedule->id] : ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id, 'schedule' => $schedule->id]) }}" class="icon-button" title="Edit schedule">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                            <form method="POST" action="{{ route($scheduleRoutePrefix.'.'.($schedule->is_active ? 'deactivate' : 'reactivate'), $selfService ? ['roleSlug' => request()->route('roleSlug'), 'schedule' => $schedule->id] : ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id, 'schedule' => $schedule->id]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="icon-button" title="{{ $schedule->is_active ? 'Deactivate' : 'Reactivate' }} schedule">
                                                    <x-icon name="{{ $schedule->is_active ? 'pause-circle' : 'check-circle' }}" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                                @if ($selfService)
                                    <td class="space-y-2 px-5 py-4">
                                        @foreach ($schedule->breaks as $break)
                                            <div class="flex items-center justify-between gap-2 text-xs text-slate-600">
                                                <span>{{ \Illuminate\Support\Carbon::parse($break->break_start_time)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($break->break_end_time)->format('g:i A') }}{{ $break->label ? ' · '.$break->label : '' }}</span>
                                                <form method="POST" action="{{ route('role.doctor-schedules.breaks.destroy', ['roleSlug' => request()->route('roleSlug'), 'schedule' => $schedule->id, 'breakRecord' => $break->id]) }}">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="font-semibold text-rose-700">Restore</button>
                                                </form>
                                            </div>
                                        @endforeach
                                        @if ($schedule->is_active)
                                            <form method="POST" action="{{ route('role.doctor-schedules.breaks.store', ['roleSlug' => request()->route('roleSlug'), 'schedule' => $schedule->id]) }}" class="flex flex-wrap items-center gap-2">
                                                @csrf
                                                <input type="time" name="break_start_time" class="input-control w-32" aria-label="Blocked time starts" required>
                                                <input type="time" name="break_end_time" class="input-control w-32" aria-label="Blocked time ends" required>
                                                <input type="text" name="label" class="input-control w-32" placeholder="Label">
                                                <button type="submit" class="text-xs font-semibold text-[#117D73]">Block slot</button>
                                            </form>
                                        @endif
                                    </td>
                                @endif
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

    @if ($selfService)
        @if (($requests ?? collect())->isNotEmpty())
            <section class="surface-card space-y-2 p-5">
                <h3 class="font-semibold text-slate-900">Request Status</h3>
                @foreach ($requests as $requestItem)
                    <div id="schedule-request-{{ $requestItem->id }}" class="text-sm text-slate-700">{{ str_replace('_', ' ', ucfirst($requestItem->request_type)) }} · {{ ucfirst($requestItem->action) }} · <strong>{{ ucfirst($requestItem->status) }}</strong>@if ($requestItem->rejection_reason) — {{ $requestItem->rejection_reason }}@endif</div>
                @endforeach
            </section>
        @endif
        <section class="surface-card space-y-5 p-5">
            <div>
                <h3 class="font-semibold text-slate-900">Unavailable Dates / Leave</h3>
                <p class="mt-1 text-sm text-slate-500">Leave requests affect bookings after Hospital Admin approval. Requests that conflict with confirmed appointments cannot be approved.</p>
            </div>
            @if ($errors->any())
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('role.doctor-schedules.unavailabilities.store', ['roleSlug' => request()->route('roleSlug')]) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @csrf
                <label class="text-sm text-slate-600">From<input type="datetime-local" name="start_datetime" value="{{ old('start_datetime') }}" class="input-control mt-1" required></label>
                <label class="text-sm text-slate-600">Until<input type="datetime-local" name="end_datetime" value="{{ old('end_datetime') }}" class="input-control mt-1" required></label>
                <label class="text-sm text-slate-600 sm:col-span-2">Reason<textarea name="reason" rows="3" class="input-control mt-1" maxlength="1000">{{ old('reason') }}</textarea></label>
                <div class="flex items-end"><button type="submit" class="btn-primary">Add Leave</button></div>
            </form>
            @if ($unavailabilities->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($unavailabilities as $unavailability)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="text-sm text-slate-700">{{ $unavailability->start_datetime->format('M d, Y g:i A') }} – {{ $unavailability->end_datetime->format('M d, Y g:i A') }} <span class="text-slate-500">{{ $unavailability->reason }}</span></div>
                            <form method="POST" action="{{ route('role.doctor-schedules.unavailabilities.deactivate', ['roleSlug' => request()->route('roleSlug'), 'unavailability' => $unavailability->id]) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="text-sm font-semibold text-rose-700">Remove</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <section class="surface-card space-y-5 p-5">
        <div>
            <h3 class="font-semibold text-slate-900">Date-Specific Schedule</h3>
        <p class="mt-1 text-sm text-slate-500">Temporary working hours affect bookings after Hospital Admin approval. Other dates continue using the weekly schedule.</p>
        </div>
        @if ($errors->any())
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $errors->first() }}</div>
        @endif
        @if ($selfService)
            <form method="POST" action="{{ route('role.doctor-schedules.overrides.store', ['roleSlug' => request()->route('roleSlug')]) }}" class="space-y-3">
                @csrf
                <div id="override-dates" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <label class="text-sm text-slate-600">Date<input type="date" name="dates[]" class="input-control mt-1" min="{{ now()->toDateString() }}" required></label>
                </div>
                <button type="button" id="add-override-date" class="text-sm font-semibold text-[#117D73]">+ Add another date</button>
                <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end">
                    <label class="text-sm text-slate-600">Start Time<input type="time" name="start_time" class="input-control mt-1" required></label>
                    <label class="text-sm text-slate-600">End Time<input type="time" name="end_time" class="input-control mt-1" required></label>
                    <label class="text-sm text-slate-600">Slot Duration (minutes)<input type="number" name="slot_duration_minutes" min="1" class="input-control mt-1" required></label>
                    <button type="submit" class="btn-primary whitespace-nowrap">Save Date-Specific Schedule</button>
                </div>
            </form>
        @endif
        @if ($overrides->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach ($overrides as $override)
                    <div class="flex flex-wrap items-center justify-between gap-4 py-3">
                        @if ($selfService)
                            <form method="POST" action="{{ route('role.doctor-schedules.overrides.update', ['roleSlug' => request()->route('roleSlug'), 'override' => $override->id]) }}" class="grid flex-1 gap-2 sm:grid-cols-4">
                                @csrf @method('PUT')
                                <span class="self-center text-sm font-semibold text-slate-800">{{ $override->date->format('M d, Y') }}</span>
                                <label class="text-xs text-slate-500">Start<input type="time" name="start_time" value="{{ \Illuminate\Support\Carbon::parse($override->start_time)->format('H:i') }}" class="input-control mt-1" required></label>
                                <label class="text-xs text-slate-500">End<input type="time" name="end_time" value="{{ \Illuminate\Support\Carbon::parse($override->end_time)->format('H:i') }}" class="input-control mt-1" required></label>
                                <label class="text-xs text-slate-500">Slot minutes<input type="number" name="slot_duration_minutes" value="{{ $override->slot_duration_minutes }}" min="1" class="input-control mt-1" required></label>
                                <div class="flex items-center gap-3 sm:col-span-4">
                                    <span class="text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($override->start_time)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($override->end_time)->format('g:i A') }}</span>
                                    <button class="text-sm font-semibold text-[#117D73]">Update</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('role.doctor-schedules.overrides.destroy', ['roleSlug' => request()->route('roleSlug'), 'override' => $override->id]) }}">@csrf @method('DELETE')<button class="text-sm font-semibold text-rose-700">Remove</button></form>
                        @else
                            <div class="text-sm text-slate-700"><strong>{{ $override->date->format('M d, Y') }}</strong> · {{ \Illuminate\Support\Carbon::parse($override->start_time)->format('g:i A') }} – {{ \Illuminate\Support\Carbon::parse($override->end_time)->format('g:i A') }} · {{ $override->slot_duration_minutes }} minute slots</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-slate-500">No date-specific schedules configured.</p>
        @endif
    </section>
</div>
@if ($selfService)
    <script>
        document.getElementById('add-override-date')?.addEventListener('click', () => {
            const label = document.createElement('label');
            label.className = 'text-sm text-slate-600';
            label.textContent = 'Date';
            const input = document.createElement('input');
            input.type = 'date'; input.name = 'dates[]'; input.required = true;
            input.min = '{{ now()->toDateString() }}'; input.className = 'input-control mt-1';
            label.appendChild(input);
            document.getElementById('override-dates').appendChild(label);
        });
    </script>
@endif
@if (session('message_box'))
    <div
        x-data="{ open: true }"
        x-init="setTimeout(() => open = false, 7000)"
        x-show="open"
        x-transition
        x-cloak
        role="alert"
        aria-live="assertive"
        class="fixed right-4 top-4 z-[100] w-[calc(100%-2rem)] max-w-md rounded-xl border border-amber-200 bg-white p-4 text-amber-950 shadow-xl shadow-slate-900/15 sm:right-6 sm:top-6"
    >
        <div class="flex items-start gap-3">
            <x-icon name="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
            <p class="flex-1 text-sm leading-6">{{ session('message_box') }}</p>
            <button type="button" @click="open = false" class="rounded p-1 text-slate-500 hover:bg-slate-100" aria-label="Dismiss message">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    </div>
@endif
@endsection
