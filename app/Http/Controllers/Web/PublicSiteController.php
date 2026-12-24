<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Services\Appointment\AppointmentAvailabilityService;
use Carbon\CarbonImmutable;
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

    public function showDoctor(DoctorProfile $doctor): View
    {
        $doctor = $this->activeDoctors()
            ->with(['staff.user.media', 'staff.department', 'staff.employmentStatusOption'])
            ->whereKey($doctor->getKey())
            ->firstOrFail();

        return view('public.doctors.show', compact('doctor'));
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

        $doctorAvailability = $this->landingDoctorAvailability($landingDoctors);

        return [
            'landingDepartments' => $landingDepartments,
            'landingDoctors' => $landingDoctors,
            'doctorAvailability' => $doctorAvailability,
            'doctorDepartmentFilters' => $doctorDepartmentFilters,
            'departmentTotal' => (clone $departmentQuery)->count(),
            'doctorTotal' => (clone $doctorQuery)->count(),
        ];
    }

    /** @return array<int, array{status: string, next_date: ?string, next_start_time: ?string}> */
    private function landingDoctorAvailability($doctors): array
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');
        $timezone = is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $availability = app(AppointmentAvailabilityService::class);
        $result = [];

        foreach ($doctors as $doctor) {
            $todaySlots = $availability->availableSlots($doctor, $today, null, null, true);
            $todayAvailableSlot = collect($todaySlots)->first(fn (array $slot): bool => ($slot['status'] ?? null) === 'available');
            $allTodaySlotsBooked = $todaySlots !== []
                && collect($todaySlots)->every(fn (array $slot): bool => ($slot['status'] ?? null) === 'booked');

            $nextSlot = $todayAvailableSlot;
            $nextDate = $todayAvailableSlot === null ? null : $today->toDateString();

            if ($nextSlot === null) {
                for ($dayOffset = 1; $dayOffset <= 30; $dayOffset++) {
                    $date = $today->addDays($dayOffset);
                    $slots = $availability->availableSlots($doctor, $date);
                    if ($slots !== []) {
                        $nextSlot = $slots[0];
                        $nextDate = $date->toDateString();
                        break;
                    }
                }
            }

            $result[(int) $doctor->getKey()] = [
                'status' => $todayAvailableSlot !== null
                    ? 'available_today'
                    : ($allTodaySlotsBooked ? 'fully_booked_today' : ($nextSlot !== null ? 'next_available' : 'unavailable_today')),
                'next_date' => $nextDate,
                'next_start_time' => $nextSlot['start_time'] ?? null,
            ];
        }

        return $result;
    }

    private function activeDoctors(): Builder
    {
        return DoctorProfile::query()
            ->whereHas('staff.employmentStatusOption', fn (Builder $query) => $query->where('key', 'active'));
    }
}
