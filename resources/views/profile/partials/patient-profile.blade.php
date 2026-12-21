@php
    $patientAddress = $patient->residentialAddress;
    $patientAddressIsOwned = $patientAddress
        && $patientAddress->addressable_type === \App\Models\User::class
        && (string) $patientAddress->addressable_id === (string) $user->getKey();
    $patientAddressText = collect([
        $patientAddress?->building_name,
        $patientAddress?->unit_number,
        $patientAddress?->address_line_1,
        $patientAddress?->address_line_2,
        $patientAddress?->ward?->name,
        $patientAddress?->township?->name,
        $patientAddress?->district?->name,
        $patientAddress?->state?->name,
        $patientAddress?->country?->name,
        $patientAddress?->postal_code,
    ])->filter()->implode(', ');
@endphp

<div class="space-y-6">
    <form
        id="patient-profile-form"
        method="POST"
        action="{{ route('profile.patient.update') }}"
        class="space-y-6"
        x-data="{ editing: {{ $errors->any() ? 'true' : 'false' }} }"
        @patient-profile-edit.window="editing = true"
    >
        @csrf
        @method('PATCH')

        <div class="grid gap-6 lg:grid-cols-2">
            <section id="patient-personal-information" class="surface-card rounded-2xl p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#07345F]"><x-icon name="contact-round" class="h-5 w-5" /></span>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Personal Information</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Your contact and demographic details</p>
                        </div>
                    </div>
                    <button type="button" class="btn-secondary shrink-0 px-3 py-2 text-xs" @click="editing = true">Edit</button>
                </div>

                <dl x-show="! editing" class="mt-5 grid gap-x-5 gap-y-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-medium text-slate-500">Full Name</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $patient->full_name ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Phone Number</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->phone ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Email Address</dt><dd class="mt-1 break-all text-sm text-slate-700">{{ $patient->email ?: $user->email }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Date of Birth</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->date_of_birth?->format('M d, Y') ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Gender</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->genderOption?->label ?: $patient->genderOption?->value ?: 'Not provided' }}</dd></div>
                </dl>

                <div x-cloak x-show="editing" class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="patient-profile-full-name" class="field-label">Full Name</label>
                        <input id="patient-profile-full-name" name="full_name" value="{{ old('full_name', $patient->full_name) }}" maxlength="150" required class="input-control">
                        <x-input-error :messages="$errors->get('full_name')" class="mt-1" />
                    </div>
                    <div>
                        <label for="patient-profile-phone" class="field-label">Phone Number</label>
                        <input id="patient-profile-phone" name="phone" type="tel" value="{{ old('phone', $patient->phone) }}" maxlength="30" class="input-control">
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>
                    <div>
                        <label for="patient-profile-email" class="field-label">Email Address</label>
                        <input id="patient-profile-email" name="email" type="email" value="{{ old('email', $patient->email ?: $user->email) }}" maxlength="150" required class="input-control">
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                        <p class="mt-1 text-xs text-slate-500">Your current email stays active until you verify the new address with the code we send you.</p>
                    </div>
                    <div>
                        <label for="patient-profile-dob" class="field-label">Date of Birth</label>
                        <input id="patient-profile-dob" name="date_of_birth" type="date" value="{{ old('date_of_birth', $patient->date_of_birth?->format('Y-m-d')) }}" max="{{ now()->toDateString() }}" class="input-control">
                        <x-input-error :messages="$errors->get('date_of_birth')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="patient-profile-gender" class="field-label">Gender</label>
                        <select id="patient-profile-gender" name="gender_option_id" class="input-control">
                            <option value="">Select gender</option>
                            @foreach ($genderOptions as $gender)
                                <option value="{{ $gender->id }}" @selected((string) old('gender_option_id', $patient->gender_option_id) === (string) $gender->id)>{{ $gender->label ?: $gender->value }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('gender_option_id')" class="mt-1" />
                    </div>
                </div>
            </section>

            <section class="surface-card rounded-2xl p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600"><x-icon name="activity" class="h-5 w-5" /></span>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Emergency Contact</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Who to contact in an emergency</p>
                        </div>
                    </div>
                    <button type="button" class="btn-secondary shrink-0 px-3 py-2 text-xs" @click="editing = true">Edit</button>
                </div>

                <dl x-show="! editing" class="mt-5 grid gap-x-5 gap-y-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-medium text-slate-500">Name</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->emergency_contact_name ?: 'Not provided' }}</dd></div>
                    <div><dt class="text-xs font-medium text-slate-500">Phone</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->emergency_contact_phone ?: 'Not provided' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-medium text-slate-500">Relationship</dt><dd class="mt-1 text-sm text-slate-700">{{ $patient->emergency_contact_relationship ?: 'Not provided' }}</dd></div>
                </dl>

                <div x-cloak x-show="editing" class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="emergency-contact-name" class="field-label">Contact Name</label>
                        <input id="emergency-contact-name" name="emergency_contact_name" value="{{ old('emergency_contact_name', $patient->emergency_contact_name) }}" maxlength="150" class="input-control">
                        <x-input-error :messages="$errors->get('emergency_contact_name')" class="mt-1" />
                    </div>
                    <div>
                        <label for="emergency-contact-phone" class="field-label">Phone Number</label>
                        <input id="emergency-contact-phone" name="emergency_contact_phone" type="tel" value="{{ old('emergency_contact_phone', $patient->emergency_contact_phone) }}" maxlength="30" class="input-control">
                        <x-input-error :messages="$errors->get('emergency_contact_phone')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="emergency-contact-relationship" class="field-label">Relationship</label>
                        <input id="emergency-contact-relationship" name="emergency_contact_relationship" value="{{ old('emergency_contact_relationship', $patient->emergency_contact_relationship) }}" maxlength="50" class="input-control">
                        <x-input-error :messages="$errors->get('emergency_contact_relationship')" class="mt-1" />
                    </div>
                </div>
            </section>
        </div>

        <div x-cloak x-show="editing" class="flex justify-end gap-3">
            <button type="button" class="btn-secondary" @click="editing = false">Cancel</button>
            <button type="submit" class="btn-primary">Save Profile</button>
        </div>
    </form>

    @if ($pendingEmailChange ?? null)
        <section class="surface-card rounded-2xl border border-[#117D73]/30 p-5 sm:p-6" aria-labelledby="patient-email-change-title">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-[#117D73]"><x-icon name="mail" class="h-5 w-5" /></span>
                <div>
                    <h2 id="patient-email-change-title" class="text-base font-semibold text-slate-900">Verify your new email</h2>
                    <p class="mt-1 text-sm leading-6 text-slate-600">
                        We sent a 6-digit verification code to <strong class="break-all">{{ $pendingEmailChange['email'] }}</strong>.
                        Your current email remains active until verification succeeds.
                    </p>
                </div>
            </div>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <form method="POST" action="{{ route('profile.email-change.verify') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="patient-email-otp" class="field-label">Verification code</label>
                        <input
                            id="patient-email-otp"
                            name="otp"
                            type="text"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            required
                            class="input-control tracking-[0.3em]"
                            placeholder="000000"
                        >
                        <x-input-error :messages="$errors->get('otp')" class="mt-1" />
                    </div>
                    <button type="submit" class="btn-primary">Verify Email</button>
                </form>

                <form method="POST" action="{{ route('profile.email-change.resend') }}" class="space-y-3">
                    @csrf
                    <p class="text-xs text-slate-500">Didn't receive the code? You can request a new one after the short cooldown.</p>
                    <button type="submit" class="btn-secondary">Resend code</button>
                </form>
            </div>
        </section>
    @endif

    <section class="surface-card rounded-2xl p-5 sm:p-6" x-data="{ addressFormOpen: {{ old('_address_form') ? 'true' : 'false' }} }">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-[#117D73]"><x-icon name="building-2" class="h-5 w-5" /></span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Address Information</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Your residential address</p>
                </div>
            </div>
            @if ($patientAddressIsOwned)
                <a href="{{ route('addresses.edit', $patientAddress) }}" class="btn-secondary shrink-0 px-3 py-2 text-xs">Edit Address</a>
            @else
                <button type="button" class="btn-secondary shrink-0 px-3 py-2 text-xs" @click="addressFormOpen = !addressFormOpen" x-text="addressFormOpen ? 'Close form' : 'Add Address'"></button>
            @endif
        </div>
        @if ($patientAddressText !== '')
            <p class="mt-5 text-sm leading-6 text-slate-700">{{ $patientAddressText }}</p>
            @if ($patientAddress?->landmark)
                <p class="mt-1 text-xs text-slate-500">Landmark: {{ $patientAddress->landmark }}</p>
            @endif
        @else
            <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center">
                <p class="text-sm font-medium text-slate-700">Not provided</p>
                <p class="mt-1 text-xs text-slate-500">Add a residential address to complete your profile.</p>
            </div>
        @endif

        @unless ($patientAddressIsOwned)
            @php($newPatientAddress = new \App\Models\Address())
            <div x-cloak x-show="addressFormOpen" x-transition class="mt-5 border-t border-slate-100 pt-5">
                <h3 class="mb-1 text-sm font-semibold text-slate-900">Add your residential address</h3>
                <p class="mb-4 text-sm text-slate-500">Enter your address and select your administrative locations.</p>
                <form method="POST" action="{{ route('addresses.store') }}">
                    <input type="hidden" name="_address_form" value="1">
                    @include('addresses._form', [
                        'address' => $newPatientAddress,
                        'countries' => $countries,
                        'locationOptions' => $locationOptions,
                    ])
                    <div class="mt-4 flex justify-end gap-3">
                        <button type="button" class="btn-secondary" @click="addressFormOpen = false">Cancel</button>
                        <button type="submit" class="btn-primary">Save Address</button>
                    </div>
                </form>
            </div>
        @endunless
    </section>

    <section aria-labelledby="patient-medical-information-title">
        <div class="mb-3">
            <h2 id="patient-medical-information-title" class="text-base font-semibold text-slate-900">Medical Information</h2>
            <p class="mt-1 text-sm text-slate-500">View your clinical history. These records are read only.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <a href="{{ route('profile.edit', ['tab' => 'medical-records', 'section' => 'medical-history']) }}" class="group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-[#117D73]/40 hover:shadow-md">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-[#07345F]"><x-icon name="stethoscope" class="h-5 w-5" /></span>
                <h3 class="mt-3 text-sm font-semibold text-slate-900 group-hover:text-[#117D73]">Medical History</h3>
                <p class="mt-1 text-xs leading-5 text-slate-500">Review diagnoses and clinical notes.</p>
            </a>
            <a href="{{ route('profile.edit', ['tab' => 'medical-records', 'section' => 'prescriptions']) }}" class="group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-[#117D73]/40 hover:shadow-md">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-[#117D73]"><x-icon name="file-heart" class="h-5 w-5" /></span>
                <h3 class="mt-3 text-sm font-semibold text-slate-900 group-hover:text-[#117D73]">Prescriptions</h3>
                <p class="mt-1 text-xs leading-5 text-slate-500">View medicines prescribed to you.</p>
            </a>
            <a href="{{ route('profile.edit', ['tab' => 'medical-records', 'section' => 'appointments']) }}" class="group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-[#117D73]/40 hover:shadow-md">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"><x-icon name="calendar-check" class="h-5 w-5" /></span>
                <h3 class="mt-3 text-sm font-semibold text-slate-900 group-hover:text-[#117D73]">Appointment History</h3>
                <p class="mt-1 text-xs leading-5 text-slate-500">Review your past and upcoming appointments.</p>
            </a>
        </div>
    </section>
</div>
