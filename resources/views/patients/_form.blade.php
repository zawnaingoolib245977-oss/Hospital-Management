@php
    $currentPatient = $patient ?? ($data ?? null);
    $legacyAddress = $currentPatient?->residentialAddress;
    $permanentAddress = $currentPatient?->permanentAddress ?? $legacyAddress;
    $currentAddress = $currentPatient?->currentAddress ?? $legacyAddress;
    $defaultSameAddress = $permanentAddress && $currentAddress && $permanentAddress->getKey() === $currentAddress->getKey();
    $selectedCountryId = old('country_id', $permanentAddress?->country_id ?? $currentAddress?->country_id ?? ($countries ?? collect())->firstWhere('iso2', 'MM')?->id);
    $statesForAddress = ($addressStates ?? collect())->where('country_id', $selectedCountryId)->values();

    $dateValue = function ($value) {
        if (empty($value)) {
            return '';
        }

        return $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : \Illuminate\Support\Carbon::parse($value)->format('Y-m-d');
    };

    $locationOptions = function ($address) use ($statesForAddress) {
        return [
            'states' => $statesForAddress,
            'districts' => $address?->state?->districts()->orderBy('name')->get() ?? collect(),
            'townships' => $address?->district?->townships()->orderBy('name')->get() ?? collect(),
        ];
    };
@endphp

@csrf

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Personal Information</h2>
    <p class="mt-1 text-sm text-slate-500">Basic patient identity and demographic details.</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <x-crud.field name="full_name" label="Full Name" :value="old('full_name', $currentPatient?->full_name)" placeholder="Enter patient full name" maxlength="150" is-required />

        <div class="space-y-1.5">
            <label for="date_of_birth" class="field-label">Date of Birth</label>
            <input id="date_of_birth" name="date_of_birth" type="date" value="{{ $dateValue(old('date_of_birth', $currentPatient?->date_of_birth)) }}" class="input-control">
            <x-input-error :messages="$errors->get('date_of_birth')" />
        </div>

        <div class="space-y-1.5 sm:col-span-2">
            <label for="gender_option_id" class="field-label">Gender</label>
            <select id="gender_option_id" name="gender_option_id" class="input-control">
                <option value="">Select gender</option>
                @foreach (($genders ?? []) as $gender)
                    <option value="{{ $gender->id }}" @selected((string) old('gender_option_id', $currentPatient?->gender_option_id) === (string) $gender->id)>{{ $gender->label ?: $gender->value }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('gender_option_id')" />
        </div>
    </div>
</section>

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Contact Information</h2>
    <p class="mt-1 text-sm text-slate-500">Primary phone and email.</p>

    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <x-crud.field name="phone" label="Phone" type="tel" :value="old('phone', $currentPatient?->phone)" placeholder="09xxxxxxxxx" maxlength="30" />
        <x-crud.field name="email" label="Email" type="email" :value="old('email', $currentPatient?->email)" placeholder="patient@example.com" maxlength="150" />
    </div>
</section>

<input type="hidden" name="country_id" value="{{ $selectedCountryId }}">
<x-input-error :messages="$errors->get('country_id')" />

@foreach ([['permanent', 'Permanent Address', $permanentAddress], ['current', 'Current Address', $currentAddress]] as [$addressType, $addressTitle, $address])
    @php($options = $locationOptions($address))
    <section class="surface-card space-y-4 p-5 sm:p-6" @if ($addressType === 'current') x-data="{ sameAsPermanent: {{ old('current_address_same_as_permanent', $defaultSameAddress) ? 'true' : 'false' }} }" @endif>
        <div>
            <h2 class="text-sm font-semibold text-slate-900">{{ $addressTitle }}</h2>
            @if ($addressType === 'current')
                <input type="hidden" name="current_address_same_as_permanent" value="0">
                <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="current_address_same_as_permanent" value="1" x-model="sameAsPermanent" @checked(old('current_address_same_as_permanent', $defaultSameAddress))>
                    Current Address is the same as Permanent Address
                </label>
            @else
                <p class="mt-1 text-sm text-slate-500">Select the administrative area, then enter the street and building details.</p>
            @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-2" data-address-type="{{ $addressType }}" @if ($addressType === 'current') x-show="!sameAsPermanent" x-cloak @endif x-data="patientAddressForm()">
            @foreach ([['state_id', 'Region / State', 'states'], ['district_id', 'District', 'districts'], ['township_id', 'Township', 'townships']] as [$field, $label, $endpoint])
                <div class="space-y-1.5">
                    <label class="field-label" for="{{ $addressType }}_{{ $field }}">{{ $label }}</label>
                    @if ($field === 'state_id' && $options['states']->isEmpty())
                        <input class="input-control" id="{{ $addressType }}_region_text" name="{{ $addressType }}_address[region_text]" value="{{ old($addressType.'_address.region_text') }}" placeholder="Enter region or state">
                    @elseif ($field !== 'state_id' && $options['states']->isEmpty())
                        <input class="input-control" id="{{ $addressType }}_{{ $field }}_text" name="{{ $addressType }}_address[{{ $field === 'district_id' ? 'district_text' : 'township_text' }}]" value="{{ old($addressType.'_address.'.($field === 'district_id' ? 'district_text' : 'township_text')) }}" placeholder="Enter {{ strtolower($label) }}">
                    @else
                        <select
                            class="input-control"
                            id="{{ $addressType }}_{{ $field }}"
                            name="{{ $addressType }}_address[{{ $field }}]"
                            x-ref="{{ $field }}"
                            @if ($field === 'state_id') @change="loadDistricts($event.target.value)"
                            @elseif ($field === 'district_id') @change="loadTownships($event.target.value)" @endif
                        >
                            <option value="">Select {{ strtolower($label) }}</option>
                            @foreach ($options[$endpoint] as $option)
                                <option value="{{ $option->id }}" @selected((string) old($addressType.'_address.'.$field, $address?->$field) === (string) $option->id)>{{ $option->name }}{{ $option->name_local ? ' ('.$option->name_local.')' : '' }}</option>
                            @endforeach
                        </select>
                    @endif
                    <x-input-error :messages="$errors->get($addressType.'_address.'.$field)" />
                </div>
            @endforeach

            <div class="space-y-1.5">
                <label class="field-label" for="{{ $addressType }}_ward">Ward / Village Tract</label>
                <input class="input-control" id="{{ $addressType }}_ward" name="{{ $addressType }}_address[ward]" value="{{ old($addressType.'_address.ward', $address?->landmark) }}" maxlength="255">
                <x-input-error :messages="$errors->get($addressType.'_address.ward')" />
            </div>
            <div class="space-y-1.5">
                <label class="field-label" for="{{ $addressType }}_street">Street / Road</label>
                <input class="input-control" id="{{ $addressType }}_street" name="{{ $addressType }}_address[street]" value="{{ old($addressType.'_address.street', $address?->address_line_1) }}" maxlength="255">
                <x-input-error :messages="$errors->get($addressType.'_address.street')" />
            </div>
            <div class="space-y-1.5">
                <label class="field-label" for="{{ $addressType }}_house_number">House / Building No.</label>
                <input class="input-control" id="{{ $addressType }}_house_number" name="{{ $addressType }}_address[house_number]" value="{{ old($addressType.'_address.house_number', $address?->unit_number) }}" maxlength="50">
                <x-input-error :messages="$errors->get($addressType.'_address.house_number')" />
            </div>
            <div class="space-y-1.5">
                <label class="field-label" for="{{ $addressType }}_postal_code">Postal Code <span class="font-normal text-slate-500">(optional)</span></label>
                <input class="input-control" id="{{ $addressType }}_postal_code" name="{{ $addressType }}_address[postal_code]" value="{{ old($addressType.'_address.postal_code', $address?->postal_code) }}" maxlength="20">
                <x-input-error :messages="$errors->get($addressType.'_address.postal_code')" />
            </div>
            <div class="space-y-1.5 sm:col-span-2">
                <label class="field-label" for="{{ $addressType }}_additional_details">Additional Address Details <span class="font-normal text-slate-500">(optional)</span></label>
                <input class="input-control" id="{{ $addressType }}_additional_details" name="{{ $addressType }}_address[additional_details]" value="{{ old($addressType.'_address.additional_details', $address?->address_line_2) }}" maxlength="255">
                <x-input-error :messages="$errors->get($addressType.'_address.additional_details')" />
            </div>
        </div>
        <x-input-error :messages="$errors->get($addressType.'_address')" />
    </section>
@endforeach

<script>
    function patientAddressForm() {
        const base = '/address-locations';
        return {
            async loadOptions(refName, url, label) {
                const select = this.$refs[refName];
                select.innerHTML = `<option value="">Loading ${label.toLowerCase()}...</option>`;
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                const options = response.ok ? await response.json() : [];
                select.innerHTML = `<option value="">Select ${label.toLowerCase()}</option>`;
                const fallbackName = refName === 'state_id' ? 'region_text' : `${refName.replace('_id', '')}_text`;
                this.$el.querySelector(`[name="${this.$el.dataset.addressType}_address[${fallbackName}]"]`)?.remove();
                options.forEach(option => {
                    const element = document.createElement('option');
                    element.value = option.id;
                    element.textContent = option.name_local ? `${option.name} (${option.name_local})` : option.name;
                    select.appendChild(element);
                });
                if (!options.length) {
                    select.setAttribute('aria-description', `No saved ${label.toLowerCase()} options. Enter a text value below.`);
                    const fallback = document.createElement('input');
                    fallback.type = 'text';
                    fallback.name = `${this.$el.dataset.addressType}_address[${fallbackName}]`;
                    fallback.maxLength = 150;
                    fallback.className = 'input-control mt-2';
                    fallback.placeholder = `Enter ${label.toLowerCase()} manually`;
                    select.insertAdjacentElement('afterend', fallback);
                }
            },
            async loadDistricts(stateId) {
                this.$refs.district_id.innerHTML = '<option value="">Select district</option>';
                this.$refs.township_id.innerHTML = '<option value="">Select township</option>';
                if (stateId) await this.loadOptions('district_id', `${base}/states/${stateId}/districts`, 'District');
            },
            async loadTownships(districtId) {
                this.$refs.township_id.innerHTML = '<option value="">Select township</option>';
                if (districtId) await this.loadOptions('township_id', `${base}/districts/${districtId}/townships`, 'Township');
            },
        };
    }
</script>

<section class="surface-card p-5 sm:p-6">
    <h2 class="text-sm font-semibold text-slate-900">Emergency Contact</h2>
    <p class="mt-1 text-sm text-slate-500">Contact to reach in case of an emergency.</p>
    <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <x-crud.field name="emergency_contact_name" label="Emergency Contact Name" :value="old('emergency_contact_name', $currentPatient?->emergency_contact_name)" placeholder="Enter contact name" maxlength="150" />
        <x-crud.field name="emergency_contact_phone" label="Emergency Contact Phone" type="tel" :value="old('emergency_contact_phone', $currentPatient?->emergency_contact_phone)" placeholder="09xxxxxxxxx" maxlength="30" />
        <x-crud.field name="emergency_contact_relationship" label="Relationship" :value="old('emergency_contact_relationship', $currentPatient?->emergency_contact_relationship)" placeholder="e.g. Parent, Spouse, Sibling" maxlength="50" class="sm:col-span-2" />
    </div>
</section>
