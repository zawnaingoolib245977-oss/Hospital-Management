@extends('layouts.app')

@section('title', 'Create Appointment')
@section('description', 'Select a patient, doctor, date, and available appointment slot.')

@section('content')
<div class="mx-auto max-w-6xl space-y-5" x-data="{ patientMode: '{{ old('patient_mode', 'existing') }}' }">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#117D73] text-white shadow-sm">
                <x-icon name="calendar-plus" class="h-6 w-6" />
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Create Appointment</h1>
                <p class="mt-1 text-sm text-slate-600">Search for an existing patient or create a guest patient record.</p>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            Please review the highlighted fields and try again.
        </div>
    @endif

    <form method="GET" action="{{ route('role.appointments.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card p-5 sm:p-6">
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

    @can('patients.view')
        <form method="GET" action="{{ route('role.appointments.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card flex gap-2 p-4">
            <input type="hidden" name="department_id" value="{{ $selectedDepartmentId ?: '' }}">
            <input type="hidden" name="doctor_profile_id" value="{{ $selectedDoctorId ?: '' }}">
            <input type="hidden" name="appointment_date" value="{{ $selectedAppointmentDate ?: '' }}">
            <div class="relative min-w-0 flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="search" value="{{ $patientSearch }}" class="input-control pl-9" placeholder="Search name, code, phone or email">
            </div>
            <button type="submit" class="btn-primary">Search</button>
        </form>
    @endcan

    <form method="POST" action="{{ route('role.appointments.store', ['roleSlug' => request()->route('roleSlug')]) }}" class="space-y-5" x-data="{ submitting: false }" @submit="submitting = true">
        @csrf

        <input type="hidden" name="department_id" value="{{ old('department_id', $selectedDepartmentId ?: '') }}">
        <input type="hidden" name="doctor_profile_id" value="{{ old('doctor_profile_id', $selectedDoctorId ?: '') }}">
        <input type="hidden" name="appointment_date" value="{{ old('appointment_date', $selectedAppointmentDate ?: '') }}">

        <section class="surface-card p-5 sm:p-6">
            <h2 class="text-sm font-semibold text-slate-900">Patient</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                    <input type="radio" name="patient_mode" value="existing" x-model="patientMode" @checked(old('patient_mode', 'existing') === 'existing')>
                    Existing Patient
                </label>
                @can('patients.create')
                    <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm">
                        <input type="radio" name="patient_mode" value="new" x-model="patientMode" @checked(old('patient_mode') === 'new')>
                        Create New Patient
                    </label>
                @endcan
            </div>

            <div class="mt-5" x-show="patientMode === 'existing'">
                @can('patients.view')
                    <div class="max-h-72 overflow-y-auto rounded-xl border border-slate-200">
                        @forelse ($patients as $patient)
                            <label class="flex cursor-pointer items-center gap-3 border-b border-slate-100 px-4 py-3 last:border-0 hover:bg-slate-50">
                                <input type="radio" name="patient_id" value="{{ $patient->id }}" @checked((string) old('patient_id') === (string) $patient->id)>
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $patient->full_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $patient->patient_code }} · {{ $patient->phone ?: 'No phone' }}</p>
                                </div>
                            </label>
                        @empty
                            <p class="px-4 py-6 text-center text-sm text-slate-500">No matching patients found.</p>
                        @endforelse
                    </div>
                    @if (method_exists($patients, 'links'))
                        <div class="mt-3">{{ $patients->links() }}</div>
                    @endif
                @else
                    <p class="text-sm text-red-600">You do not have permission to select existing patients.</p>
                @endcan
                <x-input-error :messages="$errors->get('patient_id')" />
            </div>

            @can('patients.create')
                <div class="mt-5 grid gap-4 sm:grid-cols-2" x-show="patientMode === 'new'">
                    <x-crud.field name="full_name" label="Full Name" :value="old('full_name')" maxlength="150" is-required />
                    <div class="space-y-1.5">
                        <label for="date_of_birth" class="field-label">Date of Birth</label>
                        <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" class="input-control">
                        <x-input-error :messages="$errors->get('date_of_birth')" />
                    </div>
                    <div class="space-y-1.5">
                        <label for="gender_option_id" class="field-label">Gender</label>
                        <select id="gender_option_id" name="gender_option_id" class="input-control">
                            <option value="">Select gender</option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender->id }}" @selected((string) old('gender_option_id') === (string) $gender->id)>{{ $gender->label ?: $gender->value }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('gender_option_id')" />
                    </div>
                    <x-crud.field name="phone" label="Phone" type="tel" :value="old('phone')" maxlength="30" />
                    <x-crud.field name="email" label="Email" type="email" :value="old('email')" maxlength="150" />
                    <div class="space-y-1.5">
                        <label for="residential_address_id" class="field-label">Residential Address</label>
                        <select id="residential_address_id" name="residential_address_id" class="input-control">
                            <option value="">Select residential address</option>
                            @foreach ($addresses as $address)
                                @php
                                    $addressLabel = collect([$address->address_line_1, $address->building_name, $address->landmark])->filter()->join(', ');
                                @endphp
                                <option value="{{ $address->id }}" @selected((string) old('residential_address_id') === (string) $address->id)>{{ $addressLabel ?: 'Address #'.$address->id }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('residential_address_id')" />
                    </div>
                    <x-crud.field name="emergency_contact_name" label="Emergency Contact Name" :value="old('emergency_contact_name')" maxlength="150" />
                    <x-crud.field name="emergency_contact_phone" label="Emergency Contact Phone" type="tel" :value="old('emergency_contact_phone')" maxlength="30" />
                    <x-crud.field name="emergency_contact_relationship" label="Relationship" :value="old('emergency_contact_relationship')" maxlength="50" />
                </div>
            @endcan
        </section>

        <section class="surface-card p-5 sm:p-6">
            <h2 class="text-sm font-semibold text-slate-900">Available Time Slots</h2>
            @if ($selectedAppointmentDate !== '' && $availableSlots->isNotEmpty())
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    @foreach ($availableSlots as $slot)
                        <label class="rounded-full border px-3 py-3 text-center text-sm font-semibold transition {{ $slot['available'] ? 'cursor-pointer border-slate-200 bg-white text-slate-700 hover:border-[#117D73] has-[:checked]:border-[#117D73] has-[:checked]:bg-[#117D73] has-[:checked]:text-white' : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400' }}">
                            <input type="radio" name="start_time" value="{{ $slot['start_time'] }}" class="peer sr-only" @checked(old('start_time') === $slot['start_time']) @disabled(! $slot['available'])>
                            <input type="hidden" name="slot_end_{{ $slot['start_time'] }}" value="{{ $slot['end_time'] }}">
                            <span class="block {{ $slot['available'] ? '' : 'line-through' }}">{{ \Illuminate\Support\Carbon::parse($slot['start_time'])->format('g:i A') }}</span>
                        </label>
                        @if (false)
                            {{ $slot['end_time'] }}
                        @endif
                    @endforeach
                </div>
                <input type="hidden" id="slot-end-times" value="{{ json_encode($availableSlots) }}">
            @else
                <p class="mt-3 text-sm text-slate-500">Select a department, doctor, and available date to view time slots.</p>
            @endif
            <x-input-error :messages="$errors->get('start_time')" />
            <x-input-error :messages="$errors->get('end_time')" />

            <div class="mt-5">
                <label for="reason" class="field-label">Reason</label>
                <textarea id="reason" name="reason" rows="3" class="input-control" maxlength="1000" placeholder="Optional appointment reason">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" />
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('role.appointments.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Cancel</a>
            <x-loading-button loading="Booking appointment">Book Appointment</x-loading-button>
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
