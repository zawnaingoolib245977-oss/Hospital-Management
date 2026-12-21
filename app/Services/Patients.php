<?php

namespace App\Services;

use App\Contracts\PatientInterface;
use App\Contracts\DoctorProfileInterface;
use App\Models\Address;
use App\Models\MasterDataItem;
use App\Models\Patient;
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
            ->with(['user', 'genderOption', 'residentialAddress', 'appointments', 'visits', 'invoices', 'medicalRecord'])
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
            $data['patient_code'] = $this->generatePatientCode();
            $data['user_id'] = null;

            unset($data['patient_code_confirmation']);

            return $this->patient->create($data);
        });
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Patient {
            unset($data['patient_code'], $data['user_id']);

            $patient = $this->patient->query()->findOrFail($id);
            $patient->update($data);

            return $patient->refresh()->load([
                'user',
                'genderOption',
                'residentialAddress',
                'appointments',
                'visits',
                'invoices',
                'medicalRecord',
            ]);
        });
    }

    private function generatePatientCode(): string
    {
        do {
            $code = 'PT-' . Str::upper(Str::random(8));
        } while ($this->patient->query()->where('patient_code', $code)->exists());

        return $code;
    }
}
