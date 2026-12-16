<?php

namespace App\Services;

use App\Contracts\DoctorProfileInterface;
use App\Models\Department;
use App\Models\Staff;
use Illuminate\Support\Facades\Request;
use App\Models\DoctorProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\Country;

class DoctorProfiles extends Common
{
    public function __construct(protected DoctorProfileInterface $doctorProfile, protected Staffs $staffs)
    {
        parent::__construct($doctorProfile);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->doctorProfile->query()
            ->with(['staff.user', 'staff.department', 'staff.employmentStatusOption']);

        if (Request::filled('search')) {
            $search = trim((string) Request::input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('license_number', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%")
                    ->orWhereHas('staff', function ($staff) use ($search) {
                        $staff->where('full_name', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($u) => $u->where('first_name', 'like', "%{$search}%")
                                ->orWhere('middle_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%"));
                    });
            });
        }

        if (Request::filled('department')) {
            $query->whereHas('staff', fn ($q) => $q->where('department_id', Request::input('department')));
        }

        if (Request::filled('status')) {
            $status = Request::input('status');
            $query->whereHas('staff.employmentStatusOption', fn ($q) => $q->where('key', $status));
        }

        return $query->latest('id')->paginate(10)->withQueryString();
    }

    public function getIndexData(): array
    {
        $profiles = $this->doctorProfile->getModelInstance()->newQuery();

        return [
            'departments' => Department::query()->active()->orderBy('name')->get(['id', 'name']),
            'countries' => Country::query()->orderBy('name')->get(['id', 'name']),
            'staffOptions' => Staff::query()
                ->with('user')
                ->orderBy('employee_code')
                ->get(),
            'totalDoctors' => (clone $profiles)->count(),
            'activeDoctors' => (clone $profiles)->whereHas('staff.employmentStatusOption', fn ($q) => $q->where('key', 'active'))->count(),
            'inactiveDoctors' => (clone $profiles)->whereHas('staff.employmentStatusOption', fn ($q) => $q->where('key', 'inactive'))->count(),
            'departmentCount' => Department::query()->count(),
        ];
    }

    public function findById(int $id)
    {
        return $this->doctorProfile->query()
            ->with(['staff.user', 'staff.department', 'staff.employmentStatusOption', 'staff.residentialAddress.country'])
            ->findOrFail($id);
    }

    public function create(array $data): Model
    {
        if (isset($data['staff_id'])) {
            $doctorRole = Role::query()
                ->where('guard_name', 'web')
                ->where('name', 'Doctor')
                ->firstOrFail();

            Staff::query()
                ->whereKey((int) $data['staff_id'])
                ->update(['role_id' => $doctorRole->getKey()]);

            $addressData = array_intersect_key($data, array_flip(['address_line_1', 'address_line_2', 'country_id']));
            unset($data['address_line_1'], $data['address_line_2'], $data['country_id']);
            $staff = Staff::query()->findOrFail((int) $data['staff_id']);
            if (filled($addressData['address_line_1'] ?? null)) {
                $this->staffs->createResidentialAddress($staff, $addressData);
            }
            $doctor = parent::create($data);

            return $doctor instanceof DoctorProfile
                ? $doctor
                : throw new \LogicException('Doctor profile creation returned an invalid model.');
        }

        return DB::transaction(function () use ($data): DoctorProfile {
            $addressData = array_intersect_key($data, array_flip(['address_line_1', 'address_line_2', 'country_id']));
            $doctorRole = Role::query()
                ->where('guard_name', 'web')
                ->where('name', 'Doctor')
                ->firstOrFail();

            $staff = Staff::query()->create([
                'user_id' => null,
                'role_id' => $doctorRole->getKey(),
                'full_name' => $data['full_name'],
                'employee_code' => $this->staffs->nextEmployeeCode(),
                'department_id' => $data['department_id'] ?? null,
                'phone' => $data['phone'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender_option_id' => $data['gender_option_id'] ?? null,
                'hire_date' => $data['hire_date'] ?? null,
                'employment_status_option_id' => $data['employment_status_option_id'] ?? null,
            ]);
            $this->staffs->createResidentialAddress($staff, $addressData);

            $doctor = $this->doctorProfile->create([
                'staff_id' => $staff->getKey(),
                'license_number' => $data['license_number'],
                'specialization' => $data['specialization'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'consultation_fee' => $data['consultation_fee'],
            ]);

            return $doctor->load(['staff.user', 'staff.department', 'staff.employmentStatusOption']);
        });
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): DoctorProfile {
            $doctor = $this->doctorProfile->query()
                ->with('staff')
                ->findOrFail($id);

            $staff = $doctor->staff;
            $doctorRole = Role::query()
                ->where('guard_name', 'web')
                ->where('name', 'Doctor')
                ->firstOrFail();

            $staff->update([
                'full_name' => $data['full_name'],
                'role_id' => $doctorRole->getKey(),
                'gender_option_id' => $data['gender_option_id'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'phone' => $data['phone'] ?? null,
                'department_id' => $data['department_id'] ?? null,
                'employment_status_option_id' => $data['employment_status_option_id'] ?? null,
                'hire_date' => $data['hire_date'] ?? null,
            ]);

            if (filled($data['address_line_1'] ?? null)) {
                $this->staffs->updateResidentialAddress($staff, $data);
            }

            $doctor->update([
                'license_number' => $data['license_number'],
                'specialization' => $data['specialization'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'consultation_fee' => $data['consultation_fee'],
            ]);

            return $doctor->refresh()->load([
                'staff.user',
                'staff.department',
                'staff.employmentStatusOption',
                'staff.residentialAddress.country',
            ]);
        });
    }

    public function deactivate(int $id): Model
    {
        return $this->setStaffStatus($id, 'inactive');
    }

    public function reactivate(int $id): Model
    {
        return $this->setStaffStatus($id, 'active');
    }

    private function setStaffStatus(int $id, string $statusKey): DoctorProfile
    {
        return DB::transaction(function () use ($id, $statusKey): DoctorProfile {
            $doctor = $this->doctorProfile->query()
                ->with('staff')
                ->findOrFail($id);

            $status = MasterDataItem::query()
                ->where('key', $statusKey)
                ->whereHas('category', fn ($query) => $query->where('key', 'status'))
                ->where('is_active', true)
                ->firstOrFail();

            $doctor->staff->update([
                'employment_status_option_id' => $status->id,
            ]);

            return $doctor->refresh()->load([
                'staff.user',
                'staff.department',
                'staff.employmentStatusOption',
            ]);
        });
    }
}
