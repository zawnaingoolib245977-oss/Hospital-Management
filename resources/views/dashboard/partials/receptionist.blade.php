@php
    $roleSlug = request()->route('roleSlug');
    $permissions = $receptionistDashboardSection['permissions'] ?? [];
    $todayDate = $receptionistDashboardSection['today'] ?? now()->toDateString();

    $canViewAppointments = (bool) ($permissions['appointments_view'] ?? false);
    $canCreateAppointments = (bool) ($permissions['appointments_create'] ?? false);
    $canUpdateAppointments = (bool) ($permissions['appointments_update'] ?? false);
    $canViewVisits = (bool) ($permissions['visits_view'] ?? false);
    $canCheckInVisits = (bool) ($permissions['visits_create'] ?? false);
    $canViewPatients = (bool) ($permissions['patients_view'] ?? false);
    $canCreatePatients = (bool) ($permissions['patients_create'] ?? false);

    $todayAppointments = $todayAppointments ?? collect();
    $todayWaitingVisits = $todayWaitingVisits ?? collect();
    $todayInConsultationVisits = $todayInConsultationVisits ?? collect();
    $pendingGuestBookings = $pendingGuestBookings ?? collect();
    $recentPatients = $recentPatients ?? collect();

    $awaitingCheckInCount = (int) ($awaitingCheckInCount ?? 0);
    $checkedInCount = (int) ($checkedInCount ?? 0);
    $waitingCount = (int) ($waitingCount ?? 0);
    $inConsultationCount = (int) ($inConsultationCount ?? 0);
    $pendingGuestBookingCount = (int) ($pendingGuestBookingCount ?? 0);
    $totalPatients = (int) ($totalPatients ?? 0);
    $todayRegisteredPatientsCount = (int) ($todayRegisteredPatientsCount ?? 0);
    $upcomingAppointmentsCount = (int) ($upcomingAppointmentsCount ?? 0);
@endphp

{{-- Receptionist Quick Actions --}}
@if ($canCreateAppointments || $canCreatePatients || $canViewAppointments || $canViewPatients)
    <section class="surface-card flex flex-wrap items-center justify-between gap-3 px-5 py-4" aria-label="Receptionist quick actions">
        <div>
            <h2 class="text-sm font-bold text-slate-800">Front Desk Quick Actions</h2>
            <p class="mt-0.5 text-xs text-slate-500">Manage bookings, patient registration, check-ins, and guest requests</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @can('appointments.create')
                <a href="{{ route('role.appointments.create', ['roleSlug' => $roleSlug]) }}" class="btn-primary text-xs">
                    <x-icon name="plus" class="h-4 w-4" />
                    New Appointment
                </a>
            @endcan

            @can('patients.create')
                <a href="{{ route('role.patients.create', ['roleSlug' => $roleSlug]) }}" class="btn-secondary text-xs">
                    <x-icon name="plus" class="h-4 w-4" />
                    Register Patient
                </a>
            @endcan

            @can('appointments.view')
                <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}" class="btn-secondary text-xs">
                    <x-icon name="calendar-check" class="h-4 w-4" />
                    Appointments
                </a>

                <a href="{{ route('role.guest-pending-bookings.index', ['roleSlug' => $roleSlug]) }}" class="btn-secondary text-xs">
                    <x-icon name="mail" class="h-4 w-4" />
                    Guest Requests
                    @if ($pendingGuestBookingCount > 0)
                        <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700">
                            {{ $pendingGuestBookingCount }}
                        </span>
                    @endif
                </a>
            @endcan

            @can('patients.view')
                <a href="{{ route('role.patients.index', ['roleSlug' => $roleSlug]) }}" class="btn-secondary text-xs">
                    <x-icon name="contact-round" class="h-4 w-4" />
                    Patients
                </a>
            @endcan
        </div>
    </section>
@endif

{{-- Appointment Statistics & Check-In Status --}}
@if ($canViewAppointments)
    <section aria-labelledby="receptionist-appointments-heading" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 id="receptionist-appointments-heading" class="text-base font-bold tracking-tight text-slate-800">
                    Today's Appointments &amp; Check-In Status
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    Hospital-wide appointment breakdown and check-in progress for {{ \Illuminate\Support\Carbon::parse($todayDate)->format('M d, Y') }}
                </p>
            </div>

            <a href="{{ route('role.appointments.index', ['roleSlug' => $roleSlug]) }}"
               class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#117D73] hover:text-[#07345F]">
                View appointments
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-8">
            @foreach ([
                ['label' => 'Total', 'value' => $todayAppointmentSummary['total'] ?? 0, 'badge' => 'text-[#07345F]'],
                ['label' => 'Pending', 'value' => $todayAppointmentSummary['pending'] ?? 0, 'badge' => 'text-amber-600'],
                ['label' => 'Confirmed', 'value' => $todayAppointmentSummary['confirmed'] ?? 0, 'badge' => 'text-indigo-600'],
                ['label' => 'Awaiting Check-In', 'value' => $awaitingCheckInCount, 'badge' => 'text-amber-600'],
                ['label' => 'Checked In', 'value' => $checkedInCount, 'badge' => 'text-emerald-600'],
                ['label' => 'Completed', 'value' => $todayAppointmentSummary['completed'] ?? 0, 'badge' => 'text-emerald-600'],
                ['label' => 'Cancelled', 'value' => $todayAppointmentSummary['cancelled'] ?? 0, 'badge' => 'text-rose-600'],
                ['label' => 'No Show', 'value' => $todayAppointmentSummary['no_show'] ?? 0, 'badge' => 'text-violet-600'],
            ] as $summary)
                <article class="rounded-xl border border-slate-200/80 bg-white px-4 py-3 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">{{ $summary['label'] }}</p>
                    <p class="mt-1 text-xl font-bold tabular-nums {{ $summary['badge'] }}">{{ number_format((int) $summary['value']) }}</p>
                </article>
            @endforeach
        </div>

        {{-- Today's Appointment Check-In Desk --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <x-icon name="calendar-check" class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Today's Schedule &amp; Check-In Desk</h3>
                        <p class="mt-1 text-xs text-slate-500">Confirm pending bookings and check in arriving patients</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                        {{ $awaitingCheckInCount }} awaiting check-in
                    </span>
                    <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                        {{ $checkedInCount }} checked in
                    </span>
                </div>
            </div>

            @if ($todayAppointments->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[54rem] text-left">
                        <thead class="bg-slate-50/80">
                            <tr class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <th class="px-5 py-3.5 sm:px-6">Time &amp; Code</th>
                                <th class="px-5 py-3.5">Patient</th>
                                <th class="px-5 py-3.5">Doctor &amp; Department</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5">Check-In</th>
                                <th class="px-5 py-3.5 text-right sm:px-6">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($todayAppointments as $appointment)
                                @php
                                    $statusKey = $appointment->statusOption?->key;
                                    $statusLabel = $appointment->statusOption?->label ?: ($appointment->statusOption?->value ?: 'Unknown');
                                    $doctorName = $appointment->doctorProfile?->staff?->name ?: 'Not assigned';
                                    $departmentName = $appointment->doctorProfile?->staff?->department?->name ?: 'Unassigned';
                                    $isCheckedIn = $appointment->checked_in_at !== null || $appointment->visit !== null;
                                    $statusClasses = match ($statusKey) {
                                        'cancelled' => 'bg-rose-50 text-rose-700',
                                        'confirmed' => 'bg-indigo-50 text-indigo-700',
                                        'completed' => 'bg-emerald-50 text-emerald-700',
                                        'no_show' => 'bg-amber-50 text-amber-700',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="px-5 py-4 sm:px-6">
                                        <p class="text-sm font-semibold text-slate-800">
                                            {{ \Illuminate\Support\Carbon::parse($appointment->start_time)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($appointment->end_time)->format('g:i A') }}
                                        </p>
                                        <p class="mt-1 font-mono text-xs text-slate-500">{{ $appointment->appointment_code }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-sm font-semibold text-slate-800">{{ $appointment->patient?->full_name ?: 'Unknown Patient' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $appointment->patient?->patient_code ?: '—' }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-sm font-medium text-slate-700">{{ $doctorName }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $departmentName }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                                            {{ $statusLabel }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($isCheckedIn)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                                Checked In
                                            </span>
                                            @if ($appointment->visit?->queue_number)
                                                <p class="mt-1 text-xs text-slate-500">Queue #{{ $appointment->visit->queue_number }}</p>
                                            @endif
                                        @elseif ($statusKey === 'confirmed')
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                                Awaiting Check-In
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right sm:px-6">
                                        <div class="flex justify-end gap-2">
                                            @if ($statusKey === 'pending' && $canUpdateAppointments)
                                                @can('appointments.update')
                                                    <form method="POST" action="{{ route('role.appointments.confirm', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn-primary px-3 py-1.5 text-xs">Confirm</button>
                                                    </form>
                                                @endcan
                                            @endif

                                            @if ($statusKey === 'confirmed' && ! $isCheckedIn && $canCheckInVisits)
                                                @can('visits.create')
                                                    <form method="POST" action="{{ route('role.appointments.check-in', ['roleSlug' => $roleSlug, 'appointment' => $appointment->id]) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn-primary px-3 py-1.5 text-xs">Check In</button>
                                                    </form>
                                                @endcan
                                            @endif

                                            <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'id' => $appointment->id]) }}"
                                               class="icon-button"
                                               title="View appointment">
                                                <x-icon name="arrow-up-right" class="h-4 w-4" />
                                            </a>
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
                    <p class="mt-3 text-sm font-semibold text-slate-700">No appointments scheduled for today</p>
                    <p class="mt-1 text-xs text-slate-500">New bookings for today will appear here.</p>
                </div>
            @endif
        </div>
    </section>
@endif

{{-- Today's Patient Queue (Waiting & In Consultation) --}}
@if ($canViewVisits)
    <section class="grid gap-6 xl:grid-cols-2" aria-labelledby="receptionist-queue-heading">
        {{-- Waiting Queue --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <x-icon name="users-round" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 id="receptionist-queue-heading" class="text-sm font-bold text-slate-800">Today's Waiting Queue</h2>
                        <p class="mt-1 text-xs text-slate-500">Checked-in patients waiting across all doctors</p>
                    </div>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                    {{ $waitingCount }} waiting
                </span>
            </div>

            @if ($todayWaitingVisits->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($todayWaitingVisits as $visit)
                        @php
                            $doctorName = $visit->doctorProfile?->staff?->name ?: 'Not assigned';
                            $departmentName = $visit->doctorProfile?->staff?->department?->name ?: 'Unassigned';
                        @endphp
                        <div class="flex items-center justify-between gap-3 px-5 py-4 transition hover:bg-slate-50/70">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#E9F5F4] text-sm font-bold text-[#117D73]">
                                    {{ $visit->queue_number }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">
                                        {{ $visit->patient?->full_name ?: 'Unknown Patient' }}
                                    </p>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">
                                        {{ $doctorName }} · {{ $departmentName }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-3">
                                <div class="text-right">
                                    <p class="font-mono text-xs text-slate-600">{{ $visit->visit_code }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">
                                        {{ $visit->checked_in_at ? $visit->checked_in_at->format('g:i A') : '—' }}
                                    </p>
                                </div>

                                @if ($canViewAppointments && $visit->appointment)
                                    <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'id' => $visit->appointment->id]) }}"
                                       class="icon-button"
                                       title="View appointment">
                                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-5 py-12 text-center">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <x-icon name="users-round" class="h-5 w-5" />
                    </span>
                    <p class="mt-3 text-sm font-semibold text-slate-700">No waiting patients</p>
                    <p class="mt-1 text-xs text-slate-500">Checked-in patients waiting to be seen will appear here.</p>
                </div>
            @endif
        </div>

        {{-- In Consultation Queue --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <x-icon name="stethoscope" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Currently In Consultation</h2>
                        <p class="mt-1 text-xs text-slate-500">Active patient visits currently with a doctor</p>
                    </div>
                </div>
                <span class="rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">
                    {{ $inConsultationCount }} active
                </span>
            </div>

            @if ($todayInConsultationVisits->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($todayInConsultationVisits as $visit)
                        @php
                            $doctorName = $visit->doctorProfile?->staff?->name ?: 'Not assigned';
                            $departmentName = $visit->doctorProfile?->staff?->department?->name ?: 'Unassigned';
                        @endphp
                        <div class="flex items-center justify-between gap-3 px-5 py-4 transition hover:bg-slate-50/70">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-sm font-bold text-indigo-700">
                                    {{ $visit->queue_number }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">
                                        {{ $visit->patient?->full_name ?: 'Unknown Patient' }}
                                    </p>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">
                                        {{ $doctorName }} · {{ $departmentName }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-3">
                                <div class="text-right">
                                    <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700">
                                        In Consultation
                                    </span>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Checked in {{ $visit->checked_in_at ? $visit->checked_in_at->format('g:i A') : '—' }}
                                    </p>
                                </div>

                                @if ($canViewAppointments && $visit->appointment)
                                    <a href="{{ route('role.appointments.show', ['roleSlug' => $roleSlug, 'id' => $visit->appointment->id]) }}"
                                       class="icon-button"
                                       title="View appointment">
                                        <x-icon name="arrow-up-right" class="h-4 w-4" />
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-5 py-12 text-center">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <x-icon name="stethoscope" class="h-5 w-5" />
                    </span>
                    <p class="mt-3 text-sm font-semibold text-slate-700">No active consultations</p>
                    <p class="mt-1 text-xs text-slate-500">Patients currently in consultation will appear here.</p>
                </div>
            @endif
        </div>
    </section>
@endif

{{-- Pending Guest Bookings & 7-Day Appointment Trend --}}
@if ($canViewAppointments)
    <section class="grid gap-6 xl:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
        {{-- Pending Guest Bookings --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                        <x-icon name="mail" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Pending Guest Bookings</h2>
                        <p class="mt-1 text-xs text-slate-500">OTP-verified guest requests awaiting front-desk review</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">
                        {{ $pendingGuestBookingCount }} pending
                    </span>
                    <a href="{{ route('role.guest-pending-bookings.index', ['roleSlug' => $roleSlug]) }}"
                       class="inline-flex items-center gap-1 text-xs font-semibold text-[#117D73] hover:text-[#07345F]">
                        Review queue
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            </div>

            @if ($pendingGuestBookings->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($pendingGuestBookings as $pending)
                        @php
                            $doctorName = $pending->doctorProfile?->staff?->name ?: 'Not assigned';
                            $departmentName = $pending->doctorProfile?->staff?->department?->name ?: 'Unassigned';
                        @endphp
                        <div class="flex items-center justify-between gap-3 px-5 py-4 transition hover:bg-slate-50/70">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="truncate text-sm font-semibold text-slate-800">
                                        {{ $pending->submitted_full_name }}
                                    </p>
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                        {{ ucwords(str_replace('_', ' ', (string) $pending->match_status)) }}
                                    </span>
                                </div>
                                <p class="mt-1 truncate text-xs text-slate-500">
                                    {{ $doctorName }} · {{ $departmentName }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ $pending->appointment_date?->format('M d, Y') }} ·
                                    {{ \Illuminate\Support\Carbon::parse($pending->start_time)->format('g:i A') }}–{{ \Illuminate\Support\Carbon::parse($pending->end_time)->format('g:i A') }}
                                </p>
                            </div>

                            <a href="{{ route('role.guest-pending-bookings.show', ['roleSlug' => $roleSlug, 'pending' => $pending->id]) }}"
                               class="btn-secondary shrink-0 px-3 py-1.5 text-xs">
                                Review
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="px-5 py-12 text-center">
                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <x-icon name="check-circle" class="h-5 w-5" />
                    </span>
                    <p class="mt-3 text-sm font-semibold text-slate-700">No pending guest requests</p>
                    <p class="mt-1 text-xs text-slate-500">Verified guest booking requests needing review will appear here.</p>
                </div>
            @endif
        </div>

        {{-- Seven-Day Appointment Trend --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Appointment Trend</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Scheduled appointments across the next 7 days ({{ number_format($upcomingAppointmentsCount) }} upcoming after today)
                    </p>
                </div>

                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-[#117D73]">
                    <x-icon name="chart-no-axes-combined" class="h-5 w-5" />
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
                                class="w-full max-w-9 rounded-t-lg transition-all duration-300 {{ $day->date === $todayDate ? 'bg-[#117D73]' : 'bg-[#A9E0E3]' }}"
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
    </section>
@endif

{{-- Recently Registered Patients --}}
@if ($canViewPatients)
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" aria-labelledby="receptionist-patients-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5 sm:px-6">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-[#117D73]">
                    <x-icon name="contact-round" class="h-5 w-5" />
                </span>

                <div>
                    <h2 id="receptionist-patients-heading" class="text-sm font-bold text-slate-800">Recently Registered Patients</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ number_format($todayRegisteredPatientsCount) }} registered today · {{ number_format($totalPatients) }} total patients
                    </p>
                </div>
            </div>

            <a href="{{ route('role.patients.index', ['roleSlug' => $roleSlug]) }}"
               class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#117D73] hover:text-[#07345F]">
                View all patients
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        @if ($recentPatients->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[42rem] text-left">
                    <thead class="bg-slate-50/80">
                        <tr class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3.5 sm:px-6">Patient</th>
                            <th class="px-5 py-3.5">Patient ID</th>
                            <th class="px-5 py-3.5">Contact</th>
                            <th class="px-5 py-3.5 text-right sm:px-6">Registered</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentPatients as $patient)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-4 sm:px-6">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-teal-50 text-sm font-bold text-[#117D73]">
                                            {{ strtoupper(substr($patient->full_name ?: 'P', 0, 1)) }}
                                        </span>

                                        <a href="{{ route('role.patients.show', ['roleSlug' => $roleSlug, 'patient' => $patient->id]) }}"
                                           class="text-sm font-semibold text-slate-800 hover:text-[#117D73]">
                                            {{ $patient->full_name }}
                                        </a>
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-xs font-medium text-slate-600">
                                        {{ $patient->patient_code }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-xs text-slate-600">
                                    {{ $patient->phone ?: ($patient->email ?: '—') }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-xs text-slate-500 sm:px-6">
                                    {{ $patient->created_at ? \Illuminate\Support\Carbon::parse($patient->created_at)->format('M d, Y') : '—' }}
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
