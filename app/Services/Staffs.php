<?php

namespace App\Services;

use App\Contracts\StaffInterface;
use App\Models\Department;
use App\Models\Address;
use App\Models\Role;
use App\Models\Staff;
use App\Models\MasterDataItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

class Staffs extends Common
{
    public function __construct(protected StaffInterface $staff, protected StaffEmployeeCodeGenerator $employeeCodes)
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
            ? ['Doctor', 'Receptionist', 'Accountant', 'Pharmacist']
            : ['Receptionist', 'Accountant', 'Pharmacist'];

        return [
            'departments' => Department::query()->active()->orderBy('name')->get(['id', 'name']),
            'staffRoles' => Role::query()
                ->where('guard_name', 'web')
                ->whereIn('name', $staffRoleNames)
                ->orderBy('name')
                ->get(['id', 'name']),
            'employmentStatuses' => MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'status'))
                ->whereIn('key', ['active', 'inactive'])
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
            ->with([
                'user.roles',
                'role',
                'doctorProfile',
                'department',
                'employmentStatusOption',
                'genderOption',
                'residentialAddress.country',
                'residentialAddress.state',
                'residentialAddress.district',
                'residentialAddress.township',
                'residentialAddress.ward',
            ])
            ->findOrFail($id);
    }

    public function create(array $data): \Illuminate\Database\Eloquent\Model
    {
        return DB::transaction(function () use ($data): Staff {
            $addressData = array_intersect_key($data, array_flip(['address_line_1', 'address_line_2', 'country_id']));
            unset($data['address_line_1'], $data['address_line_2'], $data['country_id'], $data['residential_address_id'], $data['employee_code']);
            unset($data['user_id']);

            $role = Role::query()
                ->whereKey($data['role_id'] ?? null)
                ->where('guard_name', 'web')
                ->whereIn('name', ['Receptionist', 'Accountant', 'Pharmacist'])
                ->firstOrFail();

            $data['user_id'] = null;
            $data['role_id'] = $role->getKey();
            $data['employee_code'] = $this->nextEmployeeCode();

            $staff = $this->staff->create($data);
            $this->createResidentialAddress($staff, $addressData);

            return $staff->load(['role', 'department', 'employmentStatusOption', 'genderOption', 'residentialAddress.country']);
        });
    }

    public function nextEmployeeCode(): string
    {
        return $this->employeeCodes->next();
    }

    public function createResidentialAddress(Staff $staff, array $data): ?Address
    {
        if (! filled($data['address_line_1'] ?? null)) {
            return null;
        }

        $address = new Address();
        $address->addressable()->associate($staff);
        $address->fill(array_intersect_key($data, array_flip(['address_line_1', 'address_line_2', 'country_id'])));
        $address->save();
        $staff->forceFill(['residential_address_id' => $address->getKey()])->save();

        return $address;
    }

    public function update(int $id, array $data): \Illuminate\Database\Eloquent\Model
    {
        return DB::transaction(function () use ($id, $data): Staff {
            $staff = Staff::query()->with(['user', 'residentialAddress'])->findOrFail($id);
            $editable = array_intersect_key($data, array_flip([
                'full_name',
                'department_id',
                'phone',
                'employment_status_option_id',
            ]));

            $status = MasterDataItem::query()
                ->whereKey($editable['employment_status_option_id'] ?? null)
                ->whereIn('key', ['active', 'inactive'])
                ->where('is_active', true)
                ->whereHas('category', fn ($query) => $query->where('key', 'status')->where('is_active', true))
                ->firstOrFail();
            unset($editable['employment_status_option_id']);

            if (filled($data['address_line_1'] ?? null)) {
                $address = $this->updateResidentialAddress($staff, $data);
                $editable['residential_address_id'] = $address->getKey();
            }

            $staff->update($editable);
            $staff = $this->setEmploymentStatus($id, $status->key);

            if ($staff->user !== null) {
                $staff->user->forceFill(['name' => $editable['full_name']])->save();
            }

            return $staff->refresh()->load(['user.roles', 'role', 'department', 'employmentStatusOption', 'genderOption', 'residentialAddress.country']);
        });
    }

    public function updateResidentialAddress(Staff $staff, array $data): ?Address
    {
        if (! filled($data['address_line_1'] ?? null)) {
            return $staff->residentialAddress;
        }

        $staff->loadMissing('residentialAddress');
        $addressData = array_intersect_key($data, array_flip(['address_line_1', 'address_line_2', 'country_id']));
        $currentAddress = $staff->residentialAddress;
        $ownedByStaff = $currentAddress
            && $currentAddress->addressable_type === $staff->getMorphClass()
            && (int) $currentAddress->addressable_id === (int) $staff->getKey();
        $addressUnchanged = $ownedByStaff
            && $currentAddress->address_line_1 === $addressData['address_line_1']
            && ($addressData['address_line_2'] ?? null) === $currentAddress->address_line_2
            && (! isset($addressData['country_id']) || (int) $addressData['country_id'] === (int) $currentAddress->country_id);

        if ($addressUnchanged) {
            return $currentAddress;
        }

        if (! isset($addressData['country_id']) && $currentAddress) {
            $addressData['country_id'] = $currentAddress->country_id;
        }

        $address = new Address();
        $address->addressable()->associate($staff);
        $address->fill($addressData);
        $address->save();
        $staff->forceFill(['residential_address_id' => $address->getKey()])->save();

        return $address;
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
