<?php

namespace App\Services;

use App\Contracts\DoctorProfileInterface;
use App\Models\Department;
use App\Models\Staff;
use Illuminate\Support\Facades\Request;

class DoctorProfiles extends Common
{
    public function __construct(protected DoctorProfileInterface $doctorProfile)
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
                    ->orWhereHas('staff.user', fn ($u) => $u->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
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
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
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
            ->with(['staff.user', 'staff.department', 'staff.employmentStatusOption'])
            ->findOrFail($id);
    }
}
