<?php

namespace App\Repositories;

use App\Contracts\AppointmentInterface;
use App\Models\Address;
use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataItem;
use App\Models\Patient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AppointmentRepository extends BaseRepository implements AppointmentInterface
{
    public function __construct()
    {
        parent::__construct('Appointment');
    }

    public function activeDepartments(): Collection
    {
        return Department::query()
            ->with('statusOption.category')
            ->whereHas('statusOption.category', fn ($query) => $query->where('key', 'status'))
            ->whereHas('statusOption', fn ($query) => $query
                ->where('key', 'active')
                ->where('is_active', true))
            ->orderBy('name')
            ->get(['id', 'name', 'status_option_id']);
    }

    public function eligibleDoctors(int $departmentId): Collection
    {
        return DoctorProfile::query()
            ->with([
                'staff.user',
                'staff.department.statusOption.category',
                'staff.employmentStatusOption.category',
            ])
            ->whereHas('staff', function ($query) use ($departmentId) {
                $query->where('department_id', $departmentId)
                    ->whereHas('employmentStatusOption.category', fn ($statusCategory) => $statusCategory->where('key', 'status'))
                    ->whereHas('employmentStatusOption', fn ($status) => $status
                        ->where('key', 'active')
                        ->where('is_active', true))
                    ->where(function ($staff) {
                        $staff->whereNull('user_id')
                            ->orWhereHas('user', fn ($user) => $user->where('is_active', true));
                    });
            })
            ->orderBy('id')
            ->get();
    }

    public function searchPatients(string $search): mixed
    {
        $query = Patient::query()->with(['genderOption', 'residentialAddress']);

        if ($search !== '') {
            $query->where(function ($patientQuery) use ($search) {
                $patientQuery->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('patient_code', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return $query->latest('id')->paginate(10)->withQueryString();
    }

    public function findPatient(int $patientId): Patient
    {
        return Patient::query()
            ->with(['genderOption', 'residentialAddress'])
            ->findOrFail($patientId);
    }

    public function findDepartment(int $departmentId): Department
    {
        return Department::query()
            ->with('statusOption.category')
            ->whereKey($departmentId)
            ->whereHas('statusOption.category', fn ($query) => $query->where('key', 'status'))
            ->whereHas('statusOption', fn ($query) => $query
                ->where('key', 'active')
                ->where('is_active', true))
            ->firstOrFail();
    }

    public function findDoctorForDepartment(int $doctorId, int $departmentId): DoctorProfile
    {
        return DoctorProfile::query()
            ->with(['staff.user', 'staff.department.statusOption.category', 'staff.employmentStatusOption.category'])
            ->whereKey($doctorId)
            ->whereHas('staff', fn ($staff) => $staff->where('department_id', $departmentId))
            ->firstOrFail();
    }

    public function genderOptions(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'gender'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function addresses(): Collection
    {
        return Address::query()->latest('id')->get();
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function recentAppointments(int $limit = 10): Collection
    {
        return Appointment::query()
            ->with([
                'patient:id,patient_code,full_name,phone,email',
                'doctorProfile:id,staff_id,license_number',
                'doctorProfile.staff:id,user_id,full_name,employee_code',
                'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
                'statusOption:id,key,value,label,is_active',
                'creator:id,first_name,middle_name,last_name,email',
            ])
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function paginatedAppointments(array $filters = []): mixed
    {
        $query = Appointment::query()->with([
            'patient:id,patient_code,full_name,phone,email',
            'doctorProfile:id,staff_id,license_number',
            'doctorProfile.staff:id,user_id,full_name,employee_code',
            'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
            'statusOption:id,key,value,label,is_active',
            'creator:id,first_name,middle_name,last_name,email',
        ]);

        if (($filters['search'] ?? '') !== '') {
            $search = trim((string) $filters['search']);
            $query->where(function ($appointmentQuery) use ($search) {
                $appointmentQuery->where('appointment_code', 'like', '%'.$search.'%')
                    ->orWhere('reason', 'like', '%'.$search.'%')
                    ->orWhereHas('patient', fn ($patient) => $patient
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('patient_code', 'like', '%'.$search.'%'))
                    ->orWhereHas('doctorProfile.staff', fn ($staff) => $staff
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('middle_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%')));
            });
        }

        if (($filters['date'] ?? '') !== '') {
            $query->whereDate('appointment_date', (string) $filters['date']);
        }

        if (($filters['status'] ?? '') !== '') {
            $query->whereHas('statusOption', fn ($status) => $status
                ->where('key', (string) $filters['status']));
        }

        return $query
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->paginate(10)
            ->withQueryString();
    }

    public function appointmentStatuses(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'appointment-status'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'key', 'value', 'label', 'is_active']);
    }
}
