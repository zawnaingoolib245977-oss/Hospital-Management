<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\DoctorSchedulesRequest;
use App\Http\Requests\DoctorScheduleOverrideRequest;
use App\Http\Requests\DoctorScheduleBreakRequest;
use App\Http\Requests\DoctorUnavailabilityRequest;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\DoctorScheduleBreak;
use App\Models\DoctorUnavailability;
use App\Models\DoctorScheduleRequest;
use App\Services\DoctorScheduleApproval;
use App\Services\DoctorSchedules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class DoctorScheduleController extends Controller
{
    public function __construct(private DoctorScheduleApproval $approval, private DoctorSchedules $schedules) {}

    public function requests(Request $request, string $roleSlug): View
    {
        abort_unless(request()->user()?->hasRole('Hospital Admin'), 403);
        $requests = DoctorScheduleRequest::query()->with(['doctorProfile.staff.user', 'reviewer'])->latest();
        if ($request->filled('request_id')) {
            $requests->whereKey($request->integer('request_id'));
        }

        return view('doctor-schedules.requests', ['requests' => $requests->paginate(25)]);
    }

    public function reviewRequest(Request $request, string $roleSlug, DoctorScheduleRequest $scheduleRequest): RedirectResponse
    {
        abort_unless(request()->user()?->hasRole('Hospital Admin'), 403);
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'rejection_reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:2000']]);
        $this->approval->review($scheduleRequest, (int) $request->user()->getKey(), $data['decision'] === 'approve', $data['rejection_reason'] ?? null);
        return back()->with('success', 'Schedule request reviewed.');
    }
    public function listSchedules(string $roleSlug, DoctorProfile $doctor): View
    {
        $this->authorizeScheduleAccess($doctor);

        return view('doctor-schedules.index', [
            'doctor' => $doctor->load(['staff.user', 'staff.department']),
            'schedules' => $this->schedules->forDoctor($doctor),
            'overrides' => $this->schedules->overridesForDoctor($doctor),
            'selfService' => false,
            'unavailabilities' => collect(),
        ]);
    }

    public function history(Request $request, string $roleSlug): View
    {
        $filters = $request->validate([
            'doctor_profile_id' => ['nullable', 'integer', 'exists:doctor_profiles,id'],
            'record_type' => ['nullable', 'in:schedule,break,unavailability,schedule_override'],
            'action' => ['nullable', 'in:created,updated,deleted'],
            'doctor' => ['nullable', 'integer', 'exists:doctor_profiles,id'],
        ]);

        return view('doctor-schedules.history', [
            'history' => $this->schedules->paginatedHistory($filters),
            'doctors' => $this->schedules->historyDoctorOptions(),
            'filters' => array_merge([
                'doctor_profile_id' => '',
                'record_type' => '',
                'action' => '',
                'doctor' => '',
            ], $filters),
        ]);
    }

    public function createSchedulePage(string $roleSlug, DoctorProfile $doctor): View
    {
        $this->authorizeScheduleAccess($doctor);

        return view('doctor-schedules.create', [
            'doctor' => $doctor->load(['staff.user', 'staff.department']),
        ]);
    }

    public function submit(DoctorSchedulesRequest $request, string $roleSlug, DoctorProfile $doctor): RedirectResponse
    {
        $this->authorizeScheduleAccess($doctor);

        $data = $request->validated();
        if (array_key_exists('schedules', $data)) {
            $this->schedules->createManyForDoctor((int) $doctor->getKey(), $data['schedules']);

            return redirect()
                ->route('role.doctors.schedules.index', ['roleSlug' => $roleSlug, 'doctor' => $doctor->getKey()])
                ->with('success', 'Weekly schedules created.');
        }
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
        $this->authorizeScheduleAccess($doctor);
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
        $this->authorizeScheduleAccess($doctor);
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
        $this->authorizeScheduleAccess($doctor);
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
        $this->authorizeScheduleAccess($doctor);
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);

        $this->schedules->setActive((int) $schedule->getKey(), true);

        return redirect()
            ->route('role.doctors.schedules.index', [
                'roleSlug' => $roleSlug,
                'doctor' => $doctor->getKey(),
            ])
            ->with('success', 'Doctor schedule reactivated.');
    }

    public function mySchedules(Request $request, string $roleSlug): View
    {
        $doctor = $this->currentDoctor();

        return view('doctor-schedules.index', [
            'doctor' => $doctor->load(['staff.user', 'staff.department']),
            'schedules' => $this->schedules->forDoctor($doctor),
            'overrides' => $this->schedules->overridesForDoctor($doctor),
            'selfService' => true,
            'unavailabilities' => $doctor->unavailabilities()->where('is_active', true)->orderBy('start_datetime')->get(),
            'requests' => DoctorScheduleRequest::query()->where('doctor_profile_id', $doctor->getKey())->when($request->filled('request_id'), fn ($query) => $query->whereKey($request->integer('request_id')))->latest()->get(),
        ]);
    }

    public function addMyOverrides(DoctorScheduleOverrideRequest $request, string $roleSlug): RedirectResponse
    {
        $data = $request->validated();
        try {
            DB::transaction(function () use ($data): void {
                $doctor = $this->currentDoctor();
                foreach ($data['dates'] as $date) {
                    $this->approval->submit($doctor, 'specific_schedule', 'create', null, [
                        'date' => $date,
                        'start_time' => $data['start_time'],
                        'end_time' => $data['end_time'],
                        'slot_duration_minutes' => $data['slot_duration_minutes'],
                    ]);
                }
            });
        } catch (ValidationException $exception) {
            $message = $exception->errors()['start_time'][0] ?? null;
            if (is_string($message) && str_starts_with($message, 'This override conflicts with confirmed appointments at ')) {
                return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])
                    ->with('message_box', $message);
            }

            throw $exception;
        }

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Date-specific schedule requests were submitted for review.');
    }

    public function updateMyOverride(Request $request, string $roleSlug, DoctorScheduleOverride $override): RedirectResponse
    {
        $doctor = $this->currentDoctor();
        abort_unless((int) $override->doctor_profile_id === (int) $doctor->getKey(), 404);
        $data = $request->validate([
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration_minutes' => ['required', 'integer', 'min:1'],
        ]);
        try {
            $this->approval->submit($doctor, 'specific_schedule', 'update', (int) $override->getKey(), $data);
        } catch (ValidationException $exception) {
            $message = $exception->errors()['start_time'][0] ?? null;
            if (is_string($message) && str_starts_with($message, 'This override conflicts with confirmed appointments at ')) {
                return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])
                    ->with('message_box', $message);
            }

            throw $exception;
        }

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Date-specific schedule change was submitted for review.');
    }

    public function deleteMyOverride(string $roleSlug, DoctorScheduleOverride $override): RedirectResponse
    {
        $doctor = $this->currentDoctor();
        abort_unless((int) $override->doctor_profile_id === (int) $doctor->getKey(), 404);
        $this->approval->submit($doctor, 'specific_schedule', 'delete', (int) $override->getKey(), []);

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Date-specific schedule removal was submitted for review.');
    }

    public function myCreateSchedulePage(string $roleSlug): View
    {
        return view('doctor-schedules.create', [
            'doctor' => $this->currentDoctor()->load(['staff.user', 'staff.department']),
            'selfService' => true,
        ]);
    }

    public function mySubmit(DoctorSchedulesRequest $request, string $roleSlug): RedirectResponse
    {
        $doctor = $this->currentDoctor();
        $data = $request->validated();
        if (array_key_exists('schedules', $data)) {
            $this->schedules->createManyForDoctor((int) $doctor->getKey(), $data['schedules']);

            return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Your weekly schedules were created.');
        }
        $data['doctor_profile_id'] = $doctor->getKey();
        $this->schedules->create($data);

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Your schedule was created.');
    }

    public function myEditSchedulePage(string $roleSlug, DoctorSchedule $schedule): View
    {
        $doctor = $this->currentDoctor();
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);

        return view('doctor-schedules.edit', [
            'doctor' => $doctor->load(['staff.user', 'staff.department']),
            'schedule' => $schedule,
            'selfService' => true,
        ]);
    }

    public function myUpdateSchedule(DoctorSchedulesRequest $request, string $roleSlug, DoctorSchedule $schedule): RedirectResponse
    {
        $doctor = $this->currentDoctor();
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);
        $data = $request->validated();
        $data['doctor_profile_id'] = $doctor->getKey();
        $this->schedules->update((int) $schedule->getKey(), $data);

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Your schedule was updated.');
    }

    public function myDeactivate(string $roleSlug, DoctorSchedule $schedule): RedirectResponse
    {
        $doctor = $this->currentDoctor();
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);
        $this->schedules->setActive((int) $schedule->getKey(), false);

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Your schedule was deactivated.');
    }

    public function myReactivate(string $roleSlug, DoctorSchedule $schedule): RedirectResponse
    {
        $doctor = $this->currentDoctor();
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);
        $this->schedules->setActive((int) $schedule->getKey(), true);

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Your schedule was reactivated.');
    }

    public function addMyUnavailability(DoctorUnavailabilityRequest $request, string $roleSlug): RedirectResponse
    {
        $this->approval->submit($this->currentDoctor(), 'leave', 'create', null, $request->validated());

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Leave request was submitted for review.');
    }

    public function deactivateMyUnavailability(string $roleSlug, DoctorUnavailability $unavailability): RedirectResponse
    {
        abort_unless((int) $unavailability->doctor_profile_id === (int) $this->currentDoctor()->getKey(), 404);
        $this->approval->submit($this->currentDoctor(), 'leave', 'deactivate', (int) $unavailability->getKey(), []);

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'Leave removal was submitted for review.');
    }

    public function addMyBreak(DoctorScheduleBreakRequest $request, string $roleSlug, DoctorSchedule $schedule): RedirectResponse
    {
        $doctor = $this->currentDoctor();
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);
        try {
            $this->schedules->createBreak($schedule, $request->validated());
        } catch (ValidationException $exception) {
            $message = $exception->errors()['break_start_time'][0] ?? null;
            if (is_string($message) && str_starts_with($message, 'This blocked time conflicts with a confirmed appointment on ')) {
                return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])
                    ->with('message_box', $message);
            }

            throw $exception;
        }

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'The recurring time slot was blocked.');
    }

    public function removeMyBreak(string $roleSlug, DoctorSchedule $schedule, DoctorScheduleBreak $breakRecord): RedirectResponse
    {
        $doctor = $this->currentDoctor();
        abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);
        $this->schedules->removeBreak($schedule, $breakRecord);

        return redirect()->route('role.doctor-schedules.index', ['roleSlug' => $roleSlug])->with('success', 'The blocked time slot was restored.');
    }

    private function currentDoctor(): DoctorProfile
    {
        $user = request()->user();
        $activeRole = request()->attributes->get('activeRole');
        abort_unless($user !== null && strtolower((string) $activeRole?->name) === 'doctor', 403);

        return DoctorProfile::query()
            ->whereHas('staff', fn ($query) => $query->where('user_id', $user->getKey()))
            ->firstOrFail()
            ->load(['staff.user', 'staff.department']);
    }

    private function authorizeScheduleAccess(DoctorProfile $doctor): void
    {
        $activeRole = request()->attributes->get('activeRole');

        if (strtolower((string) $activeRole?->name) === 'doctor') {
            abort_unless((int) $doctor->staff?->user_id === (int) request()->user()?->getKey(), 404);

            return;
        }

        $this->authorize('update', $doctor);
    }
}
