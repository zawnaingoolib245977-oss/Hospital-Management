<?php

namespace App\Services;

use App\Contracts\StaffInterface;
use App\Models\Department;
use App\Models\Role;
use App\Models\Staff;
use App\Models\MasterDataItem;
use Illuminate\Support\Facades\DB;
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
            ->with(['user.roles', 'role', 'doctorProfile', 'department', 'employmentStatusOption']);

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
        $staffRoleNames = request()->routeIs('role.staff.edit')
            ? ['Doctor', 'Nurse', 'Receptionist', 'Accountant', 'Pharmacist']
            : ['Nurse', 'Receptionist', 'Accountant', 'Pharmacist'];

        return [
            'departments' => Department::query()->active()->orderBy('name')->get(['id', 'name']),
            'staffRoles' => Role::query()
                ->where('guard_name', 'web')
                ->whereIn('name', $staffRoleNames)
                ->orderBy('name')
                ->get(['id', 'name']),
            'employmentStatuses' => MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'status'))
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'key', 'value', 'label', 'is_active']),
            'genders' => MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'gender'))
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'key', 'value', 'label', 'is_active']),
            'totalStaff' => (clone $staff)->count(),
            'activeStaff' => (clone $staff)->whereHas('employmentStatusOption', fn ($q) => $q->where('key', 'active'))->count(),
            'inactiveStaff' => (clone $staff)->whereHas('employmentStatusOption', fn ($q) => $q->where('key', 'inactive'))->count(),
            'departmentCount' => Department::query()->count(),
        ];
    }

    public function findById(int $id)
    {
        return $this->staff->query()
            ->with(['user.roles', 'role', 'doctorProfile', 'department', 'employmentStatusOption', 'genderOption'])
            ->findOrFail($id);
    }

    public function create(array $data): \Illuminate\Database\Eloquent\Model
    {
        return DB::transaction(function () use ($data): Staff {
            unset($data['user_id']);

            $role = Role::query()
                ->whereKey($data['role_id'] ?? null)
                ->where('guard_name', 'web')
                ->whereIn('name', ['Nurse', 'Receptionist', 'Accountant', 'Pharmacist'])
                ->firstOrFail();

            $data['user_id'] = null;
            $data['role_id'] = $role->getKey();

            return $this->staff->create($data)->load(['role', 'department', 'employmentStatusOption', 'genderOption']);
        });
    }

    public function update(int $id, array $data): \Illuminate\Database\Eloquent\Model
    {
        return DB::transaction(function () use ($id, $data): Staff {
            unset($data['user_id']);

            $staff = Staff::query()->with('user')->findOrFail($id);

            $role = Role::query()
                ->whereKey($data['role_id'] ?? null)
                ->where('guard_name', 'web')
                ->whereIn('name', ['Doctor', 'Nurse', 'Receptionist', 'Accountant', 'Pharmacist'])
                ->firstOrFail();

            $data['role_id'] = $role->getKey();
            $staff->update($data);

            if ($staff->user !== null) {
                $staff->user->syncRoles([$role->getKey()]);
            }

            return $staff->refresh()->load(['user.roles', 'role', 'department', 'employmentStatusOption', 'genderOption']);
        });
    }

    public function deactivate(int $id): Staff
    {
        return $this->setEmploymentStatus($id, 'inactive');
    }

    public function reactivate(int $id): Staff
    {
        return $this->setEmploymentStatus($id, 'active');
    }

    private function setEmploymentStatus(int $id, string $statusKey): Staff
    {
        return DB::transaction(function () use ($id, $statusKey): Staff {
            $staff = Staff::query()->findOrFail($id);

            $status = MasterDataItem::query()
                ->where('key', $statusKey)
                ->whereHas('category', fn ($query) => $query->where('key', 'status')->where('is_active', true))
                ->where('is_active', true)
                ->firstOrFail();

            $staff->update([
                'employment_status_option_id' => $status->id,
            ]);

            return $staff->refresh()->load([
                'user.roles',
                'role',
                'department',
                'employmentStatusOption',
                'genderOption',
            ]);
        });
    }
}
