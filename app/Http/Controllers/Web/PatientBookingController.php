<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PatientBookingRequest;
use App\Services\Appointment\PatientAccountService;
use App\Services\Appointment\PatientBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientBookingController extends Controller
{
    public function __construct(
        private PatientBookingService $patientBookings,
        private PatientAccountService $patientAccounts,
    ) {
        parent::__construct();
    }

    public function create(Request $request, string $roleSlug): View
    {
        $resolution = $this->patientAccounts->resolveForBooking($request->user());

        abort_unless(
            $resolution->resolved && $resolution->patient !== null,
            403,
            $resolution->message,
        );

        return view('appointments.patient-create', $this->patientBookings->bookingPageData(
            $resolution->patient,
            $request->query(),
        ));
    }

    public function storeBooking(PatientBookingRequest $request, string $roleSlug): RedirectResponse
    {
        $appointment = $this->patientBookings->book($request->user(), $request->validated());

        return redirect()
            ->route('role.patient-bookings.create', ['roleSlug' => $roleSlug])
            ->with('success', "Your appointment {$appointment->appointment_code} has been booked successfully.");
    }
}
