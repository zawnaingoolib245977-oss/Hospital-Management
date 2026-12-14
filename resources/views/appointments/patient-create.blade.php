@extends('layouts.app')

@section('title', 'Book Appointment')
@section('description', 'Book an appointment for your own patient record.')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#117D73] text-white shadow-sm">
                <x-icon name="calendar-plus" class="h-6 w-6" />
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Book Appointment</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Booking for {{ $patient->full_name }} ({{ $patient->patient_code }}).
                    Appointments can only be booked for your own patient record.
                </p>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Please review the highlighted fields and try again.
        </div>
    @endif

    <form method="GET" action="{{ route('role.patient-bookings.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card p-5 sm:p-6">
        <h2 class="text-sm font-semibold text-slate-900">Department and Doctor</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            <div class="space-y-1.5">
                <label for="department_id_filter" class="field-label">Department</label>
                <select id="department_id_filter" name="department_id" class="input-control" onchange="this.form.submit()">
                    <option value="">Select department</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($selectedDepartmentId === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="doctor_profile_id_filter" class="field-label">Doctor</label>
                <select id="doctor_profile_id_filter" name="doctor_profile_id" class="input-control" @disabled($selectedDepartmentId < 1) onchange="this.form.submit()">
                    <option value="">Select doctor</option>
                    @foreach ($doctors as $doctor)
                        @php
                            $doctorName = $doctor->staff?->name ?: $doctor->staff?->full_name ?: 'Doctor #'.$doctor->id;
                        @endphp
                        <option value="{{ $doctor->id }}" @selected($selectedDoctorId === $doctor->id)>{{ $doctorName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="appointment_date_filter" class="field-label">Available Date</label>
                <select id="appointment_date_filter" name="appointment_date" class="input-control" @disabled($selectedDoctorId < 1) onchange="this.form.submit()">
                    <option value="">Select date</option>
                    @foreach ($availableDates as $date)
                        <option value="{{ $date }}" @selected($selectedAppointmentDate === $date)>{{ \Illuminate\Support\Carbon::parse($date)->format('M d, Y') }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($selectedDoctorId < 1)
            <p class="mt-3 text-sm text-slate-500">Choose a department and eligible doctor to view available dates.</p>
        @elseif ($availableDates->isEmpty())
            <p class="mt-3 text-sm text-amber-700">No available dates were found for the selected doctor in the next 30 days.</p>
        @endif
    </form>

    <form method="POST" action="{{ route('role.patient-bookings.store', ['roleSlug' => request()->route('roleSlug')]) }}" class="space-y-5">
        @csrf

        <input type="hidden" name="department_id" value="{{ old('department_id', $selectedDepartmentId ?: '') }}">
        <input type="hidden" name="doctor_profile_id" value="{{ old('doctor_profile_id', $selectedDoctorId ?: '') }}">
        <input type="hidden" name="appointment_date" value="{{ old('appointment_date', $selectedAppointmentDate ?: '') }}">

        <section class="surface-card p-5 sm:p-6">
            <h2 class="text-sm font-semibold text-slate-900">Available Time Slots</h2>
            @if ($selectedAppointmentDate !== '' && $availableSlots->isNotEmpty())
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    @foreach ($availableSlots as $slot)
                        <label class="cursor-pointer rounded-xl border border-slate-200 px-3 py-3 text-center text-sm font-semibold text-slate-700 hover:border-[#117D73] hover:bg-[#F0F8F8]">
                            <input type="radio" name="start_time" value="{{ $slot['start_time'] }}" class="sr-only" @checked(old('start_time') === $slot['start_time'])>
                            <span>{{ \Illuminate\Support\Carbon::parse($slot['start_time'])->format('g:i A') }}</span>
                        </label>
                    @endforeach
                </div>
                <input type="hidden" id="slot-end-times" value="{{ json_encode($availableSlots) }}">
            @else
                <p class="mt-3 text-sm text-slate-500">Select a department, doctor, and available date to view time slots.</p>
            @endif
            <x-input-error :messages="$errors->get('start_time')" />
            <x-input-error :messages="$errors->get('end_time')" />
            <x-input-error :messages="$errors->get('patient')" />

            <div class="mt-5">
                <label for="reason" class="field-label">Reason</label>
                <textarea id="reason" name="reason" rows="3" class="input-control" maxlength="1000" placeholder="Optional appointment reason">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" />
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('role.dashboard', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Book Appointment</button>
        </div>
    </form>
</div>

<script>
    document.querySelectorAll('input[name="start_time"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const slots = JSON.parse(document.getElementById('slot-end-times')?.value || '[]');
            const slot = slots.find((item) => item.start_time === radio.value);
            let endInput = document.querySelector('input[name="end_time"]');
            if (!endInput) {
                endInput = document.createElement('input');
                endInput.type = 'hidden';
                endInput.name = 'end_time';
                radio.closest('form').appendChild(endInput);
            }
            endInput.value = slot ? slot.end_time : '';
        });
    });
</script>
@endsection
