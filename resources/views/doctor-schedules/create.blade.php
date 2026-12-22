@extends('layouts.app')

@section('title', 'Create Doctor Schedule')
@section('description', 'Create a recurring weekly schedule.')

@section('content')
@php
    $doctorName = $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Unknown Doctor');
    $selfService = $selfService ?? false;
    $scheduleRoutePrefix = $selfService ? 'role.doctor-schedules' : 'role.doctors.schedules';
    $scheduleRouteParams = $selfService ? ['roleSlug' => request()->route('roleSlug')] : ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id];
@endphp

<div class="mx-auto max-w-4xl space-y-5">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-lg font-bold text-slate-900">Create Schedule</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $doctorName }} · {{ $doctor->staff?->department?->name ?: 'No department' }}</p>
            </div>
            <a href="{{ route($scheduleRoutePrefix.'.index', $scheduleRouteParams) }}" class="btn-secondary inline-flex shrink-0 items-center gap-2">
                <x-icon name="arrow-left" class="h-4 w-4" /> Back to schedules
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route($scheduleRoutePrefix.'.store', $scheduleRouteParams) }}" class="space-y-5">
        @csrf
        <input type="hidden" name="multi_weekday_form" value="1">
        <section class="surface-card space-y-5 p-5 sm:p-6">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Weekly Working Days</h2>
                <p class="mt-1 text-sm text-slate-500">Select one or more weekdays and set the working hours and slot duration for each selected day.</p>
            </div>
            @php($weekdayOptions = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'])
            <div class="space-y-3">
                @foreach ($weekdayOptions as $day => $label)
                    @php($selected = old("schedules.$day.day_of_week") !== null)
                    <fieldset class="rounded-xl border border-slate-200 p-4" data-weekday-row>
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-800">
                            <input type="checkbox" name="schedules[{{ $day }}][day_of_week]" value="{{ $day }}" @checked($selected) data-weekday-toggle class="rounded border-slate-300 text-[#117D73] focus:ring-[#117D73]">
                            {{ $label }}
                        </label>
                        <div class="mt-4 grid gap-3 sm:grid-cols-3" data-weekday-fields>
                            <label class="text-sm text-slate-600">Start Time<input type="time" name="schedules[{{ $day }}][start_time]" value="{{ old("schedules.$day.start_time") }}" class="input-control mt-1" required @disabled(! $selected)></label>
                            <label class="text-sm text-slate-600">End Time<input type="time" name="schedules[{{ $day }}][end_time]" value="{{ old("schedules.$day.end_time") }}" class="input-control mt-1" required @disabled(! $selected)></label>
                            <label class="text-sm text-slate-600">Slot Duration (minutes)<input type="number" name="schedules[{{ $day }}][slot_duration_minutes]" value="{{ old("schedules.$day.slot_duration_minutes", 30) }}" min="1" class="input-control mt-1" required @disabled(! $selected)></label>
                        </div>
                        @foreach (["schedules.$day.day_of_week", "schedules.$day.start_time", "schedules.$day.end_time", "schedules.$day.slot_duration_minutes"] as $field)
                            <x-input-error :messages="$errors->get($field)" />
                        @endforeach
                    </fieldset>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('schedules')" />
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route($scheduleRoutePrefix.'.index', $scheduleRouteParams) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Create Schedule</button>
        </div>
    </form>
</div>
<script>
    document.querySelectorAll('[data-weekday-row]').forEach((row) => {
        const checkbox = row.querySelector('[data-weekday-toggle]');
        const fields = row.querySelectorAll('[data-weekday-fields] input');
        const updateFields = () => fields.forEach((field) => field.disabled = !checkbox.checked);
        checkbox.addEventListener('change', updateFields);
        updateFields();
    });
</script>
@endsection
