<?php

namespace App\Services;

use App\Contracts\DepartmentInterface;
use App\Models\Department;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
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

    public function allByRole(?string $role = null)
    {
        $query = $this->department->query()
            ->with('statusOption')
            ->withCount('staff');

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
            $query->where('status_option_id', Request::input('status'));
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
            ? $statusCategory->items()->where('is_active', true)->orderBy('sort_order')->get()
            : collect();

        return [
            'statusOptions' => $statusOptions,
            'totalDepartments' => $department->newQuery()->count(),
            'activeDepartments' => $department->newQuery()->whereHas('statusOption', fn ($q) => $q->where('key', 'active'))->count(),
            'inactiveDepartments' => $department->newQuery()->whereHas('statusOption', fn ($q) => $q->where('key', 'inactive'))->count(),
            'pendingDepartments' => $department->newQuery()->whereHas('statusOption', fn ($q) => $q->where('key', 'pending'))->count(),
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
