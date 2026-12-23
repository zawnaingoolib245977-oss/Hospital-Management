<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DoctorProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    private const LANDING_LIMIT = 12;
    private const PAGE_SIZE = 12;

    public function home(): View
    {
        return view('home', $this->homeData());
    }

    public function departments(): View
    {
        $departments = Department::query()
            ->active()
            ->latest('id')
            ->paginate(self::PAGE_SIZE)
            ->withQueryString();

        return view('public.departments.index', compact('departments'));
    }

    public function doctors(): View
    {
        $doctors = $this->activeDoctors()
            ->with(['staff.user.media', 'staff.department', 'staff.employmentStatusOption'])
            ->latest('id')
            ->paginate(self::PAGE_SIZE)
            ->withQueryString();

        return view('public.doctors.index', compact('doctors'));
    }

    /** @return array<string, mixed> */
    public function homeData(): array
    {
        $departmentQuery = Department::query()->active();
        $doctorQuery = $this->activeDoctors();

        $landingDepartments = (clone $departmentQuery)
            ->latest('id')
            ->limit(self::LANDING_LIMIT)
            ->get(['id', 'name', 'description']);

        $landingDoctors = (clone $doctorQuery)
            ->with(['staff.user.media', 'staff.department', 'staff.employmentStatusOption'])
            ->latest('id')
            ->limit(self::LANDING_LIMIT)
            ->get();

        $doctorDepartmentFilters = (clone $doctorQuery)
            ->whereHas('staff.department')
            ->with('staff.department:id,name')
            ->get(['id', 'staff_id'])
            ->pluck('staff.department.name')
            ->filter()
            ->unique()
            ->values();

        return [
            'landingDepartments' => $landingDepartments,
            'landingDoctors' => $landingDoctors,
            'doctorDepartmentFilters' => $doctorDepartmentFilters,
            'departmentTotal' => (clone $departmentQuery)->count(),
            'doctorTotal' => (clone $doctorQuery)->count(),
        ];
    }

    private function activeDoctors(): Builder
    {
        return DoctorProfile::query()
            ->whereHas('staff.employmentStatusOption', fn (Builder $query) => $query->where('key', 'active'));
    }
}
