<div x-cloak x-show="activeTab === 'booking'" x-transition.opacity class="mx-auto max-w-[760px]">
    @if ($canPatientBook)
        <div class="mb-6">
            <p class="mb-2 text-xs uppercase tracking-wide text-neutral-500">Patient booking</p>
            <h2 class="text-2xl font-medium tracking-tight text-[#0e0e0e] md:text-[30px]">Book your next visit</h2>
            <p class="mt-2 text-[13px] leading-6 text-neutral-600">Choose a department, doctor and available time from this profile page.</p>
        </div>

        <form id="profileBookingForm" class="space-y-5 rounded-3xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
            @csrf
            <input type="hidden" id="profileBookingStart" name="start_time">
            <input type="hidden" id="profileBookingEnd" name="end_time">

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="text-[11px] uppercase tracking-wide text-neutral-500">Department</span>
                    <select id="profileDept" name="department_id" class="mt-1.5 w-full rounded-xl border border-neutral-200 bg-white px-4 py-3 text-[13px] text-neutral-800 outline-none transition focus:border-[#0e0e0e] focus:ring-4 focus:ring-neutral-100 disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-400" disabled>
                        <option value="">Loading departments...</option>
                    </select>
                </label>

                <label class="block">
                    <span class="text-[11px] uppercase tracking-wide text-neutral-500">Doctor</span>
                    <select id="profileDoctor" name="doctor_profile_id" class="mt-1.5 w-full rounded-xl border border-neutral-200 bg-white px-4 py-3 text-[13px] text-neutral-800 outline-none transition focus:border-[#0e0e0e] focus:ring-4 focus:ring-neutral-100 disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-400" disabled>
                        <option value="">Select a department first</option>
                    </select>
                </label>
            </div>

            <label class="block">
                <span class="text-[11px] uppercase tracking-wide text-neutral-500">Available date</span>
                <input id="profileDate" name="appointment_date" type="date" class="mt-1.5 w-full cursor-pointer rounded-xl border border-neutral-200 bg-white px-4 py-3 text-[13px] text-neutral-800 outline-none transition focus:border-[#0e0e0e] focus:ring-4 focus:ring-neutral-100">
            </label>

            @if (($patient && ! $patient->date_of_birth) || ($patient && ! $patient->gender_option_id))
                <div class="grid gap-4 sm:grid-cols-2">
                    @if ($patient && ! $patient->date_of_birth)
                        <label class="block">
                            <span class="text-[11px] uppercase tracking-wide text-neutral-500">Date of birth</span>
                            <input id="profileDateOfBirth" name="date_of_birth" type="date" max="{{ now()->toDateString() }}" required class="mt-1.5 w-full rounded-xl border border-neutral-200 bg-white px-4 py-3 text-[13px] text-neutral-800 outline-none transition focus:border-[#0e0e0e] focus:ring-4 focus:ring-neutral-100">
                        </label>
                    @endif

                    @if ($patient && ! $patient->gender_option_id)
                        <label class="block">
                            <span class="text-[11px] uppercase tracking-wide text-neutral-500">Gender</span>
                            <select id="profileGender" name="gender_option_id" required class="mt-1.5 w-full rounded-xl border border-neutral-200 bg-white px-4 py-3 text-[13px] text-neutral-800 outline-none transition focus:border-[#0e0e0e] focus:ring-4 focus:ring-neutral-100">
                                <option value="">Select gender</option>
                                @foreach ($genderOptions as $gender)
                                    <option value="{{ $gender->id }}">{{ $gender->label ?: $gender->value }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                </div>
            @endif

            <div>
                <span class="text-[11px] uppercase tracking-wide text-neutral-500">Available time slots</span>
                <p id="profileSlotHint" class="mt-2.5 rounded-xl bg-neutral-50 px-4 py-3 text-[12px] text-neutral-500">Choose a department, doctor and date to see available times.</p>
                <div id="profileSlots" class="mt-3 flex flex-wrap gap-2"></div>
            </div>

            <label class="block">
                <span class="text-[11px] uppercase tracking-wide text-neutral-500">Reason for visit</span>
                <textarea id="profileReason" name="reason" rows="3" class="mt-1.5 w-full min-h-[90px] resize-y rounded-xl border border-neutral-200 bg-white px-4 py-3 text-[13px] text-neutral-800 outline-none transition focus:border-[#0e0e0e] focus:ring-4 focus:ring-neutral-100" placeholder="Optional"></textarea>
            </label>

            <div id="profileBookingResult" class="hidden rounded-xl border px-4 py-3 text-[13px]"></div>

            <button type="submit" class="btn-syn w-full rounded-full bg-[#0e0e0e] py-4 text-[11px] font-medium uppercase tracking-wide text-white transition hover:-translate-y-0.5 hover:shadow-lg active:translate-y-0">Confirm appointment</button>
        </form>
    @else
        <div class="rounded-3xl border border-dashed border-neutral-300 px-6 py-14 text-center">
            <h2 class="text-xl font-medium tracking-tight">Booking is unavailable</h2>
            <p class="mt-2 text-sm text-neutral-600">A linked patient account is required to book an appointment.</p>
        </div>
    @endif
</div>

@if ($canPatientBook)
<script>
(() => {
    const form = document.getElementById('profileBookingForm');
    if (!form) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const optionsUrl = @json(route('profile.booking.options'));
    const storeUrl = @json(route('profile.booking.store'));
    const dept = document.getElementById('profileDept');
    const doctor = document.getElementById('profileDoctor');
    const date = document.getElementById('profileDate');
    const slots = document.getElementById('profileSlots');
    const hintElement = document.getElementById('profileSlotHint');
    const start = document.getElementById('profileBookingStart');
    const end = document.getElementById('profileBookingEnd');
    const reason = document.getElementById('profileReason');
    const dateOfBirth = document.getElementById('profileDateOfBirth');
    const gender = document.getElementById('profileGender');
    const result = document.getElementById('profileBookingResult');
    let availableDates = [];
    let selectedStart = '';
    let selectedEnd = '';
    let selectedSlotInput = null;
    let lookupSequence = 0;

    const noSlotsMessage = 'No appointments are available for this doctor on the selected date. Please choose another date.';

    const formatTime = (value) => {
        const [hour, minute] = value.split(':').map(Number);
        return (((hour + 11) % 12) + 1) + ':' + String(minute).padStart(2, '0') + ' ' + (hour < 12 ? 'AM' : 'PM');
    };

    const escapeHtml = (value) => String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const showResult = (message, ok, appointmentCode = null) => {
        if (ok) {
            const safeCode = appointmentCode ? escapeHtml(appointmentCode) : '';
            result.className = 'rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm sm:col-span-2';
            result.innerHTML = `
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-emerald-900">Appointment Booked Successfully</p>
                        <p class="mt-1 text-emerald-800">Your appointment has been booked successfully.</p>
                        ${safeCode ? `
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span class="text-xs font-medium uppercase tracking-wide text-emerald-700">Appointment Reference</span>
                            <span class="inline-flex max-w-full items-center gap-2 rounded-lg border border-emerald-200 bg-white/80 px-3 py-1.5">
                                <span id="profileBookingRefCode" class="break-all font-mono text-sm font-semibold text-emerald-950">${safeCode}</span>
                                <button type="button" id="profileBookingCopyRefBtn" class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-emerald-700 transition hover:bg-emerald-100 hover:text-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500" aria-label="Copy appointment reference" title="Copy reference">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                                </button>
                            </span>
                            <span id="profileBookingCopyStatus" class="hidden text-xs font-medium text-emerald-700" role="status" aria-live="polite">Copied!</span>
                        </div>` : ''}
                    </div>
                </div>
            `;

            const copyBtn = document.getElementById('profileBookingCopyRefBtn');
            const codeEl = document.getElementById('profileBookingRefCode');
            const statusEl = document.getElementById('profileBookingCopyStatus');
            copyBtn?.addEventListener('click', async () => {
                const code = codeEl?.textContent?.trim() || '';
                if (!code) return;
                try {
                    await navigator.clipboard.writeText(code);
                } catch (e) {
                    const ta = document.createElement('textarea');
                    ta.value = code;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                }
                if (statusEl) {
                    statusEl.classList.remove('hidden');
                    setTimeout(() => statusEl.classList.add('hidden'), 1500);
                }
            });
            return;
        }

        result.textContent = message;
        result.className = 'rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm sm:col-span-2 text-amber-800';
    };

    const showHint = (message) => {
        hintElement.textContent = message;
        hintElement.classList.remove('hidden');
    };

    async function fetchOptions(params) {
        const sequence = ++lookupSequence;
        const url = new URL(optionsUrl, window.location.origin);
        Object.entries(params).forEach(([key, value]) => {
            if (value !== '' && value !== null && value !== undefined) url.searchParams.set(key, String(value));
        });

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('Request failed');
            const payload = await response.json();
            return sequence === lookupSequence ? payload : null;
        } catch (error) {
            if (sequence === lookupSequence) showHint('Availability could not be loaded. Please try again.');
            return null;
        }
    }

    async function loadDepartments(selectedDepartmentId = '', selectedDoctorId = '') {
        const payload = await fetchOptions({});
        if (!payload) return;
        const departments = Array.isArray(payload.departments) ? payload.departments : [];
        dept.innerHTML = '<option value="">Select department</option>';
        departments.forEach((item) => {
            const option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = item.name;
            dept.appendChild(option);
        });
        dept.disabled = departments.length === 0;
        if (selectedDepartmentId && departments.some((item) => String(item.id) === String(selectedDepartmentId))) {
            dept.value = String(selectedDepartmentId);
            await loadDoctors(selectedDoctorId);
            if (doctor.value) await loadDates();
            return;
        }
        showHint(departments.length ? 'Select a department to see doctors.' : 'No departments are available.');
    }

    async function loadDoctors(selectedDoctorId = '') {
        doctor.innerHTML = '<option value="">Select doctor</option>';
        doctor.disabled = true;
        availableDates = [];
        slots.innerHTML = '';
        selectedStart = '';
        selectedEnd = '';
        start.value = '';
        end.value = '';
        if (!dept.value) return;

        showHint('Loading doctors...');
        const payload = await fetchOptions({ department_id: dept.value });
        if (!payload) return;
        const doctors = Array.isArray(payload.doctors) ? payload.doctors : [];
        doctors.forEach((item) => {
            const option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = item.name;
            doctor.appendChild(option);
        });
        doctor.disabled = doctors.length === 0;
        if (selectedDoctorId && doctors.some((item) => String(item.id) === String(selectedDoctorId))) {
            doctor.value = String(selectedDoctorId);
        }
        showHint(doctors.length ? 'Select a doctor to see available dates.' : 'No doctors are available in this department.');
    }

    async function loadDates() {
        availableDates = [];
        slots.innerHTML = '';
        selectedStart = '';
        selectedEnd = '';
        start.value = '';
        end.value = '';
        if (!dept.value || !doctor.value) return;

        showHint('Loading availability...');
        const payload = await fetchOptions({ department_id: dept.value, doctor_profile_id: doctor.value });
        if (!payload) return;
        availableDates = Array.isArray(payload.dates) ? payload.dates : [];

        if (date.value) {
            await loadSlots();
            return;
        }

        showHint(availableDates.length
            ? 'Choose an available date to see time slots.'
            : 'No dates are available for this doctor in the next 30 days.');
    }

    async function loadSlots() {
        slots.innerHTML = '';
        selectedStart = '';
        selectedEnd = '';
        selectedSlotInput = null;
        start.value = '';
        end.value = '';
        if (!availableDates.includes(date.value)) {
            showHint(noSlotsMessage);
            return;
        }

        showHint('Loading available times...');
        const payload = await fetchOptions({
            department_id: dept.value,
            doctor_profile_id: doctor.value,
            appointment_date: date.value,
        });
        if (!payload) return;
        const times = Array.isArray(payload.slots) ? payload.slots : [];
        if (times.length && times.some((slot) => slot.available)) {
            hintElement.classList.add('hidden');
        } else {
            showHint(noSlotsMessage);
            if (!times.length) return;
        }
        times.forEach((slot) => {
            const label = document.createElement('label');
            label.className = slot.available
                ? 'cursor-pointer rounded-full border border-neutral-200 bg-white px-4 py-3 text-center text-xs text-neutral-700 transition hover:border-neutral-200 has-[:checked]:border-[#0e0e0e] has-[:checked]:bg-[#0e0e0e] has-[:checked]:text-white'
                : 'cursor-not-allowed rounded-full border border-neutral-200 bg-neutral-100 px-4 py-3 text-center text-xs text-neutral-400';
            const input = document.createElement('input');
            input.type = 'radio';
            input.name = 'profile_time_slot';
            input.value = slot.start + '|' + slot.end;
            input.className = 'sr-only';
            input.disabled = !slot.available;
            input.addEventListener('click', (event) => {
                if (selectedSlotInput !== input) return;

                event.preventDefault();
                selectedSlotInput = null;
                selectedStart = '';
                selectedEnd = '';
                start.value = '';
                end.value = '';
                window.setTimeout(() => {
                    input.checked = false;
                }, 0);
            });
            const text = document.createElement('span');
            const time = document.createElement('span');
            time.className = 'block';
            time.textContent = formatTime(slot.start);
            text.append(time);
            label.append(input, text);
            slots.appendChild(label);
        });
    }

    const bookingQuery = new URLSearchParams(window.location.search);
    loadDepartments(bookingQuery.get('department_id') || '', bookingQuery.get('doctor_profile_id') || '');
    dept.addEventListener('change', () => loadDoctors());
    doctor.addEventListener('change', loadDates);
    date.addEventListener('change', loadSlots);
    date.addEventListener('click', () => {
        if (typeof date.showPicker === 'function') date.showPicker();
    });
    slots.addEventListener('change', (event) => {
        if (event.target.name !== 'profile_time_slot') return;
        selectedSlotInput = event.target;
        [selectedStart, selectedEnd] = event.target.value.split('|');
        start.value = selectedStart;
        end.value = selectedEnd;
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!dept.value || !doctor.value || !date.value || !selectedStart || !selectedEnd) {
            showResult('Please choose a department, doctor, date and time slot.', false);
            return;
        }

        const response = await fetch(storeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                department_id: Number(dept.value),
                doctor_profile_id: Number(doctor.value),
                appointment_date: date.value,
                start_time: selectedStart,
                end_time: selectedEnd,
                reason: reason.value.trim() || null,
                ...(dateOfBirth ? { date_of_birth: dateOfBirth.value } : {}),
                ...(gender ? { gender_option_id: gender.value } : {}),
            }),
        });

        let body = {};
        try {
            body = await response.json();
        } catch (error) {
            body = {};
        }

        if (!response.ok) {
            const errors = body.errors ? Object.values(body.errors)[0] : null;
            showResult(Array.isArray(errors) ? errors[0] : (body.message || 'Your appointment could not be booked.'), false);
            return;
        }

        showResult(body.message || 'Appointment booked successfully.', true, body.appointment_code || null);
        slots.innerHTML = '';
        selectedStart = '';
        selectedEnd = '';
        start.value = '';
        end.value = '';
        reason.value = '';
        showHint('Choose a department, doctor and date to see available times.');
    });
})();
</script>
@endif
