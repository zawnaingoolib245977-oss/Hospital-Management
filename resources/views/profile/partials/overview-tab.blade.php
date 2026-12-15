<div x-cloak x-show="activeTab === 'overview'" x-transition.opacity class="grid gap-5 lg:grid-cols-[1.15fr_.85fr]">
    <div class="rounded-3xl border border-neutral-200 bg-white p-6 sm:p-8">
        <p class="text-[11px] uppercase tracking-[0.18em] text-neutral-500">Overview</p>
        <h2 class="mt-3 text-3xl font-medium tracking-tight text-[#0e0e0e]">Your care, at a glance.</h2>
        <p class="mt-3 max-w-xl text-sm leading-6 text-neutral-600">Review upcoming appointments, book a visit, or manage your personal details from one place.</p>

        <div class="mt-7 grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-neutral-200 bg-[#F7FAFA] p-5">
                <div class="text-3xl font-light tracking-tight">{{ $patientUpcomingCount }}</div>
                <div class="mt-2 text-[11px] uppercase tracking-wide text-neutral-500">Upcoming</div>
            </div>
            <div class="rounded-2xl border border-neutral-200 bg-[#F7FAFA] p-5">
                <div class="text-3xl font-light tracking-tight">{{ $patientTotalCount }}</div>
                <div class="mt-2 text-[11px] uppercase tracking-wide text-neutral-500">Total visits</div>
            </div>
            <div class="rounded-2xl border border-neutral-200 bg-[#F7FAFA] p-5">
                <div class="text-lg font-medium">{{ $user->hasVerifiedEmail() ? 'Verified' : 'Pending' }}</div>
                <div class="mt-2 text-[11px] uppercase tracking-wide text-neutral-500">Email status</div>
            </div>
        </div>

        <div class="mt-7 flex flex-wrap gap-3">
            <button type="button" x-on:click="activeTab = 'booking'" class="btn-syn rounded-full bg-[#0e0e0e] px-6 py-3 text-[11px] font-medium uppercase tracking-wide text-white">Book an appointment</button>
            <button type="button" x-on:click="activeTab = 'profile'" class="btn-syn rounded-full border border-neutral-300 px-6 py-3 text-[11px] font-medium uppercase tracking-wide">Update profile</button>
        </div>
    </div>

    <div class="rounded-3xl border border-neutral-200 bg-white p-6">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-medium tracking-tight">Upcoming appointments</h3>
            <span class="text-[11px] text-neutral-500">Next 3</span>
        </div>
        <div class="mt-5 space-y-3">
            @forelse ($patientUpcomingAppointments as $appointment)
                @php
                    $appointmentDoctor = $appointment->doctorProfile?->staff?->user?->name
                        ?: ($appointment->doctorProfile?->staff?->full_name ?: 'Doctor');
                @endphp
                <div class="rounded-2xl border border-neutral-200 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium">{{ $appointmentDoctor }}</p>
                            <p class="mt-1 text-xs text-neutral-500">{{ $appointment->appointment_date?->format('M d, Y') }} &middot; {{ \Illuminate\Support\Carbon::parse($appointment->start_time)->format('g:i A') }}</p>
                        </div>
                        <span class="rounded-full bg-neutral-100 px-2.5 py-1 text-[10px] uppercase tracking-wide text-neutral-600">{{ $appointment->statusOption?->name ?: 'Pending' }}</span>
                    </div>
                    <p class="mt-2 text-[11px] text-neutral-400">{{ $appointment->appointment_code }}</p>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-neutral-300 px-5 py-10 text-center text-sm text-neutral-500">No upcoming appointments yet.</div>
            @endforelse
        </div>
    </div>
</div>
