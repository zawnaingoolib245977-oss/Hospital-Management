<?php

namespace App\Services;

use App\Contracts\PatientInterface;
use App\Contracts\DoctorProfileInterface;
use App\Models\Address;
use App\Models\Country;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\State;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

class Patients extends Common
{
    public function __construct(protected PatientInterface $patient, private DoctorProfileInterface $doctorProfiles)
    {
        parent::__construct($patient);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->patient->query()
            ->with(['user', 'genderOption', 'residentialAddress']);

        $doctorProfileId = $this->doctorProfileIdForCurrentDoctor();
        if ($doctorProfileId !== null) {
            $query = $this->patient->queryForDoctor($doctorProfileId)
                ->with(['user', 'genderOption', 'residentialAddress']);
        }

        if (Request::filled('search')) {
            $search = trim((string) Request::input('search'));

            $query->where(function ($query) use ($search): void {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('patient_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (Request::filled('gender')) {
            $query->where('gender_option_id', Request::integer('gender'));
        }

        return $query->latest('id')->paginate(10)->withQueryString();
    }

    public function getIndexData(): array
    {
        $patients = $this->patient->getModelInstance()->newQuery();

        return [
            'genders' => MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'gender'))
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
            'addresses' => Address::query()->latest('id')->get(),
            'countries' => Country::query()->orderBy('name')->get(),
            'addressCountries' => Country::query()->where('iso2', 'MM')->orderBy('name')->get(),
            'addressStates' => State::query()->orderBy('name')->get(),
            'totalPatients' => (clone $patients)->count(),
            'linkedPatients' => (clone $patients)->whereNotNull('user_id')->count(),
            'guestPatients' => (clone $patients)->whereNull('user_id')->count(),
        ];
    }

    public function findById(int $id)
    {
        $query = $this->patient->query();
        $doctorProfileId = $this->doctorProfileIdForCurrentDoctor();
        if ($doctorProfileId !== null) {
            $query = $this->patient->queryForDoctor($doctorProfileId);
        }

        return $query
            ->with([
                'user', 'genderOption', 'residentialAddress',
                'permanentAddress.state', 'permanentAddress.district', 'permanentAddress.township',
                'currentAddress.state', 'currentAddress.district', 'currentAddress.township',
                'appointments', 'visits', 'invoices', 'medicalRecord',
            ])
            ->findOrFail($id);
    }

    private function doctorProfileIdForCurrentDoctor(): ?int
    {
        $user = request()->user();
        $role = request()->attributes->get('activeRole');
        $isDoctor = ($role && strtolower((string) $role->name) === 'doctor')
            || ($role === null && $user?->hasRole('Doctor'));

        if (! $isDoctor || ! $user?->hasRole('Doctor')) {
            return null;
        }

        return $this->doctorProfiles->findByUserId((int) $user->getKey())?->getKey() ?? -1;
    }

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data): Patient {
            [$permanentData, $currentData, $sameAsPermanent, $countryId] = $this->extractAddressData($data);
            $data['patient_code'] = $this->generatePatientCode();
            $data['user_id'] = null;

            unset($data['patient_code_confirmation']);

            $patient = $this->patient->create($data);
            $permanentAddress = $this->createPatientAddress($patient, $permanentData, $countryId);
            $currentAddress = $sameAsPermanent
                ? $permanentAddress
                : $this->createPatientAddress($patient, $currentData, $countryId);
            $this->setPatientAddresses($patient, $permanentAddress?->getKey(), $currentAddress?->getKey());

            return $patient;
        });
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Patient {
            [$permanentData, $currentData, $sameAsPermanent, $countryId] = $this->extractAddressData($data);
            unset($data['patient_code'], $data['user_id']);

            $patient = $this->patient->query()->with(['permanentAddress', 'currentAddress', 'residentialAddress'])->findOrFail($id);
            $patient->update($data);
            $existingPermanentId = $patient->permanent_address_id ?? $patient->residential_address_id;
            $existingCurrentId = $patient->current_address_id ?? $patient->residential_address_id;
            $permanentAddress = $this->createPatientAddress($patient, $permanentData, $countryId);
            $permanentAddressId = $permanentAddress?->getKey() ?? $existingPermanentId;
            $currentAddress = $sameAsPermanent
                ? ($permanentAddress ?? Address::query()->find($permanentAddressId))
                : $this->createPatientAddress($patient, $currentData, $countryId);
            $currentAddressId = $sameAsPermanent
                ? $currentAddress?->getKey()
                : ($currentAddress?->getKey() ?? $existingCurrentId);
            $this->setPatientAddresses($patient, $permanentAddressId, $currentAddressId);

            return $patient->refresh()->load([
                'user',
                'genderOption',
                'residentialAddress',
                'permanentAddress.state', 'permanentAddress.district', 'permanentAddress.township',
                'currentAddress.state', 'currentAddress.district', 'currentAddress.township',
                'appointments',
                'visits',
                'invoices',
                'medicalRecord',
            ]);
        });
    }

    private function extractAddressData(array &$data): array
    {
        $permanent = $data['permanent_address'] ?? [];
        $current = $data['current_address'] ?? [];
        $sameAsPermanent = (bool) ($data['current_address_same_as_permanent'] ?? false);
        $countryId = $data['country_id'] ?? null;
        if (! is_array($permanent)) {
            $permanent = [];
        }
        if (! is_array($current)) {
            $current = [];
        }
        if (! filled($permanent['street'] ?? null) && filled($data['address_line_1'] ?? null)) {
            $permanent = array_merge($permanent, [
                'street' => $data['address_line_1'],
                'additional_details' => $data['address_line_2'] ?? null,
            ]);
        }
        unset($data['permanent_address'], $data['current_address'], $data['current_address_same_as_permanent'], $data['country_id'], $data['address_line_1'], $data['address_line_2']);

        return [$permanent, $current, $sameAsPermanent, $countryId];
    }

    private function createPatientAddress(Patient $patient, array $data, ?int $countryId): ?Address
    {
        if (! collect($data)->contains(fn ($value) => filled($value))) {
            return null;
        }

        $streetLine = collect([
            $data['region_text'] ?? null,
            $data['district_text'] ?? null,
            $data['township_text'] ?? null,
            $data['street'] ?? null,
        ])->filter(fn ($value) => filled($value))->join(', ');

        $address = new Address();
        $address->addressable()->associate($patient);
        $address->fill([
            'country_id' => $countryId,
            'state_id' => $data['state_id'] ?? null,
            'district_id' => $data['district_id'] ?? null,
            'township_id' => $data['township_id'] ?? null,
            'address_line_1' => $streetLine,
            'address_line_2' => $data['additional_details'] ?? null,
            'landmark' => $data['ward'] ?? null,
            'unit_number' => $data['house_number'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
        ]);
        $address->save();

        return $address;
    }

    private function setPatientAddresses(Patient $patient, ?int $permanentAddressId, ?int $currentAddressId): void
    {
        $patient->forceFill([
            'permanent_address_id' => $permanentAddressId,
            'current_address_id' => $currentAddressId,
            'residential_address_id' => $currentAddressId ?? $permanentAddressId,
        ])->save();
    }

    private function generatePatientCode(): string
    {
        do {
            $code = 'PT-' . Str::upper(Str::random(8));
        } while ($this->patient->query()->where('patient_code', $code)->exists());

        return $code;
    }
}
