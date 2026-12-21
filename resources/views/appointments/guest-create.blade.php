@extends('layouts.public')

@section('title', 'Guest Appointment Booking')

@section('content')
@php
    $dateOptions = $availableDates;
    if ($selectedAppointmentDate !== '' && ! $dateOptions->contains($selectedAppointmentDate)) {
        $dateOptions = $dateOptions->push($selectedAppointmentDate)->sort()->values();
    }
    $selectedDateHasNoSlots = $selectedDoctorId > 0
        && $selectedAppointmentDate !== ''
        && $availableSlots->filter(fn (array $slot): bool => (bool) $slot['available'])->isEmpty();
@endphp
<div class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
    <a href="{{ route('home') }}" class="btn-secondary mb-4">
        <x-icon name="arrow-left" class="h-4 w-4" />
        Back to Home
    </a>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900">Guest Appointment Booking</h1>
        <p class="mt-2 text-sm text-slate-600">Complete the form, verify your email with OTP, and submit the booking.</p>

        <form method="GET" action="{{ route('guest.appointments.create') }}" class="mt-6 grid gap-4 md:grid-cols-3">
            <div>
                <label for="department_id" class="field-label">Department</label>
                <select id="department_id" name="department_id" class="input-control" onchange="this.form.submit()">
                    <option value="">Select department</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($selectedDepartmentId === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="doctor_profile_id" class="field-label">Doctor</label>
                <select id="doctor_profile_id" name="doctor_profile_id" class="input-control" @disabled($selectedDepartmentId < 1) onchange="this.form.submit()">
                    <option value="">Select doctor</option>
                    @foreach ($doctors as $doctor)
                        <option value="{{ $doctor->id }}" @selected($selectedDoctorId === $doctor->id)>{{ $doctor->staff?->name ?: ($doctor->staff?->full_name ?: 'Doctor #'.$doctor->id) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="appointment_date" class="field-label">Available date</label>
                <select id="appointment_date" name="appointment_date" class="input-control" @disabled($selectedDoctorId < 1) onchange="this.form.submit()">
                    <option value="">Select date</option>
                    @foreach ($dateOptions as $date)
                        <option value="{{ $date }}" @selected($selectedAppointmentDate === $date)>{{ \Illuminate\Support\Carbon::parse($date)->format('M d, Y') }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        @if ($selectedDateHasNoSlots)
            <p class="mt-3 text-sm text-amber-700">No appointments are available for this doctor on the selected date. Please choose another date.</p>
        @endif

        <form id="guest-booking-form" class="mt-6 space-y-5">
            @csrf
            <input type="hidden" name="department_id" value="{{ $selectedDepartmentId ?: '' }}">
            <input type="hidden" name="doctor_profile_id" value="{{ $selectedDoctorId ?: '' }}">
            <input type="hidden" name="appointment_date" value="{{ $selectedAppointmentDate ?: '' }}">

            <section class="space-y-3">
                <h2 class="text-sm font-semibold text-slate-900">Personal Information</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="full_name" class="field-label">Full name</label>
                        <input id="full_name" name="full_name" class="input-control" maxlength="150" required>
                    </div>
                    <div>
                        <label for="date_of_birth" class="field-label">Date of birth</label>
                        <input id="date_of_birth" name="date_of_birth" type="date" max="{{ now()->toDateString() }}" class="input-control" required>
                    </div>
                    <div>
                        <label for="gender_option_id" class="field-label">Gender</label>
                        <select id="gender_option_id" name="gender_option_id" class="input-control" required>
                            <option value="">Select gender</option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender->id }}">{{ $gender->label ?: $gender->value }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="email" class="field-label">Email</label>
                        <input id="email" name="email" type="email" class="input-control" maxlength="150" required>
                    </div>
                    <div>
                        <label for="phone" class="field-label">Phone</label>
                        <input id="phone" name="phone" class="input-control" maxlength="30">
                    </div>
                    <div>
                        <label for="reason" class="field-label">Reason</label>
                        <input id="reason" name="reason" class="input-control" maxlength="1000">
                    </div>
                </div>
            </section>

            <div>
                <h2 class="text-sm font-semibold text-slate-900">Available time slots</h2>
                @if ($selectedAppointmentDate !== '' && $availableSlots->isNotEmpty())
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($availableSlots as $slot)
                            <label class="rounded-full border px-3 py-3 text-center text-sm font-semibold transition {{ $slot['available'] ? 'cursor-pointer border-slate-200 bg-white text-slate-700 hover:border-[#117D73] has-[:checked]:border-[#117D73] has-[:checked]:bg-[#117D73] has-[:checked]:text-white' : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400' }}">
                                <input type="radio" name="slot" value="{{ $slot['start_time'].'|'.$slot['end_time'] }}" class="peer sr-only" required @disabled(! $slot['available'])>
                                <span class="block {{ $slot['available'] ? '' : 'line-through' }}">{{ \Illuminate\Support\Carbon::parse($slot['start_time'])->format('g:i A') }}</span>
                                @if ($slot['status'] === 'booked')
                                    <span class="mt-1 block text-xs font-medium">Booked</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="mt-2 text-sm text-slate-500">Select a department, doctor, and available date.</p>
                @endif
            </div>

            <div id="otp-section" class="hidden rounded-xl border border-slate-200 p-4">
                <label for="otp" class="field-label">OTP code</label>
                <input id="otp" name="otp" inputmode="numeric" maxlength="6" class="input-control" pattern="[0-9]{6}">
            </div>

            <div id="guest-result" class="hidden rounded-xl border px-4 py-3 text-sm"></div>

            <button id="guest-submit" type="submit" class="btn-primary w-full sm:w-auto">
                <span id="guest-submit-label">Continue</span>
                <x-icon name="arrow-right" class="h-4 w-4" />
            </button>
        </form>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('guest-booking-form');
    const otpSection = document.getElementById('otp-section');
    const otpInput = document.getElementById('otp');
    const result = document.getElementById('guest-result');
    let pendingId = null;
    let publicToken = null;

    const showResult = (message, success = false) => {
        result.textContent = message;
        result.className = success
            ? 'rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700'
            : 'rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800';
        result.classList.remove('hidden');
    };

    const fetchRecaptchaToken = async (action) => {
        if (typeof window.zenvoraRecaptchaToken !== 'function') return null;

        try {
            return await window.zenvoraRecaptchaToken(action);
        } catch (error) {
            showResult(error instanceof Error ? error.message : 'Security verification could not start. Please try again.');
            return false;
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const csrf = form.querySelector('[name=_token]').value;

        if (pendingId && publicToken && otpInput.value) {
            const recaptchaToken = await fetchRecaptchaToken('guest_booking_complete');
            if (recaptchaToken === false) return;
            const complete = await fetch('{{ route('guest.appointments.complete') }}', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                body: JSON.stringify({
                    pending_booking_id: pendingId,
                    public_token: publicToken,
                    otp: otpInput.value,
                    ...(recaptchaToken ? {recaptcha_token: recaptchaToken} : {}),
                })
            }).then((response) => response.json());

            if (complete.reason_code === 'request_submitted') {
                showResult('Your appointment request was submitted and is awaiting hospital review.', true);
            } else {
                showResult(complete.message || 'The request could not be submitted.', false);
            }
            return;
        }

        const slot = form.querySelector('[name=slot]:checked');
        if (!slot) {
            showResult('Please select an available time slot.', false);
            return;
        }

        const [startTime, endTime] = slot.value.split('|');
        const payload = {
            doctor_profile_id: form.doctor_profile_id.value,
            appointment_date: form.appointment_date.value,
            start_time: startTime,
            end_time: endTime,
            reason: form.reason.value || null,
            full_name: form.full_name.value,
            date_of_birth: form.date_of_birth.value,
            gender_option_id: form.gender_option_id.value,
            email: form.email.value,
            phone: form.phone.value || null,
        };

        const recaptchaToken = await fetchRecaptchaToken('guest_booking_submit');
        if (recaptchaToken === false) return;
        const submit = await fetch('{{ route('guest.appointments.booking.submit') }}', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: JSON.stringify(recaptchaToken ? {...payload, recaptcha_token: recaptchaToken} : payload)
        }).then(async (response) => ({status: response.status, body: await response.json()}));

        if (submit.status !== 201) {
            showResult(submit.body.message || 'The pending booking could not be created.', false);
            return;
        }

        pendingId = submit.body.pending_booking_id;
        publicToken = submit.body.public_token;
        otpSection.classList.remove('hidden');
        otpInput.required = true;
        document.getElementById('guest-submit-label').textContent = 'Verify and Submit Request';
        showResult('A verification code was sent to your email.', true);
    });
})();
</script>
@endsection
