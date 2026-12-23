@extends('layouts.app')

@section('title', 'Appointment Details')
@section('description', 'Review appointment information and status history.')

@section('content')
@php
    $statusKey = $appointment->statusOption?->key;
    $statusLabel = $appointment->statusOption?->label ?: ($appointment->statusOption?->value ?: 'Unknown');
    $patient = $appointment->patient;
    $doctor = $appointment->doctorProfile;
    $visit = $appointment->visit;
    $doctorName = $doctor?->staff?->name ?: 'Unknown Doctor';
    $departmentName = $doctor?->staff?->department?->name ?: 'Not assigned';
    $statusClasses = match ($statusKey) {
        'cancelled', 'rejected' => 'bg-rose-50 text-rose-700',
        'confirmed' => 'bg-sky-50 text-sky-700',
        'completed' => 'bg-emerald-50 text-emerald-700',
        'no_show' => 'bg-amber-50 text-amber-700',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <span class="font-mono text-lg font-bold text-slate-900">{{ $appointment->appointment_code }}</span>
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses }}">{{ $statusLabel }}</span>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($visit && $visit->statusOption?->key === 'waiting')
                    @can('start', [\App\Models\Consultation::class, $visit])
                        <form method="POST" action="{{ route('role.consultations.start', ['roleSlug' => request()->route('roleSlug'), 'patientVisit' => $visit->id]) }}">
                            @csrf
                            <button type="submit" class="btn-primary">Start Consultation</button>
                        </form>
                    @endcan
                @endif

                <a href="{{ route('role.appointments.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Back to Appointments
                </a>

                @if ($visit?->consultation)
                    @can('view', $visit->consultation)
                        <a href="{{ route('role.consultations.show', ['roleSlug' => request()->route('roleSlug'), 'consultation' => $visit->consultation->id]) }}" class="btn-secondary">
                            View Consultation
                        </a>
                    @endcan
                @endif

                @if ($statusKey === 'pending')
                    @can('appointments.update')
                        <form method="POST" action="{{ route('role.appointments.confirm', ['roleSlug' => request()->route('roleSlug'), 'appointment' => $appointment->id]) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-primary">Confirm</button>
                        </form>
                    @endcan
                    @can('appointments.update')
                        <form method="POST" action="{{ route('role.appointments.reject', ['roleSlug' => request()->route('roleSlug'), 'appointment' => $appointment->id]) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="rejection_reason" required minlength="3" maxlength="1000" class="input-control w-44" placeholder="Rejection reason">
                            <button type="submit" class="btn-secondary text-rose-700">Reject</button>
                        </form>
                    @endcan
                @endif

                @if ($statusKey === 'confirmed')
                    @if (! $appointment->checked_in_at)
                        @can('visits.create')
                            <form method="POST" action="{{ route('role.appointments.check-in', ['roleSlug' => request()->route('roleSlug'), 'appointment' => $appointment->id]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-primary">Check In</button>
                            </form>
                        @endcan
                    @endif

                    @can('appointments.update')
                        <form method="POST" action="{{ route('role.appointments.complete', ['roleSlug' => request()->route('roleSlug'), 'appointment' => $appointment->id]) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-primary">Complete</button>
                        </form>
                        @if (! $appointment->checked_in_at && ! $visit?->checked_in_at && ! $visit?->consultation && app(\App\Services\Appointment\PendingAppointmentExpiration::class)->hasScheduledEndPassed($appointment))
                            <form method="POST" action="{{ route('role.appointments.no-show', ['roleSlug' => request()->route('roleSlug'), 'appointment' => $appointment->id]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-secondary">Mark as No Show</button>
                            </form>
                        @endif
                    @endcan
                @endif

                @if (in_array($statusKey, ['pending', 'confirmed'], true))
                    @can('appointments.cancel')
                        <form method="POST" action="{{ route('role.appointments.cancel', ['roleSlug' => request()->route('roleSlug'), 'appointment' => $appointment->id]) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="cancellation_reason" required maxlength="1000" class="input-control w-44" placeholder="Cancellation reason">
                            <button type="submit" class="btn-secondary text-rose-700">Cancel</button>
                        </form>
                    @endcan
                @endif
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900">Appointment Information</h2>
            <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Appointment Code</dt><dd class="mt-1 font-mono font-semibold text-slate-800">{{ $appointment->appointment_code }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Booking Channel</dt><dd class="mt-1 font-semibold text-slate-800">{{ ucwords(str_replace('_', ' ', $appointment->booking_channel ?: 'Not recorded')) }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Department</dt><dd class="mt-1 font-semibold text-slate-800">{{ $departmentName }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Appointment Date</dt><dd class="mt-1 font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Time</dt><dd class="mt-1 font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($appointment->start_time)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($appointment->end_time)->format('g:i A') }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created Date</dt><dd class="mt-1 font-semibold text-slate-800">{{ $appointment->created_at ? \Illuminate\Support\Carbon::parse($appointment->created_at)->format('M d, Y g:i A') : '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Appointment Reason</dt><dd class="mt-1 text-slate-800">{{ $appointment->reason ?: 'No reason provided' }}</dd></div>
            </dl>
        </section>

        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900">Patient & Doctor</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Patient</p>
                    <p class="mt-2 font-semibold text-slate-800">{{ $patient?->full_name ?: 'Unknown Patient' }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $patient?->patient_code ?: 'No patient code' }}</p>
                    @if ($patient?->phone)<p class="mt-1 text-sm text-slate-500">{{ $patient->phone }}</p>@endif
                    @if ($patient?->email)<p class="mt-1 text-sm text-slate-500">{{ $patient->email }}</p>@endif
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Doctor</p>
                    <p class="mt-2 font-semibold text-slate-800">{{ $doctorName }}</p>
                    @if ($doctor?->license_number)<p class="mt-1 text-sm text-slate-500">License: {{ $doctor->license_number }}</p>@endif
                    @if ($doctor?->specialization)<p class="mt-1 text-sm text-slate-500">{{ $doctor->specialization }}</p>@endif
                </div>
            </div>
        </section>
    </div>

    @if ($visit)
        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900">Patient Visit</h2>
            <dl class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Queue Number</dt>
                    <dd class="mt-1">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-[#E9F5F4] text-sm font-bold text-[#117D73]">{{ $visit->queue_number }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Visit Date</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $visit->visit_date ? $visit->visit_date->format('M d, Y') : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Visit Status</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $visit->statusOption?->label ?: ($visit->statusOption?->value ?: 'Unknown') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Checked-in Time</dt>
                    <dd class="mt-1 font-semibold text-slate-800">{{ $visit->checked_in_at ? $visit->checked_in_at->format('M d, Y g:i A') : '—' }}</dd>
                </div>
            </dl>
        </section>
    @endif

    @if ($appointment->confirmed_at || $appointment->cancelled_at || $appointment->rejected_at || $appointment->completed_at || $appointment->no_show_at)
        <section class="surface-card p-6">
            <h2 class="text-base font-bold text-slate-900">Lifecycle Information</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @if ($appointment->confirmed_at)
                    <div class="rounded-xl border border-sky-100 bg-sky-50/60 p-4">
                        <p class="text-xs font-bold uppercase text-sky-700">Confirmed</p>
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $appointment->confirmedBy?->name ?: 'System' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($appointment->confirmed_at)->format('M d, Y g:i A') }}</p>
                    </div>
                @endif
                @if ($appointment->rejected_at)
                    <div class="rounded-xl border border-rose-100 bg-rose-50/60 p-4">
                        <p class="text-xs font-bold uppercase text-rose-700">Rejected</p>
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $appointment->rejectedBy?->name ?: 'System' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $appointment->rejected_at->format('M d, Y g:i A') }}</p>
                        @if ($appointment->rejection_reason)<p class="mt-2 text-sm text-slate-600">{{ $appointment->rejection_reason }}</p>@endif
                    </div>
                @endif
                @if ($appointment->cancelled_at)
                    <div class="rounded-xl border border-rose-100 bg-rose-50/60 p-4">
                        <p class="text-xs font-bold uppercase text-rose-700">Cancelled</p>
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $appointment->cancelledBy?->name ?: 'System' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($appointment->cancelled_at)->format('M d, Y g:i A') }}</p>
                        @if ($appointment->cancellation_reason)<p class="mt-2 text-sm text-slate-600">{{ $appointment->cancellation_reason }}</p>@endif
                    </div>
                @endif
                @if ($appointment->completed_at)
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-4">
                        <p class="text-xs font-bold uppercase text-emerald-700">Completed</p>
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $appointment->completedBy?->name ?: 'System' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($appointment->completed_at)->format('M d, Y g:i A') }}</p>
                    </div>
                @endif
                @if ($appointment->no_show_at)
                    <div class="rounded-xl border border-amber-100 bg-amber-50/60 p-4">
                        <p class="text-xs font-bold uppercase text-amber-700">No Show</p>
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $appointment->noShowBy?->name ?: 'System' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($appointment->no_show_at)->format('M d, Y g:i A') }}</p>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section class="surface-card overflow-hidden">
        <div class="border-b border-slate-100 px-6 py-5"><h2 class="text-base font-bold text-slate-900">Status History</h2></div>
        @if ($appointment->statusHistories->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left">
                    <thead><tr class="table-heading border-b border-slate-100"><th class="px-6 py-4">Previous Status</th><th class="px-6 py-4">New Status</th><th class="px-6 py-4">Action</th><th class="px-6 py-4">Reason</th><th class="px-6 py-4">Changed By</th><th class="px-6 py-4">Changed Date & Time</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($appointment->statusHistories as $history)
                            <tr>
                                <td class="px-6 py-4 text-sm text-slate-700">{{ $history->fromStatusOption?->label ?: ($history->fromStatusOption?->value ?: '—') }}</td>
                                <td class="px-6 py-4 text-sm font-semibold text-slate-800">{{ $history->toStatusOption?->label ?: ($history->toStatusOption?->value ?: '—') }}</td>
                                <td class="px-6 py-4 text-sm text-slate-700">{{ ucwords(str_replace('_', ' ', $history->action ?: '—')) }}</td>
                                <td class="px-6 py-4 text-sm text-slate-600">{{ $history->reason ?: '—' }}</td>
                                <td class="px-6 py-4 text-sm text-slate-700">{{ $history->changedBy?->name ?: 'System' }}</td>
                                <td class="px-6 py-4 text-sm text-slate-500">{{ $history->changed_at ? \Illuminate\Support\Carbon::parse($history->changed_at)->format('M d, Y g:i A') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="px-6 py-10 text-center text-sm text-slate-500">No status history is available.</div>
        @endif
    </section>
</div>
@endsection
