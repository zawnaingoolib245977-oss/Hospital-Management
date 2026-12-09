@php
    $currentSchedule = $schedule ?? null;
@endphp

@csrf

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Schedule Details</h2>
    <p class="mt-1 text-sm text-slate-500">Configure one recurring weekday schedule for this doctor.</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <div class="space-y-1.5">
            <label for="day_of_week" class="field-label">Weekday</label>
            <select id="day_of_week" name="day_of_week" class="input-control" required>
                @foreach ([0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'] as $day => $label)
                    <option value="{{ $day }}" @selected((string) old('day_of_week', $currentSchedule?->day_of_week) === (string) $day)>{{ $label }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('day_of_week')" />
        </div>

        <div class="space-y-1.5">
            <label for="slot_duration_minutes" class="field-label">Slot Duration (minutes)</label>
            <input id="slot_duration_minutes" name="slot_duration_minutes" type="number" min="1" value="{{ old('slot_duration_minutes', $currentSchedule?->slot_duration_minutes) }}" class="input-control" required>
            <x-input-error :messages="$errors->get('slot_duration_minutes')" />
        </div>

        <div class="space-y-1.5">
            <label for="start_time" class="field-label">Start Time</label>
            <input id="start_time" name="start_time" type="time" value="{{ old('start_time', $currentSchedule?->start_time ? \Illuminate\Support\Carbon::parse($currentSchedule->start_time)->format('H:i') : '') }}" class="input-control" required>
            <x-input-error :messages="$errors->get('start_time')" />
        </div>

        <div class="space-y-1.5">
            <label for="end_time" class="field-label">End Time</label>
            <input id="end_time" name="end_time" type="time" value="{{ old('end_time', $currentSchedule?->end_time ? \Illuminate\Support\Carbon::parse($currentSchedule->end_time)->format('H:i') : '') }}" class="input-control" required>
            <x-input-error :messages="$errors->get('end_time')" />
        </div>

        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 sm:col-span-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $currentSchedule?->is_active ?? true)) class="rounded border-slate-300 text-[#117D73] focus:ring-[#117D73]">
            Active schedule
        </label>
    </div>
</section>
