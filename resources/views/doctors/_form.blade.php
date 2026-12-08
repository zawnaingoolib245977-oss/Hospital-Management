@php
    $doctor = $data ?? null;
    $isCreate = $isCreate ?? false;
@endphp

@if ($isCreate)
    @php
        $genders = \App\Models\MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'gender'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $employmentStatuses = \App\Models\MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $dateValue = fn ($value) => $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : ($value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : '');
    @endphp

    <section class="surface-card p-5 sm:p-6">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Staff Information</h2>
            <p class="mt-1 text-sm text-slate-500">Enter the doctor's hospital staff details. No user account will be created.</p>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <x-crud.field name="full_name" label="Full Name" :value="old('full_name')" placeholder="Enter full name" maxlength="255" is-required />

            <x-crud.field name="employee_code" label="Employee Code" :value="old('employee_code')" placeholder="e.g. DOC-001" maxlength="50" is-required />

            <div class="space-y-1.5">
                <label for="gender_option_id" class="field-label">Gender</label>
                <select id="gender_option_id" name="gender_option_id" class="input-control">
                    <option value="">Select gender</option>
                    @foreach ($genders as $gender)
                        <option value="{{ $gender->id }}" @selected((string) old('gender_option_id') === (string) $gender->id)>
                            {{ $gender->label ?: $gender->value }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('gender_option_id')" />
            </div>

            <div class="space-y-1.5">
                <label for="date_of_birth" class="field-label">Date of Birth</label>
                <input id="date_of_birth" name="date_of_birth" type="date" value="{{ $dateValue(old('date_of_birth')) }}" class="input-control">
                <x-input-error :messages="$errors->get('date_of_birth')" />
            </div>

            <x-crud.field name="phone" label="Phone" :value="old('phone')" placeholder="09xxxxxxxxx" maxlength="30" />

            <x-crud.field name="email" label="Email" type="email" :value="old('email')" placeholder="doctor@hospital.com" maxlength="255" />

            <div class="space-y-1.5">
                <label for="department_id" class="field-label">Department</label>
                <select id="department_id" name="department_id" class="input-control">
                    <option value="">Select department</option>
                    @foreach (($departments ?? []) as $department)
                        <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('department_id')" />
            </div>

            <div class="space-y-1.5">
                <label for="employment_status_option_id" class="field-label">Employment Type</label>
                <select id="employment_status_option_id" name="employment_status_option_id" class="input-control">
                    <option value="">Select employment type</option>
                    @foreach ($employmentStatuses as $status)
                        <option value="{{ $status->id }}" @selected((string) old('employment_status_option_id') === (string) $status->id)>
                            {{ $status->label ?: $status->value }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('employment_status_option_id')" />
            </div>

            <div class="space-y-1.5">
                <label for="hire_date" class="field-label">Joining Date</label>
                <input id="hire_date" name="hire_date" type="date" value="{{ $dateValue(old('hire_date')) }}" class="input-control">
                <x-input-error :messages="$errors->get('hire_date')" />
            </div>
        </div>
    </section>

    <section class="surface-card p-5 sm:p-6">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Doctor Professional Information</h2>
            <p class="mt-1 text-sm text-slate-500">Provide the doctor's professional and billing details.</p>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <x-crud.field name="license_number" label="Medical License Number" :value="$doctor?->license_number" placeholder="Medical license number" maxlength="100" is-required />
            <x-crud.field name="specialization" label="Specialization" :value="$doctor?->specialization" placeholder="Cardiology" maxlength="150" />
            <x-crud.field name="qualification" label="Qualification" type="textarea" :value="$doctor?->qualification" placeholder="Medical qualifications" rows="4" />
            <x-crud.field name="consultation_fee" label="Consultation Fee" type="number" :value="$doctor?->consultation_fee ?? 0" min="0" step="0.01" is-required />
        </div>
    </section>
@else
    @php
        $genders = \App\Models\MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'gender'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $employmentStatuses = \App\Models\MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $dateValue = fn ($value) => $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : ($value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : '');

        $staff = $doctor?->staff;
        $email = $staff?->user?->email;
    @endphp

    <section class="surface-card p-5 sm:p-6">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Staff Information</h2>
            <p class="mt-1 text-sm text-slate-500">Update the doctor's hospital staff details.</p>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <x-crud.field name="full_name" label="Full Name" :value="old('full_name', $staff?->full_name ?: $staff?->name)" placeholder="Enter full name" maxlength="255" is-required />

            <x-crud.field name="employee_code" label="Employee Code" :value="old('employee_code', $staff?->employee_code)" placeholder="e.g. DOC-001" maxlength="50" is-required />

            <div class="space-y-1.5">
                <label for="gender_option_id" class="field-label">Gender</label>
                <select id="gender_option_id" name="gender_option_id" class="input-control">
                    <option value="">Select gender</option>
                    @foreach ($genders as $gender)
                        <option value="{{ $gender->id }}" @selected((string) old('gender_option_id', $staff?->gender_option_id) === (string) $gender->id)>
                            {{ $gender->label ?: $gender->value }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('gender_option_id')" />
            </div>

            <div class="space-y-1.5">
                <label for="date_of_birth" class="field-label">Date of Birth</label>
                <input id="date_of_birth" name="date_of_birth" type="date" value="{{ $dateValue(old('date_of_birth', $staff?->date_of_birth)) }}" class="input-control">
                <x-input-error :messages="$errors->get('date_of_birth')" />
            </div>

            <x-crud.field name="phone" label="Phone" :value="old('phone', $staff?->phone)" placeholder="09xxxxxxxxx" maxlength="30" />

            <div class="space-y-1.5">
                <label for="email" class="field-label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" class="input-control" maxlength="255" @if ($email) readonly @endif>
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div class="space-y-1.5">
                <label for="department_id" class="field-label">Department</label>
                <select id="department_id" name="department_id" class="input-control">
                    <option value="">Select department</option>
                    @foreach (($departments ?? []) as $department)
                        <option value="{{ $department->id }}" @selected((string) old('department_id', $staff?->department_id) === (string) $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('department_id')" />
            </div>

            <div class="space-y-1.5">
                <label for="employment_status_option_id" class="field-label">Employment Type</label>
                <select id="employment_status_option_id" name="employment_status_option_id" class="input-control">
                    <option value="">Select employment type</option>
                    @foreach ($employmentStatuses as $status)
                        <option value="{{ $status->id }}" @selected((string) old('employment_status_option_id', $staff?->employment_status_option_id) === (string) $status->id)>
                            {{ $status->label ?: $status->value }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('employment_status_option_id')" />
            </div>

            <div class="space-y-1.5">
                <label for="hire_date" class="field-label">Joining Date</label>
                <input id="hire_date" name="hire_date" type="date" value="{{ $dateValue(old('hire_date', $staff?->hire_date)) }}" class="input-control">
                <x-input-error :messages="$errors->get('hire_date')" />
            </div>
        </div>
    </section>

    <section class="surface-card p-5 sm:p-6">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Doctor Professional Information</h2>
            <p class="mt-1 text-sm text-slate-500">Update the doctor's professional and billing details.</p>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <x-crud.field name="license_number" label="Medical License Number" :value="old('license_number', $doctor?->license_number)" placeholder="Medical license number" maxlength="100" is-required />
            <x-crud.field name="specialization" label="Specialization" :value="old('specialization', $doctor?->specialization)" placeholder="Cardiology" maxlength="150" />
            <x-crud.field name="qualification" label="Qualification" type="textarea" :value="old('qualification', $doctor?->qualification)" placeholder="Medical qualifications" rows="4" />
            <x-crud.field name="consultation_fee" label="Consultation Fee" type="number" :value="old('consultation_fee', $doctor?->consultation_fee ?? 0)" min="0" step="0.01" is-required />
        </div>
    </section>
@endif
