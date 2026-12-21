<?php

namespace App\Services;

use App\Contracts\DepartmentInterface;
use App\Models\Department;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\ValidationException;

class Departments extends Common
{
    protected DepartmentInterface $department;

    public function __construct(DepartmentInterface $department)
    {
        parent::__construct($department);

        $this->department = $department;
    }

    public function create(array $data): Model
    {
        unset($data['department_code']);

        if (empty($data['status_option_id'])) {
            $activeStatus = $this->statusOptionByKey('active');

            if (! $activeStatus) {
                throw ValidationException::withMessages([
                    'status_option_id' => 'The Active status is not configured in Master Data.',
                ]);
            }

            $data['status_option_id'] = $activeStatus->getKey();
        }

        return app(DepartmentCodeGenerator::class)->withNextCode(function (string $code) use ($data): Model {
            $data['department_code'] = $code;

            return parent::create($data);
        });
    }

    public function update(int $id, array $data): Model
    {
        unset($data['department_code']);

        return parent::update($id, $data);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->department->query()
            ->with([
                'statusOption',
                'doctors.staff.user',
                'doctors.staff.employmentStatusOption',
            ])
            ->withCount('doctors');

        if (Request::filled('search')) {
            $search = trim((string) Request::input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('department_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if (Request::filled('status')) {
            $statusCategory = MasterDataCategory::query()
                ->where('key', 'status')
                ->where('is_active', true)
                ->first();

            $statusOption = $statusCategory
                ? $statusCategory->items()
                    ->where('is_active', true)
                    ->whereIn('key', ['active', 'inactive'])
                    ->whereKey(Request::input('status'))
                    ->first()
                : null;

            if (! $statusOption) {
                throw ValidationException::withMessages([
                    'status' => 'Please select Active or Inactive.',
                ]);
            }

            $query->where('status_option_id', $statusOption->getKey());
        }

        return $query
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();
    }

    public function getIndexData(): array
    {
        $department = $this->department->getModelInstance();

        $statusCategory = MasterDataCategory::query()
            ->where('key', 'status')
            ->where('is_active', true)
            ->first();

        $statusOptions = $statusCategory
            ? $statusCategory->items()
                ->where('is_active', true)
                ->whereIn('key', ['active', 'inactive'])
                ->orderBy('sort_order')
                ->get()
            : collect();

        return [
            'statusOptions' => $statusOptions,
            'totalDepartments' => $department->newQuery()->count(),
            'activeDepartments' => $department->newQuery()->whereHas('statusOption', fn ($q) => $q->where('key', 'active'))->count(),
            'inactiveDepartments' => $department->newQuery()->whereHas('statusOption', fn ($q) => $q->where('key', 'inactive'))->count(),
            'totalDoctors' => $this->department->totalDoctors(),
        ];
    }

    public function findById(int $id)
    {
        return $this->department->query()
            ->with('statusOption')
            ->withCount('staff')
            ->findOrFail($id);
    }

    public function setStatus(Department $department, string $statusKey): Department
    {
        $statusOption = $this->statusOptionByKey($statusKey);

        if (! $statusOption) {
            throw ValidationException::withMessages([
                'status' => "The '{$statusKey}' status is not configured in Master Data.",
            ]);
        }

        $department->update([
            'status_option_id' => $statusOption->id,
        ]);

        return $department->refresh()->load('statusOption');
    }

    public function statusOptionByKey(string $key): ?MasterDataItem
    {
        $statusCategory = MasterDataCategory::query()
            ->where('key', 'status')
            ->where('is_active', true)
            ->first();

        if (! $statusCategory) {
            return null;
        }

        return $statusCategory->items()
            ->where('key', $key)
            ->where('is_active', true)
            ->first();
    }
}
