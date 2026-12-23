@csrf

@php
    $currentStaff = $staff ?? null;

    $dateValue = function ($value) {
        if (empty($value)) {
            return '';
        }

        return $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : \Illuminate\Support\Carbon::parse($value)->format('Y-m-d');
    };

    $currentUserId = old('user_id', $currentStaff?->user_id ?? '');

    $currentUser = $currentStaff?->user;
@endphp

@if ($currentStaff)
    <section class="surface-card p-5 sm:p-6">
        <h2 class="text-sm font-semibold text-slate-900">Read-only Staff Account Details</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <div>
                <p class="field-label">Staff code</p>
                <p class="mt-2 text-sm text-slate-700">{{ $currentStaff->employee_code }}</p>
            </div>
            <div>
                <p class="field-label">Staff role / staff type</p>
                <p class="mt-2 text-sm text-slate-700">{{ $currentStaff->role?->name ?: $currentStaff->position }}</p>
            </div>
            <div>
                <p class="field-label">Linked User Account</p>
                <p class="mt-2 text-sm text-slate-700">
                    {{ $currentUser ? $currentUser->name.' (#'.$currentUser->id.')' : 'No linked login account' }}
                </p>
            </div>
            <div>
                <p class="field-label">Login email</p>
                <p class="mt-2 text-sm text-slate-700">{{ $currentUser?->email ?: '—' }}</p>
            </div>
            <div class="sm:col-span-2">
                <p class="field-label">Profile photo</p>
                <p class="mt-2 text-sm text-slate-500">Managed by the staff member from their own Profile page.</p>
            </div>
        </div>
    </section>

    <section class="surface-card p-5 sm:p-6">
        <h2 class="text-sm font-semibold text-slate-900">Editable Staff Details</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="full_name" class="field-label">Full name <span class="text-rose-600">*</span></label>
                <input id="full_name" name="full_name" type="text" required maxlength="255"
                    value="{{ old('full_name', $currentStaff->full_name ?: $currentUser?->name) }}"
                    class="input-control" autocomplete="name">
                <x-input-error :messages="$errors->get('full_name')" />
            </div>

            <div>
                <label for="department_id" class="field-label">Department <span class="text-rose-600">*</span></label>
                <select id="department_id" name="department_id" class="input-control" required>
                    <option value="">Select department</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) old('department_id', $currentStaff->department_id) === (string) $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('department_id')" />
            </div>

            <div>
                <label for="phone" class="field-label">Phone number</label>
                <input id="phone" name="phone" type="tel" maxlength="30"
                    value="{{ old('phone', $currentStaff->phone) }}" class="input-control">
                <x-input-error :messages="$errors->get('phone')" />
            </div>

            <div class="sm:col-span-2">
                <h3 class="field-label">Address</h3>
                <div class="mt-2 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="address_line_1" class="sr-only">Address line 1</label>
                        <input id="address_line_1" name="address_line_1" type="text" maxlength="255"
                            value="{{ old('address_line_1', $currentStaff->residentialAddress?->address_line_1) }}"
                            class="input-control" placeholder="Address line 1">
                        <x-input-error :messages="$errors->get('address_line_1')" />
                    </div>
                    <div>
                        <label for="address_line_2" class="sr-only">Address line 2</label>
                        <input id="address_line_2" name="address_line_2" type="text" maxlength="255"
                            value="{{ old('address_line_2', $currentStaff->residentialAddress?->address_line_2) }}"
                            class="input-control" placeholder="Address line 2">
                        <x-input-error :messages="$errors->get('address_line_2')" />
                    </div>
                    <div>
                        <label for="country_id" class="sr-only">Country</label>
                        <select id="country_id" name="country_id" class="input-control">
                            <option value="">Select country</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" @selected((string) old('country_id', $currentStaff->residentialAddress?->country_id) === (string) $country->id)>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('country_id')" />
                    </div>
                </div>
            </div>

            <div>
                <label for="employment_status_option_id" class="field-label">Employment status <span class="text-rose-600">*</span></label>
                <select id="employment_status_option_id" name="employment_status_option_id" class="input-control" required>
                    @foreach ($employmentStatuses->whereIn('key', ['active', 'inactive']) as $status)
                        <option value="{{ $status->id }}" @selected((string) old('employment_status_option_id', $currentStaff->employment_status_option_id) === (string) $status->id)>
                            {{ $status->label ?: $status->value }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('employment_status_option_id')" />
            </div>
        </div>
    </section>
@else

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Hospital Staff Role</h2>
    <p class="mt-1 text-sm text-slate-500">
        Assign the Staff member's hospital role.
    </p>

    <div class="mt-5">
        <label for="role_id" class="field-label">
            Staff role <span class="text-rose-600">*</span>
        </label>

        <select id="role_id" name="role_id" class="input-control" required>
            <option value="">Select staff role</option>
            @foreach ($staffRoles as $staffRole)
                <option value="{{ $staffRole->id }}"
                    {{ (string) old('role_id', $currentStaff?->role_id ?? '') === (string) $staffRole->id ? 'selected' : '' }}>
                    {{ $staffRole->name }}
                </option>
            @endforeach
        </select>

        <x-input-error :messages="$errors->get('role_id')" />

        @if ($currentUser)
            <p class="mt-2 text-sm text-slate-500">
                Linked User: {{ $currentUser->name }} — {{ $currentUser->email }}
            </p>
        @else
            <p class="mt-2 text-sm text-slate-500">
                This Staff record will be created without a User login account.
            </p>
        @endif
    </div>
</section>

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Employment Details</h2>
    <p class="mt-1 text-sm text-slate-500">
        Provide the staff member's employment information.
    </p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="full_name" class="field-label">
                Full name <span class="text-rose-600">*</span>
            </label>

            <input
                id="full_name"
                name="full_name"
                type="text"
                value="{{ old('full_name', $currentStaff?->full_name ?? '') }}"
                class="input-control"
                required
                maxlength="255"
                placeholder="Enter staff full name"
                autocomplete="name"
            >

            <x-input-error :messages="$errors->get('full_name')" />
        </div>

        <div>
            <p class="field-label">Employee code</p>
            <p class="mt-2 text-sm text-slate-500">Generated automatically when the Staff record is created.</p>
        </div>

        <div>
            <label for="department_id" class="field-label">Department</label>

            <select id="department_id" name="department_id" class="input-control">
                <option value="">Select department</option>

                @foreach ($departments as $department)
                    <option
                        value="{{ $department->id }}"
                        {{ (string) old('department_id', $currentStaff?->department_id ?? '') === (string) $department->id ? 'selected' : '' }}
                    >
                        {{ $department->name }}
                    </option>
                @endforeach
            </select>

            <x-input-error :messages="$errors->get('department_id')" />
        </div>

        <div>
            <label for="phone" class="field-label">Phone number</label>

            <input
                id="phone"
                name="phone"
                type="tel"
                value="{{ old('phone', $currentStaff?->phone ?? '') }}"
                class="input-control"
                placeholder="09xxxxxxxxx"
            >

            <x-input-error :messages="$errors->get('phone')" />
        </div>

        <div>
            <label for="employment_status_option_id" class="field-label">
                Employment status
            </label>

            <select
                id="employment_status_option_id"
                name="employment_status_option_id"
                class="input-control"
            >
                <option value="">Select status</option>

                @foreach ($employmentStatuses->whereIn('key', ['active', 'inactive']) as $status)
                    <option
                        value="{{ $status->id }}"
                        {{ (string) old('employment_status_option_id', $currentStaff?->employment_status_option_id ?? '') === (string) $status->id ? 'selected' : '' }}
                    >
                        {{ $status->label ?: $status->value }}
                    </option>
                @endforeach
            </select>

            <x-input-error :messages="$errors->get('employment_status_option_id')" />
        </div>

        <div>
            <label for="date_of_birth" class="field-label">Date of birth</label>

            <input
                id="date_of_birth"
                name="date_of_birth"
                type="date"
                value="{{ old('date_of_birth', $dateValue($currentStaff?->date_of_birth)) }}"
                class="input-control"
            >

            <x-input-error :messages="$errors->get('date_of_birth')" />
        </div>

        <div>
            <label for="hire_date" class="field-label">Hire date</label>

            <input
                id="hire_date"
                name="hire_date"
                type="date"
                value="{{ old('hire_date', $dateValue($currentStaff?->hire_date)) }}"
                class="input-control"
            >

            <x-input-error :messages="$errors->get('hire_date')" />
        </div>

        <div class="sm:col-span-2">
            <label for="gender_option_id" class="field-label">Gender</label>

            <select id="gender_option_id" name="gender_option_id" class="input-control">
                <option value="">Select gender</option>

                @foreach ($genders as $gender)
                    <option
                        value="{{ $gender->id }}"
                        {{ (string) old('gender_option_id', $currentStaff?->gender_option_id ?? '') === (string) $gender->id ? 'selected' : '' }}
                    >
                        {{ $gender->label ?: $gender->value }}
                    </option>
                @endforeach
            </select>

            <x-input-error :messages="$errors->get('gender_option_id')" />
        </div>

        <div class="sm:col-span-2">
            <h3 class="field-label">Address <span class="font-normal text-slate-500">(optional)</span></h3>
            <div class="mt-2 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="address_line_1" class="sr-only">Address line 1</label>
                    <input id="address_line_1" name="address_line_1" type="text" maxlength="255" value="{{ old('address_line_1') }}" class="input-control" placeholder="Address line 1">
                    <x-input-error :messages="$errors->get('address_line_1')" />
                </div>
                <div>
                    <label for="address_line_2" class="sr-only">Address line 2</label>
                    <input id="address_line_2" name="address_line_2" type="text" maxlength="255" value="{{ old('address_line_2') }}" class="input-control" placeholder="Address line 2">
                    <x-input-error :messages="$errors->get('address_line_2')" />
                </div>
                <div>
                    <label for="country_id" class="sr-only">Country</label>
                    <select id="country_id" name="country_id" class="input-control">
                        <option value="">Select country</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected((string) old('country_id') === (string) $country->id)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('country_id')" />
                </div>
            </div>
        </div>
    </div>
</section>
@endif
