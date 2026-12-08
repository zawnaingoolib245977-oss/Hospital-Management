<?php

namespace App\Services;

use App\Contracts\StaffInterface;
use App\Models\Department;
use Illuminate\Support\Facades\Request;

class Staffs extends Common
{
    public function __construct(protected StaffInterface $staff)
    {
        parent::__construct($staff);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->staff->query()
            ->with(['user.roles', 'department', 'employmentStatusOption']);

        if (Request::filled('search')) {
            $search = trim((string) Request::input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhereRaw("TRIM(CONCAT_WS(' ', first_name, middle_name, last_name)) like ?", ["%{$search}%"]);
                    });
            });
        }

        if (Request::filled('department')) {
            $query->where('department_id', Request::integer('department'));
        }

        if (Request::filled('status')) {
            $status = Request::input('status');
            $query->whereHas('employmentStatusOption', fn ($q) => $q->where('key', $status));
        }

        return $query->latest('id')->paginate(10)->withQueryString();
    }

    public function getIndexData(): array
    {
        $staff = $this->staff->getModelInstance()->newQuery();

        return [
            'departments' => Department::query()->active()->orderBy('name')->get(['id', 'name']),
            'totalStaff' => (clone $staff)->count(),
            'activeStaff' => (clone $staff)->whereHas('employmentStatusOption', fn ($q) => $q->where('key', 'active'))->count(),
            'inactiveStaff' => (clone $staff)->whereHas('employmentStatusOption', fn ($q) => $q->where('key', 'inactive'))->count(),
            'departmentCount' => Department::query()->count(),
        ];
    }

    public function findById(int $id)
    {
        return $this->staff->query()
            ->with(['user.roles', 'department', 'employmentStatusOption', 'genderOption'])
            ->findOrFail($id);
    }
}
