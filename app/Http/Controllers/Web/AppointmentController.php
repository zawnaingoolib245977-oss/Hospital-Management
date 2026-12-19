<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppointmentListRequest;
use App\Http\Requests\AppointmentStatusRequest;
use App\Models\Appointment;
use App\Services\Appointment\AppointmentStatusService;
use App\Services\Appointments;
use App\Services\PatientVisit\PatientVisitCheckInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(
        Appointments $appointments,
        private AppointmentStatusService $appointmentStatusService,
        private PatientVisitCheckInService $patientVisitCheckInService,
    ) {
        parent::__construct($appointments);
    }

    public function confirm(AppointmentStatusRequest $request, string $roleSlug, Appointment $appointment): RedirectResponse
    {
        $this->authorize('update', $appointment);

        return $this->transitionStatus($request, $appointment, 'confirmed');
    }

    public function cancel(AppointmentStatusRequest $request, string $roleSlug, Appointment $appointment): RedirectResponse
    {
        $this->authorize('cancel', $appointment);

        return $this->transitionStatus(
            $request,
            $appointment,
            'cancelled',
            (string) $request->validated()['cancellation_reason'],
        );
    }

    public function reject(AppointmentStatusRequest $request, string $roleSlug, Appointment $appointment): RedirectResponse
    {
        $this->authorize('update', $appointment);

        return $this->transitionStatus(
            $request,
            $appointment,
            'rejected',
            (string) $request->validated()['rejection_reason'],
        );
    }

    public function complete(AppointmentStatusRequest $request, string $roleSlug, Appointment $appointment): RedirectResponse
    {
        $this->authorize('update', $appointment);

        return $this->transitionStatus($request, $appointment, 'completed');
    }

    public function noShow(AppointmentStatusRequest $request, string $roleSlug, Appointment $appointment): RedirectResponse
    {
        $this->authorize('update', $appointment);

        return $this->transitionStatus($request, $appointment, 'no_show');
    }

    public function checkIn(string $roleSlug, Appointment $appointment): RedirectResponse
    {
        $this->authorize('checkIn', $appointment);

        $result = $this->patientVisitCheckInService->checkIn(
            (int) $appointment->getKey(),
            request()->user(),
        );

        if (! $result->checkedIn) {
            return back()->with('error', $result->message ?? 'The appointment could not be checked in.');
        }

        return redirect()
            ->route('role.patient-visits.index', [
                'roleSlug' => $roleSlug,
                'visit_date' => $result->visit?->visit_date?->toDateString(),
                'doctor_profile_id' => $result->visit?->doctor_profile_id,
                'status' => 'waiting',
            ])
            ->with('success', 'Patient checked in successfully and added to the waiting queue.');
    }

    public function show($id): View
    {
        $appointment = $this->service->getAppointmentDetails((int) request()->route('id'));

        abort_if($appointment === null, 404);
        $this->authorize('view', $appointment);

        return view('appointments.show', [
            'appointment' => $appointment,
        ]);
    }

    public function index(?AppointmentListRequest $request = null)
    {
        if ($this->service->isDoctorScopedRequest()) {
            $modelClass = $this->service->getModelInstance()::class;
            $this->authorize('viewAny', $modelClass);

            $appointments = $this->service->allByRole(current_role() ?? 'guest');
            $extraData = $this->service->getIndexData();
            $viewData = array_merge([
                strtolower(class_basename($this->service)) => $this->formatModelData($appointments),
            ], $extraData);

            return $this->isApiRequest()
                ? $this->apiResponse($viewData)
                : view($this->getBladePath(), $viewData);
        }

        return parent::index();
    }

    private function transitionStatus(
        AppointmentStatusRequest $request,
        Appointment $appointment,
        string $targetStatus,
        ?string $reason = null,
    ): RedirectResponse {
        $result = $this->appointmentStatusService->transition(
            (int) $appointment->getKey(),
            $targetStatus,
            $request->user(),
            $reason,
        );

        if (! $result->transitioned) {
            return back()->with('error', $result->message ?? 'The appointment status could not be changed.');
        }

        return redirect()
            ->route('role.appointments.index', ['roleSlug' => $request->route('roleSlug')])
            ->with('success', 'Appointment status updated successfully.');
    }
}
