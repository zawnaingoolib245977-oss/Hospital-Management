@extends('layouts.app')

@section('title', 'Doctor Schedule History')
@section('description', 'Review schedule changes made by Doctors and administrators.')

@section('content')
@php
    $comparisonFields = [
        'schedule' => [
            'day_of_week' => 'Day',
            'start_time' => 'Start Time',
            'end_time' => 'End Time',
            'slot_duration_minutes' => 'Slot Duration',
            'is_active' => 'Status',
        ],
        'break' => [
            'break_start_time' => 'Blocked From',
            'break_end_time' => 'Blocked Until',
            'label' => 'Label',
        ],
        'unavailability' => [
            'date' => 'Date',
            'start_datetime' => 'Starts',
            'end_datetime' => 'Ends',
            'reason' => 'Reason',
            'is_active' => 'Status',
        ],
        'schedule_override' => [
            'date' => 'Date',
            'start_time' => 'Start Time',
            'end_time' => 'End Time',
            'slot_duration_minutes' => 'Slot Duration',
        ],
    ];
    $formatHistoryValue = static function (string $field, mixed $value): string {
        if ($value === null || $value === '') {
            return 'Not set';
        }

        if ($field === 'day_of_week' && is_numeric($value)) {
            return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][(int) $value] ?? (string) $value;
        }

        if ($field === 'is_active') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Active' : 'Inactive';
        }

        if ($field === 'slot_duration_minutes' && is_numeric($value)) {
            return ((int) $value).' minutes';
        }

        if (in_array($field, ['start_time', 'end_time', 'break_start_time', 'break_end_time'], true)) {
            try {
                return \Illuminate\Support\Carbon::parse($value)->format('g:i A');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if ($field === 'date' || $field === 'appointment_date') {
            try {
                return \Illuminate\Support\Carbon::parse($value)->format('M d, Y');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if (str_ends_with($field, '_datetime')) {
            try {
                return \Illuminate\Support\Carbon::parse($value)->format('M d, Y g:i A');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        return (string) $value;
    };
    $normalizeHistoryValue = static function (string $field, mixed $value): mixed {
        if ($field === 'is_active') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        if ($field === 'day_of_week' || $field === 'slot_duration_minutes') {
            return is_numeric($value) ? (int) $value : $value;
        }

        if (in_array($field, ['start_time', 'end_time', 'break_start_time', 'break_end_time'], true)) {
            try {
                return \Illuminate\Support\Carbon::parse($value)->format('H:i:s');
            } catch (\Throwable) {
                return trim((string) $value);
            }
        }

        if ($field === 'date' || $field === 'appointment_date' || str_ends_with($field, '_datetime')) {
            try {
                return \Illuminate\Support\Carbon::parse($value)->toDateTimeString();
            } catch (\Throwable) {
                return trim((string) $value);
            }
        }

        return is_string($value) ? trim($value) : $value;
    };
@endphp
<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Doctor Schedule History</h2>
                <p class="mt-1 text-sm text-slate-600">Schedule, blocked time, and leave changes across all Doctors.</p>
            </div>
            @php
                $scheduleDoctorId = $filters['doctor_profile_id'] ?: $filters['doctor'] ?: ($doctors[0]['id'] ?? null);
            @endphp
            @if ($scheduleDoctorId)
                <a href="{{ route('role.doctors.schedules.index', ['roleSlug' => request()->route('roleSlug'), 'doctor' => $scheduleDoctorId]) }}" class="btn-secondary">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to Schedule
                </a>
            @else
                <a href="{{ route('role.doctors.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to Doctors
                </a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('role.doctor-schedule-history.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card flex min-w-0 flex-nowrap items-center gap-3 overflow-x-auto p-4">
        @if (! empty($filters['doctor']))
            <input type="hidden" name="doctor" value="{{ $filters['doctor'] }}">
        @endif
        <select name="doctor_profile_id" class="input-control h-10 min-w-[10rem] flex-1" aria-label="Filter by doctor">
            <option value="">All Doctors</option>
            @foreach ($doctors as $doctor)
                <option value="{{ $doctor['id'] }}" @selected((string) $filters['doctor_profile_id'] === (string) $doctor['id'])>{{ $doctor['name'] }}</option>
            @endforeach
        </select>
        <select name="record_type" class="input-control h-10 min-w-[10rem] flex-1" aria-label="Filter by record type">
            <option value="">All record types</option>
            @foreach (['schedule' => 'Schedule', 'schedule_override' => 'Date-Specific Schedule', 'break' => 'Break', 'unavailability' => 'Unavailability'] as $key => $label)
                <option value="{{ $key }}" @selected($filters['record_type'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="action" class="input-control h-10 min-w-[8rem] flex-1" aria-label="Filter by action">
            <option value="">All actions</option>
            @foreach (['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted'] as $key => $label)
                <option value="{{ $key }}" @selected($filters['action'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary h-10 shrink-0 whitespace-nowrap px-4">Filter</button>
        <a href="{{ route('role.doctor-schedule-history.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary h-10 shrink-0 whitespace-nowrap px-4">Clear</a>
    </form>

    <section class="surface-card overflow-hidden">
        @if ($history->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4">Doctor</th>
                            <th class="px-5 py-4">Record Type</th>
                            <th class="px-5 py-4">Action</th>
                            <th class="px-5 py-4">Changed By</th>
                            <th class="px-5 py-4">Changed At</th>
                            <th class="px-5 py-4">Values</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($history as $entry)
                            @php
                                $beforeValues = $entry->before_values ?? [];
                                $afterValues = $entry->after_values ?? [];
                                $knownFields = $comparisonFields[$entry->record_type] ?? [];
                                $beforeDisplay = [];
                                $afterDisplay = [];

                                if (in_array($entry->action, ['created', 'updated', 'deactivated', 'reactivated'], true)) {
                                    foreach ($knownFields as $field => $label) {
                                        $hasBefore = array_key_exists($field, $beforeValues);
                                        $hasAfter = array_key_exists($field, $afterValues);
                                        $oldValue = $hasBefore ? $beforeValues[$field] : null;
                                        $newValue = $hasAfter ? $afterValues[$field] : null;

                                        if ($entry->action === 'created' || ! $hasBefore || ! $hasAfter || $normalizeHistoryValue($field, $oldValue) !== $normalizeHistoryValue($field, $newValue)) {
                                            $beforeDisplay[$label] = $hasBefore ? $formatHistoryValue($field, $oldValue) : 'Not set';
                                            $afterDisplay[$label] = $hasAfter ? $formatHistoryValue($field, $newValue) : 'Not set';
                                        }
                                    }
                                } elseif (in_array($entry->action, ['removed', 'deleted'], true)) {
                                    foreach ($knownFields as $field => $label) {
                                        if (array_key_exists($field, $beforeValues)) {
                                            $beforeDisplay[$label] = $formatHistoryValue($field, $beforeValues[$field]);
                                        }
                                    }
                                }

                                $recordTypeLabel = match ($entry->record_type) {
                                    'schedule' => 'Schedule',
                                    'break' => 'Break',
                                    'unavailability' => 'Unavailability',
                                    'schedule_override' => 'Date-Specific Schedule',
                                    default => \Illuminate\Support\Str::headline($entry->record_type),
                                };
                                $actionLabel = match ($entry->action) {
                                    'created' => 'Created',
                                    'removed', 'deleted' => 'Deleted',
                                    'updated', 'deactivated', 'reactivated' => 'Updated',
                                    default => \Illuminate\Support\Str::headline($entry->action),
                                };
                            @endphp
                            <tr class="align-top hover:bg-slate-50/70">
                                <td class="px-5 py-4 text-sm font-semibold text-slate-800">{{ $entry->doctor_name }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $recordTypeLabel }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $actionLabel }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $entry->changedBy?->name ?: 'Unknown user' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-500">{{ $entry->changed_at?->format('M d, Y g:i A') ?: '—' }}</td>
                                <td class="px-5 py-4">
                                    <details class="max-w-xl">
                                        <summary class="cursor-pointer text-sm font-semibold text-[#117D73]">Before / after</summary>
                                        <div class="relative isolate mt-3 overflow-hidden rounded-xl border border-sky-100 bg-gradient-to-br from-sky-50 via-white to-teal-50 p-3 sm:p-4">
                                            <div aria-hidden="true" class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-sky-100/70 blur-2xl"></div>
                                            <div aria-hidden="true" class="pointer-events-none absolute -bottom-12 left-1/3 h-28 w-36 rounded-full bg-teal-100/60 blur-2xl"></div>
                                            <div class="relative grid min-w-0 gap-3 sm:grid-cols-2">
                                                <section class="min-w-0 rounded-lg border border-slate-200/80 bg-white/85 p-3 sm:p-4">
                                                    <h3 class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">Before</h3>
                                                    @if ($entry->action === 'created')
                                                        <p class="text-sm text-slate-600">No previous record</p>
                                                    @elseif ($beforeDisplay !== [])
                                                        <dl class="space-y-2">
                                                            @foreach ($beforeDisplay as $label => $value)
                                                                <div class="grid min-w-0 gap-1 sm:grid-cols-[minmax(6rem,auto)_minmax(0,1fr)] sm:gap-3">
                                                                    <dt class="text-xs font-medium text-slate-500">{{ $label }}</dt>
                                                                    <dd class="min-w-0 break-words text-sm text-slate-800 [overflow-wrap:anywhere]">{{ $value }}</dd>
                                                                </div>
                                                            @endforeach
                                                        </dl>
                                                    @else
                                                        <p class="text-sm text-slate-500">No meaningful values changed</p>
                                                    @endif
                                                </section>
                                                <section class="min-w-0 rounded-lg border border-teal-200/70 bg-white/85 p-3 sm:p-4">
                                                    <h3 class="mb-3 text-xs font-bold uppercase tracking-wide text-[#117D73]">After</h3>
                                                    @if (in_array($entry->action, ['removed', 'deleted'], true))
                                                        <p class="text-sm font-medium text-slate-600">Record deleted</p>
                                                    @elseif ($afterDisplay !== [])
                                                        <dl class="space-y-2">
                                                            @foreach ($afterDisplay as $label => $value)
                                                                <div class="grid min-w-0 gap-1 sm:grid-cols-[minmax(6rem,auto)_minmax(0,1fr)] sm:gap-3">
                                                                    <dt class="text-xs font-medium text-slate-500">{{ $label }}</dt>
                                                                    <dd class="min-w-0 break-words text-sm font-medium text-slate-800 [overflow-wrap:anywhere]">{{ $value }}</dd>
                                                                </div>
                                                            @endforeach
                                                        </dl>
                                                    @else
                                                        <p class="text-sm text-slate-500">No meaningful values changed</p>
                                                    @endif
                                                </section>
                                            </div>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $history->links() }}</div>
        @else
            <div class="px-6 py-14 text-center">
                <h3 class="font-semibold text-slate-900">No schedule changes found</h3>
                <p class="mt-1 text-sm text-slate-500">Try changing or clearing the selected filters.</p>
            </div>
        @endif
    </section>
</div>
@endsection
