<div x-cloak x-show="activeTab === 'medical-records'" x-transition.opacity class="space-y-6">
    @if (!$patient)
        <section class="surface-card rounded-3xl border border-dashed border-neutral-300 p-8 text-center">
            <h2 class="text-base font-semibold text-slate-900">Medical record unavailable</h2>
            <p class="mt-2 text-sm leading-6 text-slate-500">A patient record is not linked to this account. Please contact the hospital for assistance.</p>
        </section>
    @else
        @php
            $patientMedicalSection = request()->query('section', 'medical-history');
            $patientMedicalSection = in_array($patientMedicalSection, ['medical-history', 'prescriptions', 'appointments'], true)
                ? $patientMedicalSection
                : 'medical-history';
        @endphp
        <div class="flex justify-end">
            <a href="{{ route('profile.edit', ['tab' => 'profile']) }}" class="btn-secondary inline-flex items-center gap-2">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to Profile
            </a>
        </div>
        @if ($patientMedicalSection === 'medical-history')
        <section class="surface-card overflow-hidden rounded-3xl">
            <div class="border-b border-neutral-100 px-5 py-5 sm:px-7">
                <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-neutral-500">Electronic Medical Record</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-900">Personal Medical Information</h2>
                <p class="mt-1 text-sm text-neutral-500">{{ $patient->full_name }} · {{ $patient->patient_code }}</p>
            </div>
            @if ($patientMedicalRecord)
                <dl class="grid gap-x-8 gap-y-5 p-5 sm:grid-cols-2 sm:p-7">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Medical Record Number</dt>
                        <dd class="mt-1 font-mono text-sm font-semibold text-slate-800">{{ $patientMedicalRecord->record_number ?: 'Not recorded' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Blood Group</dt>
                        <dd class="mt-1 text-sm text-slate-800">{{ $patientMedicalRecord->bloodGroupOption?->label ?: $patientMedicalRecord->bloodGroupOption?->value ?: 'Not recorded' }}</dd>
                    </div>
                    @foreach ([
                        'allergies' => 'Allergies',
                        'chronic_conditions' => 'Chronic Conditions',
                        'past_medical_history' => 'Past Medical History',
                        'family_medical_history' => 'Family Medical History',
                    ] as $field => $label)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">{{ $label }}</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $patientMedicalRecord->{$field} ?: 'Not recorded' }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="px-5 py-7 text-sm text-neutral-500 sm:px-7">No personal medical information has been added to your record yet.</p>
            @endif
        </section>
        @endif

        @if ($patientMedicalSection === 'appointments')
        <section id="patient-appointment-history" class="surface-card rounded-3xl p-5 sm:p-7">
            <div class="mb-5">
                <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-neutral-500">Visits</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-900">Appointment History</h2>
            </div>
            <div class="space-y-3">
                @forelse ($patientAppointmentHistory as $appointment)
                    @php
                        $appointmentDoctor = $appointment->doctorProfile?->staff?->user?->name
                            ?: ($appointment->doctorProfile?->staff?->full_name ?: 'Doctor not recorded');
                    @endphp
                    <article class="rounded-2xl border border-neutral-200 p-4 sm:flex sm:items-center sm:justify-between sm:gap-5">
                        <div>
                            <h3 class="font-mono text-sm font-semibold text-slate-900">{{ $appointment->appointment_code }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $appointment->appointment_date?->format('M d, Y') ?: 'Date not recorded' }} · {{ \Illuminate\Support\Carbon::parse($appointment->start_time)->format('g:i A') }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $appointmentDoctor }}</p>
                        </div>
                        <span class="mt-3 inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 sm:mt-0">{{ $appointment->statusOption?->label ?: $appointment->statusOption?->value ?: 'Status not recorded' }}</span>
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-neutral-200 px-4 py-6 text-center text-sm text-neutral-500">No appointments are available.</p>
                @endforelse
            </div>
        </section>
        @endif

        @if ($patientMedicalSection === 'medical-history')
        <section id="patient-medical-history" class="surface-card rounded-3xl p-5 sm:p-7">
            <div class="mb-5">
                <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-neutral-500">Clinical record</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-900">Diagnosis History</h2>
            </div>
            <div class="space-y-3">
                @php($hasDiagnoses = false)
                @foreach ($patientMedicalHistory as $visit)
                    @foreach ($visit->consultation->diagnoses as $diagnosis)
                        @php($hasDiagnoses = true)
                        <article class="rounded-2xl border border-neutral-200 p-4 sm:flex sm:items-start sm:justify-between sm:gap-4">
                            <div>
                                <h3 class="font-semibold text-slate-900">{{ $diagnosis->diagnosis_name }}</h3>
                                @if ($diagnosis->description)
                                    <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $diagnosis->description }}</p>
                                @endif
                            </div>
                            <dl class="mt-3 grid grid-cols-2 gap-x-5 gap-y-2 text-sm sm:mt-0 sm:min-w-64">
                                <div><dt class="text-xs text-neutral-500">Date</dt><dd class="mt-0.5 text-slate-700">{{ $visit->consultation->consulted_at?->format('M d, Y') ?: 'Not recorded' }}</dd></div>
                                <div><dt class="text-xs text-neutral-500">Consultation</dt><dd class="mt-0.5 font-mono text-xs text-slate-700">{{ $visit->consultation->consultation_code }}</dd></div>
                                <div class="col-span-2"><dt class="text-xs text-neutral-500">Doctor</dt><dd class="mt-0.5 text-slate-700">{{ $visit->doctorProfile?->staff?->name ?: 'Not recorded' }}</dd></div>
                            </dl>
                        </article>
                    @endforeach
                @endforeach
                @unless ($hasDiagnoses)
                    <p class="rounded-2xl border border-dashed border-neutral-200 px-4 py-6 text-center text-sm text-neutral-500">No diagnosis history is available.</p>
                @endunless
            </div>
        </section>

        <section class="surface-card rounded-3xl p-5 sm:p-7">
            <div class="mb-5">
                <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-neutral-500">Completed visits</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-900">Consultation History</h2>
            </div>
            <div class="space-y-4">
                @forelse ($patientMedicalHistory as $visit)
                    @php($consultation = $visit->consultation)
                    <article class="rounded-2xl border border-neutral-200 p-4 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-neutral-100 pb-3">
                            <div>
                                <h3 class="font-mono text-sm font-semibold text-slate-900">{{ $consultation->consultation_code }}</h3>
                                <p class="mt-1 text-sm text-neutral-500">{{ $consultation->consulted_at?->format('M d, Y · g:i A') ?: 'Date not recorded' }}</p>
                            </div>
                            <div class="text-right text-sm text-slate-700">
                                <p class="font-medium">{{ $visit->doctorProfile?->staff?->name ?: 'Doctor not recorded' }}</p>
                                <p class="mt-0.5 text-neutral-500">{{ $visit->doctorProfile?->staff?->department?->name ?: 'Department not recorded' }}</p>
                            </div>
                        </div>
                        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Chief Complaint</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $consultation->chief_complaint ?: 'Not recorded' }}</dd></div>
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Clinical Assessment</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $consultation->assessment ?: 'Not recorded' }}</dd></div>
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Treatment Plan</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $consultation->treatment_plan ?: 'Not recorded' }}</dd></div>
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Doctor's Notes</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $consultation->doctor_notes ?: 'Not recorded' }}</dd></div>
                        </dl>
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-neutral-200 px-4 py-6 text-center text-sm text-neutral-500">No completed consultations are available.</p>
                @endforelse
            </div>
        </section>

        <section class="surface-card rounded-3xl p-5 sm:p-7">
            <div class="mb-5">
                <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-neutral-500">Clinical observations</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-900">Vital Signs History</h2>
            </div>
            <div class="space-y-3">
                @php($hasVitals = false)
                @foreach ($patientMedicalHistory as $visit)
                    @php($consultation = $visit->consultation)
                    @if (collect([$consultation->systolic_bp, $consultation->diastolic_bp, $consultation->pulse_rate, $consultation->temperature, $consultation->respiratory_rate, $consultation->oxygen_saturation, $consultation->weight, $consultation->height, $consultation->bmi])->contains(fn ($value) => $value !== null))
                        @php($hasVitals = true)
                        <article class="rounded-2xl border border-neutral-200 p-4">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-neutral-500">Recorded {{ $consultation->vitals_recorded_at?->format('M d, Y · g:i A') ?: $consultation->consulted_at?->format('M d, Y · g:i A') ?: 'Date not recorded' }}</p>
                            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                                <div><dt class="text-xs text-neutral-500">Blood Pressure</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $consultation->systolic_bp !== null || $consultation->diastolic_bp !== null ? ($consultation->systolic_bp ?? '—').'/'.($consultation->diastolic_bp ?? '—').' mmHg' : '—' }}</dd></div>
                                <div><dt class="text-xs text-neutral-500">Heart Rate</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $consultation->pulse_rate !== null ? $consultation->pulse_rate.' bpm' : '—' }}</dd></div>
                                <div><dt class="text-xs text-neutral-500">Temperature</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $consultation->temperature !== null ? $consultation->temperature.' °C' : '—' }}</dd></div>
                                <div><dt class="text-xs text-neutral-500">Respiratory Rate</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $consultation->respiratory_rate !== null ? $consultation->respiratory_rate.' /min' : '—' }}</dd></div>
                                <div><dt class="text-xs text-neutral-500">SpO₂</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $consultation->oxygen_saturation !== null ? $consultation->oxygen_saturation.'%' : '—' }}</dd></div>
                                <div><dt class="text-xs text-neutral-500">Weight</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $consultation->weight !== null ? $consultation->weight.' kg' : '—' }}</dd></div>
                                <div><dt class="text-xs text-neutral-500">Height</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $consultation->height !== null ? $consultation->height.' cm' : '—' }}</dd></div>
                                <div><dt class="text-xs text-neutral-500">BMI</dt><dd class="mt-1 text-sm font-medium text-slate-800">{{ $consultation->calculated_bmi ?? '—' }}</dd></div>
                            </dl>
                        </article>
                    @endif
                @endforeach
                @unless ($hasVitals)
                    <p class="rounded-2xl border border-dashed border-neutral-200 px-4 py-6 text-center text-sm text-neutral-500">No vital signs have been recorded for completed consultations.</p>
                @endunless
            </div>
        </section>
        @endif

        @if ($patientMedicalSection === 'prescriptions')
        <section id="patient-prescription-history" class="surface-card rounded-3xl p-5 sm:p-7">
            <div class="mb-5">
                <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-neutral-500">Medication</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-900">Prescription History</h2>
            </div>
            <div class="space-y-3">
                @php($hasPrescriptions = false)
                @foreach ($patientMedicalHistory as $visit)
                    @php($prescription = $visit->consultation->prescription)
                    @if ($prescription)
                        @foreach ($prescription->items as $item)
                            @php($hasPrescriptions = true)
                            <article class="rounded-2xl border border-neutral-200 p-4 sm:flex sm:items-center sm:justify-between sm:gap-5">
                                <div>
                                    <h3 class="font-semibold text-slate-900">{{ $item->medicine?->medicine_name ?: 'Medicine not recorded' }}</h3>
                                    <p class="mt-1 text-sm text-slate-600">{{ $item->dosage }} · {{ $item->frequency }}@if($item->duration_days) · {{ $item->duration_days }} days @endif</p>
                                </div>
                                <dl class="mt-3 grid grid-cols-2 gap-x-5 gap-y-2 text-sm sm:mt-0 sm:min-w-64">
                                    <div><dt class="text-xs text-neutral-500">Prescription Date</dt><dd class="mt-0.5 text-slate-700">{{ $prescription->prescribed_at?->format('M d, Y') ?: 'Not recorded' }}</dd></div>
                                    <div><dt class="text-xs text-neutral-500">Doctor</dt><dd class="mt-0.5 text-slate-700">{{ $visit->doctorProfile?->staff?->name ?: 'Not recorded' }}</dd></div>
                                    <div class="col-span-2"><dt class="text-xs text-neutral-500">Dispensing Status</dt><dd class="mt-0.5 text-slate-700">{{ $prescription->dispensing?->statusOption?->label ?: $prescription->dispensing?->statusOption?->value ?: 'Not available' }}</dd></div>
                                </dl>
                            </article>
                        @endforeach
                    @endif
                @endforeach
                @unless ($hasPrescriptions)
                    <p class="rounded-2xl border border-dashed border-neutral-200 px-4 py-6 text-center text-sm text-neutral-500">No prescriptions are available for completed consultations.</p>
                @endunless
            </div>
        </section>
        @endif
    @endif
</div>
