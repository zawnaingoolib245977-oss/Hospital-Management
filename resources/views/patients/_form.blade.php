@php
    $currentPatient = $patient ?? ($data ?? null);

    $dateValue = function ($value) {
        if (empty($value)) {
            return '';
        }

        return $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : \Illuminate\Support\Carbon::parse($value)->format('Y-m-d');
    };
@endphp

@csrf

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Personal Information</h2>
    <p class="mt-1 text-sm text-slate-500">Basic patient identity and demographic details.</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <x-crud.field
            name="full_name"
            label="Full Name"
            :value="old('full_name', $currentPatient?->full_name)"
            placeholder="Enter patient full name"
            maxlength="150"
            is-required
        />

        <div class="space-y-1.5">
            <label for="date_of_birth" class="field-label">Date of Birth</label>
            <input
                id="date_of_birth"
                name="date_of_birth"
                type="date"
                value="{{ $dateValue(old('date_of_birth', $currentPatient?->date_of_birth)) }}"
                class="input-control"
            >
            <x-input-error :messages="$errors->get('date_of_birth')" />
        </div>

        <div class="space-y-1.5 sm:col-span-2">
            <label for="gender_option_id" class="field-label">Gender</label>
            <select id="gender_option_id" name="gender_option_id" class="input-control">
                <option value="">Select gender</option>
                @foreach (($genders ?? []) as $gender)
                    <option
                        value="{{ $gender->id }}"
                        @selected((string) old('gender_option_id', $currentPatient?->gender_option_id) === (string) $gender->id)
                    >
                        {{ $gender->label ?: $gender->value }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('gender_option_id')" />
        </div>
    </div>
</section>

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Contact Information</h2>
    <p class="mt-1 text-sm text-slate-500">Primary phone, email, and residential address.</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <x-crud.field
            name="phone"
            label="Phone"
            type="tel"
            :value="old('phone', $currentPatient?->phone)"
            placeholder="09xxxxxxxxx"
            maxlength="30"
        />

        <x-crud.field
            name="email"
            label="Email"
            type="email"
            :value="old('email', $currentPatient?->email)"
            placeholder="patient@example.com"
            maxlength="150"
        />

        <div class="space-y-1.5 sm:col-span-2">
            <label for="residential_address_id" class="field-label">Residential Address</label>
            <select id="residential_address_id" name="residential_address_id" class="input-control">
                <option value="">Select residential address</option>
                @foreach (($addresses ?? []) as $address)
                    @php
                        $addressLabel = collect([
                            $address->address_line_1,
                            $address->building_name,
                            $address->landmark,
                        ])->filter()->join(', ');
                    @endphp
                    <option
                        value="{{ $address->id }}"
                        @selected((string) old('residential_address_id', $currentPatient?->residential_address_id) === (string) $address->id)
                    >
                        {{ $addressLabel ?: 'Address #' . $address->id }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('residential_address_id')" />
        </div>
    </div>
</section>

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Emergency Contact</h2>
    <p class="mt-1 text-sm text-slate-500">Contact to reach in case of an emergency.</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <x-crud.field
            name="emergency_contact_name"
            label="Emergency Contact Name"
            :value="old('emergency_contact_name', $currentPatient?->emergency_contact_name)"
            placeholder="Enter contact name"
            maxlength="150"
        />

        <x-crud.field
            name="emergency_contact_phone"
            label="Emergency Contact Phone"
            type="tel"
            :value="old('emergency_contact_phone', $currentPatient?->emergency_contact_phone)"
            placeholder="09xxxxxxxxx"
            maxlength="30"
        />

        <x-crud.field
            name="emergency_contact_relationship"
            label="Relationship"
            :value="old('emergency_contact_relationship', $currentPatient?->emergency_contact_relationship)"
            placeholder="e.g. Parent, Spouse, Sibling"
            maxlength="50"
            class="sm:col-span-2"
        />
    </div>
</section>
