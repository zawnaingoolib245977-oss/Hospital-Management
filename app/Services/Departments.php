<?php

namespace App\Services;

use App\Contracts\DepartmentInterface;
use App\Models\MasterDataCategory;
use Illuminate\Support\Facades\Request;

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
}
