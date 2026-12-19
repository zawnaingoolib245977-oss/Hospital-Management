<style>
    #bookingModal .field { width: 100%; border: 1px solid #e1e1e1; border-radius: .75rem; padding: .85rem 1rem; font-size: 13px; background: #fff; outline: none; transition: border-color .25s ease, box-shadow .25s ease; }
    #bookingModal .field:focus { border-color: #0e0e0e; box-shadow: 0 0 0 4px rgba(14,14,14,.06); }
    #bookingModal .field.invalid { border-color: #dc2626; box-shadow: 0 0 0 4px rgba(220,38,38,.08); }
    #bookingModal .field:disabled { background: #f7f7f7; color: #9a9a9a; cursor: not-allowed; }
    #bookingModal .lbl { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #737373; }
    #bookingModal .btn { transition: transform .3s ease, box-shadow .3s ease, background .3s ease, color .3s ease; }
    #bookingModal .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -8px rgba(0,0,0,.35); }
    #bookingModal .btn:active { transform: translateY(0); }
    #bookingModal .bk-backdrop { opacity: 0; transition: opacity .4s ease; }
    #bookingModal.open .bk-backdrop { opacity: 1; }
    #bookingModal .bk-panel { opacity: 0; transform: translateY(40px) scale(.98); transition: opacity .45s ease, transform .55s cubic-bezier(.2,.7,.2,1); }
    #bookingModal.open .bk-panel { opacity: 1; transform: none; }
    #bookingModal .bk-aside { background: radial-gradient(70% 50% at 0% 0%, rgba(120,170,175,.38), transparent 70%), radial-gradient(60% 50% at 100% 100%, rgba(205,160,160,.38), transparent 70%), #0e0e0e; }
    #bookingModal .slot { position: relative; display: inline-block; animation: bookingPop .4s cubic-bezier(.2,.7,.2,1) both; animation-delay: calc(var(--i) * 25ms); }
    #bookingModal .slot input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    #bookingModal .slot > span { display: block; border: 1px solid #e1e1e1; border-radius: 9999px; padding: .65rem .95rem; font-size: 12px; background: #fff; transition: background .25s ease, color .25s ease, border-color .25s ease, transform .25s ease; }
    #bookingModal .slot:hover input:not(:disabled) + span { border-color: #e1e1e1; }
    #bookingModal .slot input:checked + span { background: #0e0e0e; color: #fff; border-color: #0e0e0e; transform: scale(1.05); }
    #bookingModal .slot input:disabled { cursor: not-allowed; }
    #bookingModal .slot input:disabled + span { color: #9ca3af; background: #f3f4f6; border-color: #e5e7eb; }
    #bookingModal .slot input:disabled + span .slot-time { text-decoration: none; }
    #bookingModal .slot input:focus-visible + span { box-shadow: 0 0 0 3px rgba(14,14,14,.25); }
    #bookingModal .bk-check circle { stroke-dasharray: 166; stroke-dashoffset: 166; animation: bookingDrawLine .7s ease forwards; }
    #bookingModal .bk-check path { stroke-dasharray: 40; stroke-dashoffset: 40; animation: bookingDrawLine .4s .55s ease forwards; }
    #bookingModal .shake { animation: bookingShake .45s ease; }
    @keyframes bookingPop { from { opacity: 0; transform: scale(.94) translateY(12px); } to { opacity: 1; transform: none; } }
    @keyframes bookingDrawLine { to { stroke-dashoffset: 0; } }
    @keyframes bookingShake { 0%,100% { transform: none; } 20% { transform: translateX(-8px); } 40% { transform: translateX(8px); } 60% { transform: translateX(-5px); } 80% { transform: translateX(5px); } }
    @media (prefers-reduced-motion: reduce) {
        #bookingModal .bk-check circle, #bookingModal .bk-check path { stroke-dashoffset: 0 !important; }
        #bookingModal .bk-backdrop, #bookingModal .bk-panel, #bookingModal .slot, #bookingModal .shake { animation: none !important; transition: none !important; }
    }
</style>

<div id="bookingModal" class="fixed inset-0 z-[100] hidden" role="dialog" aria-modal="true" aria-labelledby="bookingTitle">
    <div class="bk-backdrop absolute inset-0 bg-black/50 backdrop-blur-sm"></div>
    <div class="absolute inset-0 flex items-center justify-center overflow-hidden p-0 sm:p-6">
        <div class="h-full w-full flex items-center justify-center">
            <div class="bk-panel relative h-full max-h-[900px] w-full max-w-[1000px] bg-white rounded-t-3xl sm:rounded-3xl overflow-hidden grid grid-rows-[minmax(0,1fr)] lg:grid-cols-[320px_1fr] shadow-2xl">
                <aside class="bk-aside hidden min-h-0 lg:flex flex-col justify-between p-8 text-white">
                    <div>
                        <span class="text-lg font-medium tracking-tight">ZENVORA</span>
                        <h3 class="mt-10 text-[28px] font-medium tracking-tight leading-[1.05]">Book as a guest.<br />No account needed.</h3>
                        <p class="mt-4 text-[12px] text-white/70 leading-snug">Tell us what you need and pick a time that suits you. We'll confirm by email.</p>
                    </div>
                    <dl class="space-y-4 text-[13px]">
                        <div class="border-t border-white/15 pt-3"><dt class="text-[10px] uppercase tracking-wide text-white/50">Department</dt><dd id="sumDept" class="mt-0.5">&mdash;</dd></div>
                        <div class="border-t border-white/15 pt-3"><dt class="text-[10px] uppercase tracking-wide text-white/50">Doctor</dt><dd id="sumDoctor" class="mt-0.5">&mdash;</dd></div>
                        <div class="border-t border-white/15 pt-3"><dt class="text-[10px] uppercase tracking-wide text-white/50">Date</dt><dd id="sumDate" class="mt-0.5">&mdash;</dd></div>
                        <div class="border-t border-white/15 pt-3"><dt class="text-[10px] uppercase tracking-wide text-white/50">Time</dt><dd id="sumTime" class="mt-0.5">&mdash;</dd></div>
                    </dl>
                    <p class="text-[11px] text-white/60">Need help? Contact our front desk.</p>
                </aside>

                <button type="button" id="bookingClose" class="absolute right-4 top-4 z-20 grid h-10 w-10 place-items-center rounded-full text-neutral-500 transition duration-300 hover:bg-neutral-100 hover:rotate-90" aria-label="Close">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>

                <div class="relative min-h-0 overflow-y-auto overscroll-contain p-6 sm:p-8 lg:p-10">
                    <div id="bookingFormWrap">
                        <p class="text-xs uppercase tracking-wide text-neutral-500 mb-2">Guest booking</p>
                        <h2 id="bookingTitle" class="text-2xl md:text-[30px] font-medium tracking-tight">Book an appointment</h2>

                        <form id="bookingForm" action="{{ route('guest.appointments.booking.submit') }}" method="POST" novalidate class="mt-6 space-y-5">
                            @csrf
                            <input type="hidden" id="bkStart" name="start_time" />
                            <input type="hidden" id="bkEnd" name="end_time" />

                            <div class="grid sm:grid-cols-2 gap-4">
                                <label class="fg block"><span class="lbl">Department</span>
                                    <select id="bkDept" name="department" class="field mt-1.5" disabled>
                                        <option value="">Loading departments...</option>
                                    </select>
                                    <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                                </label>
                                <label class="fg block"><span class="lbl">Doctor</span>
                                    <select id="bkDoctor" name="doctor" class="field mt-1.5" disabled><option value="">Select a department first</option></select>
                                    <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                                </label>
                            </div>

                            <label class="fg block"><span class="lbl">Available date</span>
                                <input id="bkDate" name="date" type="date" class="field mt-1.5 cursor-pointer" />
                                <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                            </label>

                            <div class="fg">
                                <span class="lbl">Available time slots</span>
                                <div class="mt-2.5">
                                    <p id="bkSlotHint" class="rounded-xl bg-neutral-50 px-4 py-3 text-[12px] text-neutral-500">Choose a department, doctor and date to see available times.</p>
                                    <div id="bkSlots"></div>
                                </div>
                                <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                            </div>

                            <div class="grid sm:grid-cols-2 gap-4">
                                <label class="fg block"><span class="lbl">Full name</span>
                                    <input id="bkName" name="name" type="text" autocomplete="name" placeholder="Jane Doe" class="field mt-1.5" />
                                    <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                                </label>
                                <label class="fg block"><span class="lbl">Phone</span>
                                    <input id="bkPhone" name="phone" type="tel" autocomplete="tel" placeholder="+1 555 000 0000" class="field mt-1.5" />
                                    <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                                </label>
                                <label class="fg block"><span class="lbl">Date of birth</span>
                                    <input id="bkDateOfBirth" name="date_of_birth" type="date" max="{{ now()->toDateString() }}" autocomplete="bday" class="field mt-1.5" required />
                                    <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                                </label>
                                <label class="fg block"><span class="lbl">Gender</span>
                                    <select id="bkGender" name="gender_option_id" class="field mt-1.5" required>
                                        <option value="">Select gender</option>
                                        @foreach ($guestBookingGenders as $gender)
                                            <option value="{{ $gender->id }}">{{ $gender->label ?: $gender->value }}</option>
                                        @endforeach
                                    </select>
                                    <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                                </label>
                            </div>

                            <label class="fg block"><span class="lbl">Email (required for OTP)</span>
                                <input id="bkEmail" name="email" type="email" autocomplete="email" placeholder="you@email.com" class="field mt-1.5" required />
                                <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                            </label>

                            <label class="fg block"><span class="lbl">Reason for visit</span>
                                <textarea id="bkReason" name="reason" rows="3" placeholder="Briefly describe your symptoms or what you'd like to discuss" class="field mt-1.5 resize-y min-h-[90px]"></textarea>
                                <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                            </label>

                            <div id="bookingOtp" class="hidden rounded-xl border border-neutral-200 bg-neutral-50 p-4">
                                <div class="flex items-end justify-between gap-3">
                                    <label class="fg block flex-1"><span class="lbl">Verification code</span>
                                        <input id="bkOtp" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6-digit code" class="field mt-1.5 tracking-[.3em]" />
                                        <span class="err hidden mt-1.5 text-[12px] text-red-600"></span>
                                    </label>
                                    <button type="button" id="bkResend" class="mb-1 text-[11px] font-medium uppercase tracking-wide text-neutral-600 hover:text-[#0e0e0e]">Resend</button>
                                </div>
                            </div>

                            <div id="guestResult" class="hidden rounded-xl border px-4 py-3 text-[13px]"></div>

                            <button id="bookingSubmit" type="submit" class="btn w-full bg-[#0e0e0e] text-white text-[11px] font-medium uppercase tracking-wide rounded-full py-4">Confirm booking</button>
                            <p class="text-center text-[11px] text-neutral-400">By booking you agree to our Terms and Privacy Policy.</p>
                        </form>
                    </div>

                    <div id="bookingDone" class="hidden text-center py-6 sm:py-10">
                        <svg class="bk-check mx-auto" width="76" height="76" viewBox="0 0 52 52" fill="none" stroke="#16a34a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="26" cy="26" r="25"/><path d="M14 27l8 8 16-17"/></svg>
                        <h2 class="mt-6 text-2xl md:text-[30px] font-medium tracking-tight">Appointment requested</h2>
                        <p class="mt-2 text-[13px] text-neutral-600">Confirmation will be sent to <span id="doneEmail" class="font-medium text-[#0e0e0e]"></span><br />Reference <span id="doneRef" class="font-medium text-[#0e0e0e]"></span></p>
                        <dl class="mt-8 mx-auto max-w-[400px] text-left rounded-2xl bg-neutral-50 p-5 space-y-3 text-[13px]">
                            <div class="flex justify-between gap-4"><dt class="text-neutral-500">Patient</dt><dd id="doneName" class="text-right font-medium"></dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-neutral-500">Department</dt><dd id="doneDept" class="text-right font-medium"></dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-neutral-500">Doctor</dt><dd id="doneDoctor" class="text-right font-medium"></dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-neutral-500">When</dt><dd id="doneWhen" class="text-right font-medium"></dd></div>
                        </dl>
                        <button type="button" id="doneClose" class="btn mt-8 bg-[#0e0e0e] text-white text-[11px] font-medium uppercase tracking-wide rounded-full px-10 py-4">Done</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const submitUrl = '{{ route('guest.appointments.booking.submit') }}';
    const completeUrl = '{{ route('guest.appointments.complete') }}';
    const resendUrl = '{{ route('guest.appointments.otp.resend') }}';
    const optionsUrl = '{{ route('guest.appointments.options') }}';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    const bkModal = document.getElementById('bookingModal');
    const bkForm = document.getElementById('bookingForm');
    const bkDept = document.getElementById('bkDept');
    const bkDoc = document.getElementById('bkDoctor');
    const bkDate = document.getElementById('bkDate');
    const bkSlots = document.getElementById('bkSlots');
    const bkSlotHint = document.getElementById('bkSlotHint');
    const bkStart = document.getElementById('bkStart');
    const bkEnd = document.getElementById('bkEnd');
    const bkName = document.getElementById('bkName');
    const bkEmail = document.getElementById('bkEmail');
    const bkPhone = document.getElementById('bkPhone');
    const bkDateOfBirth = document.getElementById('bkDateOfBirth');
    const bkGender = document.getElementById('bkGender');
    const bkReason = document.getElementById('bkReason');
    const bkOtp = document.getElementById('bkOtp');
    const bookingOtp = document.getElementById('bookingOtp');
    const bookingSubmit = document.getElementById('bookingSubmit');
    const bookingFormWrap = document.getElementById('bookingFormWrap');
    const bookingDone = document.getElementById('bookingDone');
    const guestResult = document.getElementById('guestResult');

    let bkTime = '';
    let selectedSlotInput = null;
    let bkLastFocus = null;
    let bkCloseTimer = null;
    let pendingId = null;
    let publicToken = null;
    let availableDates = [];
    let lookupSeq = 0;

    const pad = (n) => String(n).padStart(2, '0');
    const ymd = (d) => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    const fmtTime = (t) => {
        const [h, m] = t.split(':').map(Number);
        return (((h + 11) % 12) + 1) + ':' + pad(m) + ' ' + (h < 12 ? 'AM' : 'PM');
    };
    const fmtDate = (s) => new Date(s + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
    const selectedText = (select) => select.value ? select.options[select.selectedIndex].textContent.trim() : '—';

    function limitDates() {
        const today = new Date();
        const max = new Date();
        max.setDate(today.getDate() + 30);
        bkDate.min = ymd(today);
        bkDate.max = ymd(max);
    }

    function setErr(el, msg) {
        const fg = el.closest('.fg');
        const err = fg ? fg.querySelector('.err') : null;
        if (err) {
            err.textContent = msg || '';
            err.classList.toggle('hidden', !msg);
        }
        if (el.classList.contains('field')) el.classList.toggle('invalid', Boolean(msg));
    }

    function clearErrors() {
        bkForm.querySelectorAll('.fg').forEach((fg) => {
            const err = fg.querySelector('.err');
            if (err) {
                err.textContent = '';
                err.classList.add('hidden');
            }
            fg.querySelectorAll('.field').forEach((field) => field.classList.remove('invalid'));
        });
    }

    function showHint(msg) {
        bkSlotHint.textContent = msg;
        bkSlotHint.classList.remove('hidden');
    }

    function showResult(message, kind = 'error') {
        guestResult.textContent = message || '';
        guestResult.className = message
            ? 'rounded-xl border px-4 py-3 text-[13px] ' + (kind === 'success'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                : kind === 'info'
                    ? 'border-blue-200 bg-blue-50 text-blue-700'
                    : 'border-amber-200 bg-amber-50 text-amber-800')
            : 'hidden';
    }

    function messageFrom(body, fallback) {
        if (body?.message) return body.message;
        if (body?.errors) {
            const first = Object.values(body.errors)[0];
            if (Array.isArray(first) && first.length) return first[0];
        }
        return fallback;
    }

    function updateSummary() {
        document.getElementById('sumDept').textContent = selectedText(bkDept);
        document.getElementById('sumDoctor').textContent = selectedText(bkDoc);
        document.getElementById('sumDate').textContent = bkDate.value ? fmtDate(bkDate.value) : '—';
        document.getElementById('sumTime').textContent = bkTime ? fmtTime(bkTime) : '—';
    }

    async function fetchOptions(params) {
        const seq = ++lookupSeq;
        const url = new URL(optionsUrl, window.location.origin);
        Object.entries(params).forEach(([key, value]) => {
            if (value !== '' && value !== null && value !== undefined) url.searchParams.set(key, String(value));
        });

        try {
            const response = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error('Request failed');
            const payload = await response.json();
            if (seq !== lookupSeq) return null;
            return payload;
        } catch (error) {
            if (seq === lookupSeq) showHint('Availability could not be loaded. Please try again.');
            return null;
        }
    }

    async function loadDepartments(selectedId = '') {
        bkDept.innerHTML = '<option value="">Loading departments...</option>';
        bkDept.value = '';
        bkDept.disabled = true;
        bkDoc.innerHTML = '<option value="">Select a department first</option>';
        bkDoc.disabled = true;
        availableDates = [];
        updateSummary();

        const payload = await fetchOptions({});
        if (!payload) return;

        const departments = Array.isArray(payload.departments) ? payload.departments : [];
        bkDept.innerHTML = '<option value="">Select department</option>';
        departments.forEach((department) => {
            const option = document.createElement('option');
            option.value = String(department.id);
            option.textContent = department.name;
            bkDept.appendChild(option);
        });

        bkDept.disabled = departments.length === 0;
        if (selectedId && departments.some((department) => String(department.id) === String(selectedId))) {
            bkDept.value = String(selectedId);
        }
        updateSummary();
        return departments.length > 0;
    }

    async function fillDoctors(selectedId = '') {
        bkDoc.innerHTML = '<option value="">Select doctor</option>';
        bkDoc.disabled = true;
        availableDates = [];
        bkSlots.innerHTML = '';
        bkTime = '';
        bkStart.value = '';
        bkEnd.value = '';
        updateSummary();

        if (!bkDept.value) {
            bkDoc.innerHTML = '<option value="">Select a department first</option>';
            showHint('Choose a department, doctor and date to see available times.');
            return;
        }

        showHint('Loading doctors...');
        const payload = await fetchOptions({ department_id: bkDept.value });
        if (!payload) return;

        const doctors = Array.isArray(payload.doctors) ? payload.doctors : [];
        bkDoc.innerHTML = '<option value="">Select doctor</option>';
        doctors.forEach((doctor) => {
            const option = document.createElement('option');
            option.value = doctor.id;
            option.textContent = doctor.name;
            bkDoc.appendChild(option);
        });

        bkDoc.disabled = doctors.length === 0;
        if (selectedId && doctors.some((doctor) => String(doctor.id) === String(selectedId))) bkDoc.value = String(selectedId);
        showHint(doctors.length ? 'Select a doctor to see available dates.' : 'No doctors are available in this department.');
        updateSummary();
    }

    async function loadDates() {
        const requestedDate = bkDate.value;
        availableDates = [];
        bkSlots.innerHTML = '';
        bkTime = '';
        bkStart.value = '';
        bkEnd.value = '';
        limitDates();
        updateSummary();

        if (!bkDept.value || !bkDoc.value) {
            showHint('Choose a department, doctor and date to see available times.');
            return;
        }

        showHint('Loading available dates...');
        const payload = await fetchOptions({ department_id: bkDept.value, doctor_profile_id: bkDoc.value });
        if (!payload) return;

        availableDates = Array.isArray(payload.dates) ? payload.dates : [];
        if (availableDates.length) {
            bkDate.min = availableDates[0];
            bkDate.max = availableDates[availableDates.length - 1];
            const preferredDate = availableDates.includes(bkDate.value)
                ? bkDate.value
                : availableDates.includes(requestedDate)
                    ? requestedDate
                    : availableDates[0];
            bkDate.value = preferredDate;
            await renderSlots();
        } else {
            bkDate.value = '';
            showHint('No dates are available for this doctor in the next 30 days.');
        }
    }

    async function renderSlots() {
        bkSlots.innerHTML = '';
        bkTime = '';
        selectedSlotInput = null;
        bkStart.value = '';
        bkEnd.value = '';
        updateSummary();

        if (!bkDept.value || !bkDoc.value || !bkDate.value) {
            showHint('Choose a department, doctor and date to see available times.');
            return;
        }

        if (!availableDates.includes(bkDate.value)) {
            showHint('No appointments are available on this date. Please choose another day.');
            return;
        }

        showHint('Loading available times...');
        const payload = await fetchOptions({
            department_id: bkDept.value,
            doctor_profile_id: bkDoc.value,
            appointment_date: bkDate.value,
        });
        if (!payload) return;

        const slots = Array.isArray(payload.slots) ? payload.slots : [];
        bkSlotHint.classList.add('hidden');

        if (!slots.length) {
            showHint('No times left on this date. Please choose another day.');
            return;
        }

        const groups = [
            { label: 'Morning', match: (hour) => hour < 12 },
            { label: 'Afternoon', match: (hour) => hour >= 12 && hour < 17 },
            { label: 'Evening', match: (hour) => hour >= 17 },
        ];
        let i = 0;

        groups.forEach((group) => {
            const groupSlots = slots.filter((slot) => group.match(Number(slot.start.split(':')[0])));
            if (!groupSlots.length) return;

            const wrapper = document.createElement('div');
            wrapper.className = 'mb-4';
            const label = document.createElement('div');
            label.className = 'lbl mb-2';
            label.textContent = group.label;
            const row = document.createElement('div');
            row.className = 'flex flex-wrap gap-2';

            groupSlots.forEach((slot) => {
                const choice = document.createElement('label');
                choice.className = 'slot';
                choice.style.setProperty('--i', i++);
                const input = document.createElement('input');
                input.type = 'radio';
                input.name = 'time_slot';
                input.value = slot.start + '|' + slot.end;
                input.disabled = !slot.available;
                input.addEventListener('click', (event) => {
                    if (selectedSlotInput !== input) return;

                    event.preventDefault();
                    selectedSlotInput = null;
                    bkTime = '';
                    bkStart.value = '';
                    bkEnd.value = '';
                    updateSummary();
                    window.setTimeout(() => {
                        input.checked = false;
                    }, 0);
                });
                const text = document.createElement('span');
                const time = document.createElement('span');
                time.className = 'slot-time';
                time.textContent = fmtTime(slot.start);
                text.append(time);
                choice.appendChild(input);
                choice.appendChild(text);
                row.appendChild(choice);
            });

            wrapper.appendChild(label);
            wrapper.appendChild(row);
            bkSlots.appendChild(wrapper);
        });
    }

    function resetPending() {
        pendingId = null;
        publicToken = null;
        bkOtp.value = '';
        bkOtp.required = false;
        bookingOtp.classList.add('hidden');
        bookingSubmit.textContent = 'Confirm booking';
        showResult('');
    }

    function resetBooking() {
        bkForm.reset();
        bkTime = '';
        bkStart.value = '';
        bkEnd.value = '';
        availableDates = [];
        lookupSeq++;
        clearErrors();
        resetPending();
        bookingDone.classList.add('hidden');
        bookingFormWrap.classList.remove('hidden');
        bkDept.innerHTML = '<option value="">Loading departments...</option>';
        bkDept.value = '';
        bkDept.disabled = true;
        bkDoc.innerHTML = '<option value="">Select a department first</option>';
        bkDoc.disabled = true;
        bkSlots.innerHTML = '';
        limitDates();
        showHint('Choose a department, doctor and date to see available times.');
        updateSummary();
    }

    function openBooking(pre) {
        window.clearTimeout(bkCloseTimer);
        resetBooking();

        loadDepartments(pre?.departmentId).then((loaded) => {
            if (!loaded || !bkDept.value) return;
            fillDoctors(pre?.doctorId).then(() => {
                if (bkDoc.value && availableDates.length === 0) loadDates();
            });
        });

        bkLastFocus = document.activeElement;
        bkModal.classList.remove('hidden');
        void bkModal.offsetWidth;
        bkModal.classList.add('open');
        document.documentElement.style.overflow = 'hidden';
        window.setTimeout(() => (bkDept.value ? bkDate : bkDept).focus(), 350);
    }

    function closeBooking() {
        bkModal.classList.remove('open');
        document.documentElement.style.overflow = '';
        bkCloseTimer = window.setTimeout(() => bkModal.classList.add('hidden'), 400);
        if (bkLastFocus) bkLastFocus.focus();
    }

    async function postJson(url, payload, action) {
        try {
            const recaptchaToken = typeof window.zenvoraRecaptchaToken === 'function'
                ? await window.zenvoraRecaptchaToken(action)
                : null;
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(recaptchaToken ? { ...payload, recaptcha_token: recaptchaToken } : payload),
            });
            let body = {};
            try {
                body = await response.json();
            } catch (error) {
                body = {};
            }
            return { ok: response.ok, status: response.status, body };
        } catch (error) {
            return {
                ok: false,
                status: 0,
                body: { message: error instanceof Error ? error.message : 'The request could not be completed. Please try again.' },
            };
        }
    }

    function validate() {
        let ok = true;
        const chk = (el, bad, msg) => {
            setErr(el, bad ? msg : '');
            if (bad) ok = false;
        };
        const email = bkEmail.value.trim();
        const phone = bkPhone.value.trim();

        chk(bkDept, !bkDept.value, 'Please select a department.');
        chk(bkDoc, !bkDoc.value, 'Please select a doctor.');
        chk(bkDate, !bkDate.value || !availableDates.includes(bkDate.value), 'Please choose an available date.');
        chk(bkSlots, !bkTime, 'Please choose a time slot.');
        chk(bkName, bkName.value.trim().length < 2, 'Please enter your full name.');
        chk(bkDateOfBirth, !bkDateOfBirth.value, 'Please enter your date of birth.');
        chk(bkGender, !bkGender.value, 'Please select your gender.');
        chk(bkEmail, email === '' || !/^\S+@\S+\.\S+$/.test(email), 'Please enter a valid email address.');
        chk(bkPhone, phone !== '' && phone.replace(/\D/g, '').length < 7, 'Please enter a valid phone number.');
        chk(bkReason, bkReason.value.trim().length < 3, 'Please tell us the reason for your visit.');

        if (!ok) {
            const first = bkForm.querySelector('.err:not(.hidden)');
            if (first) first.closest('.fg')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            bkForm.classList.remove('shake');
            void bkForm.offsetWidth;
            bkForm.classList.add('shake');
        }

        return ok;
    }

    function showSuccess(body) {
        document.getElementById('doneRef').textContent = body.appointment_code || 'Pending review';
        document.getElementById('doneEmail').textContent = bkEmail.value.trim() || bkPhone.value.trim();
        document.getElementById('doneName').textContent = bkName.value.trim();
        document.getElementById('doneDept').textContent = selectedText(bkDept);
        document.getElementById('doneDoctor').textContent = selectedText(bkDoc);
        document.getElementById('doneWhen').textContent = fmtDate(bkDate.value) + ', ' + fmtTime(bkTime);
        bookingFormWrap.classList.add('hidden');
        bookingDone.classList.remove('hidden');
    }

    async function completeBooking() {
        const result = await postJson(completeUrl, {
            pending_booking_id: pendingId,
            public_token: publicToken,
            otp: bkOtp.value.trim(),
        }, 'guest_booking_complete');

        if (!result.ok) {
            setErr(bkOtp, messageFrom(result.body, 'The verification code could not be confirmed.'));
            showResult(messageFrom(result.body, 'The verification code could not be confirmed.'));
            return;
        }

        showSuccess(result.body);
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-book]');
        if (!trigger) return;
        event.preventDefault();
        const card = trigger.closest('.doc-card');
        openBooking(card ? { departmentId: card.dataset.departmentId, doctorId: card.dataset.doctorId } : null);
    });

    document.getElementById('bookingClose').addEventListener('click', closeBooking);
    document.getElementById('doneClose').addEventListener('click', closeBooking);
    bkModal.addEventListener('click', (event) => {
        if (!event.target.closest('.bk-panel')) closeBooking();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && bkModal.classList.contains('open')) closeBooking();
    });

    bkDept.addEventListener('change', () => {
        resetPending();
        setErr(bkDept, '');
        fillDoctors();
    });
    bkDoc.addEventListener('change', () => {
        resetPending();
        setErr(bkDoc, '');
        loadDates();
    });
    bkDate.addEventListener('change', () => {
        resetPending();
        setErr(bkDate, '');
        renderSlots();
    });
    bkDate.addEventListener('click', () => {
        if (typeof bkDate.showPicker === 'function') bkDate.showPicker();
    });
    bkSlots.addEventListener('change', (event) => {
        if (event.target.name !== 'time_slot') return;
        selectedSlotInput = event.target;
        bkTime = event.target.value;
        [bkStart.value, bkEnd.value] = bkTime.split('|');
        setErr(bkSlots, '');
        updateSummary();
    });
    [bkName, bkEmail, bkPhone, bkDateOfBirth, bkGender, bkReason, bkOtp].forEach((field) => {
        field.addEventListener('input', () => {
            if (field.classList.contains('invalid')) setErr(field, '');
        });
    });

    bkForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();

        if (pendingId && publicToken && bkOtp.value.trim()) {
            await completeBooking();
            return;
        }

        if (!validate()) return;

        showResult('Sending verification code...', 'info');
        const result = await postJson(submitUrl, {
            doctor_profile_id: Number(bkDoc.value),
            appointment_date: bkDate.value,
            start_time: bkStart.value,
            end_time: bkEnd.value,
            reason: bkReason.value.trim() || null,
            full_name: bkName.value.trim(),
            date_of_birth: bkDateOfBirth.value,
            gender_option_id: Number(bkGender.value),
            email: bkEmail.value.trim(),
            phone: bkPhone.value.trim() || null,
        }, 'guest_booking_submit');

        if (!result.ok) {
            showResult(messageFrom(result.body, 'The pending booking could not be created.'));
            return;
        }

        pendingId = result.body.pending_booking_id;
        publicToken = result.body.public_token;
        bookingOtp.classList.remove('hidden');
        bkOtp.required = true;
        bookingSubmit.textContent = 'Verify and submit request';
        showResult(result.body.message || 'A verification code was sent.', 'success');
        bkOtp.focus();
    });

    document.getElementById('bkResend').addEventListener('click', async () => {
        if (!pendingId || !publicToken) return;
        showResult('Resending verification code...', 'info');
        const result = await postJson(resendUrl, {
            pending_booking_id: pendingId,
            public_token: publicToken,
        }, 'guest_otp_resend');
        showResult(messageFrom(result.body, 'The verification code could not be resent.'), result.ok ? 'success' : 'error');
    });
})();
</script>
