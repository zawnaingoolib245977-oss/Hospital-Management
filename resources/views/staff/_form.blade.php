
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

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">User Account</h2>
    <p class="mt-1 text-sm text-slate-500">
        Select an existing user account created through User Management.
    </p>

    <div class="mt-5">
        <label for="user_id" class="field-label">
            Select User <span class="text-rose-600">*</span>
        </label>

        <select
            id="user_id"
            name="user_id"
            class="input-control"
            required
        >
            <option value="">Select user account</option>

            @if ($currentUser && $currentUserId == $currentUser->id)
                <option
                    value="{{ $currentUser->id }}"
                    @selected((string) $currentUserId === (string) $currentUser->id)
                >
                    {{ $currentUser->first_name }}
                    {{ $currentUser->middle_name }}
                    {{ $currentUser->last_name }}
                    — {{ $currentUser->email }}
                    (Current account)
                </option>
            @endif

            @foreach ($availableUsers as $user)
                <option
                    value="{{ $user->id }}"
                    @selected((string) $currentUserId === (string) $user->id)
                >
                    {{ $user->first_name }}
                    {{ $user->middle_name }}
                    {{ $user->last_name }}
                    — {{ $user->email }}
                </option>
            @endforeach
        </select>

        <x-input-error :messages="$errors->get('user_id')" />

        @if ($availableUsers->isEmpty() && ! $currentUser)
            <p class="mt-2 text-sm text-amber-600">
                No available user accounts. Please create a user account first.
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
        <div>
            <label for="employee_code" class="field-label">
                Employee code <span class="text-rose-600">*</span>
            </label>

            <input
                id="employee_code"
                name="employee_code"
                type="text"
                value="{{ old('employee_code', $currentStaff?->employee_code ?? '') }}"
                class="input-control"
                required
                placeholder="e.g. STF-001"
            >

            <x-input-error :messages="$errors->get('employee_code')" />
        </div>

        <div>
            <label for="department_id" class="field-label">Department</label>

            <select id="department_id" name="department_id" class="input-control">
                <option value="">Select department</option>

                @foreach ($departments as $department)
                    <option
                        value="{{ $department->id }}"
                        @selected((string) old('department_id', $currentStaff?->department_id ?? '') === (string) $department->id)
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

                @foreach ($employmentStatuses as $status)
                    <option
                        value="{{ $status->id }}"
                        @selected((string) old('employment_status_option_id', $currentStaff?->employment_status_option_id ?? '') === (string) $status->id)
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
                        @selected((string) old('gender_option_id', $currentStaff?->gender_option_id ?? '') === (string) $gender->id)
                    >
                        {{ $gender->label ?: $gender->value }}
                    </option>
                @endforeach
            </select>

            <x-input-error :messages="$errors->get('gender_option_id')" />
        </div>
    </div>
</section>
