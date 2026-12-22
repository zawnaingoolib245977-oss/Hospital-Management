@extends('layouts.app')

@section('title', 'Review Guest Appointment Request')

@section('content')
@php($submittedDemographics = $pending->submittedDemographics())
@php($canReviewRequest = $pending->review_status === \App\Models\GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING && $pending->review_expires_at?->isFuture())
<div class="mx-auto max-w-4xl space-y-5">
    <div class="flex items-center justify-between">
        <div><h1 class="text-2xl font-bold text-slate-900">Guest Appointment Request</h1><p class="text-sm text-slate-600">Review before confirmation or rejection.</p></div>
        <a href="{{ route('role.guest-pending-bookings.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary inline-flex items-center gap-2">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to queue
        </a>
    </div>

    @if(session('error'))<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif

    <div class="grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Guest details</h2><dl class="mt-3 space-y-2 text-sm"><div><dt class="text-slate-500">Name</dt><dd>{{ $pending->submitted_full_name }}</dd></div><div><dt class="text-slate-500">Phone</dt><dd>{{ $submittedPhone ?? '—' }}</dd></div><div><dt class="text-slate-500">Email</dt><dd>{{ $submittedEmail ?? '—' }}</dd></div><div><dt class="text-slate-500">Reason</dt><dd>{{ $pending->reason ?? '—' }}</dd></div></dl></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">Requested appointment</h2><dl class="mt-3 space-y-2 text-sm"><div><dt class="text-slate-500">Doctor</dt><dd>{{ $pending->doctorProfile?->staff?->full_name ?? '—' }}</dd></div><div><dt class="text-slate-500">Date</dt><dd>{{ $pending->appointment_date->format('Y-m-d') }}</dd></div><div><dt class="text-slate-500">Time</dt><dd>{{ $pending->start_time }}–{{ $pending->end_time }}</dd></div><div><dt class="text-slate-500">Identity match</dt><dd class="font-medium">{{ $pending->match_status }}</dd></div></dl></div>
    </div>

    @if ($canReviewRequest)
    <form method="POST" action="{{ route('role.guest-pending-bookings.confirm', ['roleSlug' => request()->route('roleSlug'), 'pending' => $pending->id]) }}" class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        @csrf
        <h2 class="font-semibold">Confirm appointment</h2>
        <div class="flex gap-6 text-sm">
            <label><input type="radio" name="patient_mode" value="existing" @checked(old('patient_mode', 'existing') === 'existing')> Select existing Patient</label>
            <label><input type="radio" name="patient_mode" value="new" @checked(old('patient_mode') === 'new')> Create new Patient</label>
        </div>

        <div data-patient-existing class="{{ old('patient_mode', 'existing') === 'existing' ? '' : 'hidden' }}">
            <p class="text-sm text-slate-600">Select a matching existing patient (found by identity match). The selected patient's ID is used internally.</p>

            @if(($identityCandidates ?? collect())->isEmpty())
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                    No existing patient identity-match candidates were found. Use "Create new Patient" to continue.
                </div>
            @else
                <div class="mt-3 overflow-x-auto rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-slate-600">
                            <tr>
                                <th class="px-3 py-2">Select</th>
                                <th class="px-3 py-2">Patient Name</th>
                                <th class="px-3 py-2">Patient Code</th>
                                <th class="px-3 py-2">Phone</th>
                                <th class="px-3 py-2">Email</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($identityCandidates as $candidate)
                                <tr>
                                    <td class="px-3 py-2">
                                        <input
                                            type="radio"
                                            name="patient_id"
                                            value="{{ $candidate->id }}"
                                            @checked((string) old('patient_id') === (string) $candidate->id)
                                            required
                                        >
                                    </td>
                                    <td class="px-3 py-2 font-medium text-slate-900">{{ $candidate->full_name }}</td>
                                    <td class="px-3 py-2">{{ $candidate->patient_code ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $candidate->phone ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $candidate->email ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @error('patient_id')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div data-patient-new class="{{ old('patient_mode') === 'new' ? 'grid gap-3 md:grid-cols-2' : 'hidden grid gap-3 md:grid-cols-2' }}">
            <div><label class="text-sm">Full name</label><input name="full_name" value="{{ old('full_name', $pending->submitted_full_name) }}" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div>
                <label class="text-sm" for="new-patient-date-of-birth">Date of birth</label>
                <input id="new-patient-date-of-birth" name="date_of_birth" type="date" max="{{ now()->toDateString() }}" value="{{ old('date_of_birth', $submittedDemographics['date_of_birth'] ?? '') }}" class="mt-1 w-full rounded-lg border-slate-300">
                @error('date_of_birth')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="text-sm" for="new-patient-gender">Gender</label>
                <select id="new-patient-gender" name="gender_option_id" class="mt-1 w-full rounded-lg border-slate-300">
                    <option value="">Select gender</option>
                    @foreach ($genderOptions as $gender)
                        <option value="{{ $gender->id }}" @selected((string) old('gender_option_id', $submittedDemographics['gender_option_id'] ?? '') === (string) $gender->id)>{{ $gender->label ?: $gender->value }}</option>
                    @endforeach
                </select>
                @error('gender_option_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div><label class="text-sm">Phone</label><input name="phone" value="{{ old('phone', $submittedPhone) }}" class="mt-1 w-full rounded-lg border-slate-300"></div>
            <div><label class="text-sm">Email</label><input name="email" value="{{ old('email', $submittedEmail) }}" class="mt-1 w-full rounded-lg border-slate-300"></div>
        </div>

        <button class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white">Confirm and create Appointment</button>
    </form>

    <form method="POST" action="{{ route('role.guest-pending-bookings.reject', ['roleSlug' => request()->route('roleSlug'), 'pending' => $pending->id]) }}" class="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
        @csrf
        <h2 class="font-semibold">Reject request</h2>
        <textarea name="rejection_reason" required minlength="3" maxlength="1000" class="w-full rounded-lg border-slate-300" placeholder="Required rejection reason"></textarea>
        <button class="rounded-lg bg-red-700 px-4 py-2 text-sm font-medium text-white">Reject request</button>
    </form>
    @endif
</div>
<script>
(() => {
    const radios = Array.from(document.querySelectorAll('input[name="patient_mode"]'));
    const existing = document.querySelector('[data-patient-existing]');
    const createNew = document.querySelector('[data-patient-new]');
    const patientRadios = Array.from(document.querySelectorAll('input[name="patient_id"]'));
    const demographicInputs = [
        document.getElementById('new-patient-date-of-birth'),
        document.getElementById('new-patient-gender'),
    ].filter(Boolean);

    function sync() {
        const mode = (radios.find((radio) => radio.checked) || {}).value || 'existing';
        const isExisting = mode === 'existing';
        existing.classList.toggle('hidden', !isExisting);
        createNew.classList.toggle('hidden', isExisting);
        patientRadios.forEach((input) => {
            input.disabled = !isExisting;
            input.required = isExisting;
        });
        demographicInputs.forEach((input) => {
            input.disabled = isExisting;
            input.required = !isExisting;
        });
    }

    radios.forEach((radio) => radio.addEventListener('change', sync));
    sync();
})();
</script>
@endsection
