<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DoctorSchedulesRequest;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Services\DoctorSchedules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DoctorScheduleController extends Controller
{
    public function __construct(private DoctorSchedules $schedules)
    {
    }

    public function listSchedules(string $roleSlug, DoctorProfile $doctor): View
    {
        $this->authorize('update', $doctor);

        return view('doctor-schedules.index', [
            'doctor' => $doctor->load(['staff.user', 'staff.department']),
            'schedules' => $this->schedules->forDoctor($doctor),
        ]);
    }

    public function createSchedulePage(string $roleSlug, DoctorProfile $doctor): View
    {
        $this->authorize('update', $doctor);

        return view('doctor-schedules.create', [
            'doctor' => $doctor->load(['staff.user', 'staff.department']),
        ]);
    }

    public function submit(DoctorSchedulesRequest $request, string $roleSlug, DoctorProfile $doctor): RedirectResponse
    {
        $this->authorize('update', $doctor);

        $data = $request->validated();
        $data['doctor_profile_id'] = $doctor->getKey();

        $this->schedules->create($data);

        return redirect()
            ->route('role.doctors.schedules.index', [
                'roleSlug' => $roleSlug,
                'doctor' => $doctor->getKey(),
            ])
            ->with('success', 'Doctor schedule created.');
    }

    public function editSchedulePage(string $roleSlug, DoctorProfile $doctor, DoctorSchedule $schedule): View
    {
        $this->authorize('update', $doctor);
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);

        return view('doctor-schedules.edit', [
            'doctor' => $doctor->load(['staff.user', 'staff.department']),
            'schedule' => $schedule,
        ]);
    }

    public function updateSchedule(
        DoctorSchedulesRequest $request,
        string $roleSlug,
        DoctorProfile $doctor,
        DoctorSchedule $schedule,
    ): RedirectResponse {
        $this->authorize('update', $doctor);
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);

        $data = $request->validated();
        $data['doctor_profile_id'] = $doctor->getKey();

        $this->schedules->update((int) $schedule->getKey(), $data);

        return redirect()
            ->route('role.doctors.schedules.index', [
                'roleSlug' => $roleSlug,
                'doctor' => $doctor->getKey(),
            ])
            ->with('success', 'Doctor schedule updated.');
    }

    public function deactivate(string $roleSlug, DoctorProfile $doctor, DoctorSchedule $schedule): RedirectResponse
    {
        $this->authorize('update', $doctor);
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);

        $this->schedules->setActive((int) $schedule->getKey(), false);

        return redirect()
            ->route('role.doctors.schedules.index', [
                'roleSlug' => $roleSlug,
                'doctor' => $doctor->getKey(),
            ])
            ->with('success', 'Doctor schedule deactivated.');
    }

    public function reactivate(string $roleSlug, DoctorProfile $doctor, DoctorSchedule $schedule): RedirectResponse
    {
        $this->authorize('update', $doctor);
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);

        $this->schedules->setActive((int) $schedule->getKey(), true);

        return redirect()
            ->route('role.doctors.schedules.index', [
                'roleSlug' => $roleSlug,
                'doctor' => $doctor->getKey(),
            ])
            ->with('success', 'Doctor schedule reactivated.');
    }
}
