<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestAppointmentOtpActionRequest;
use App\Http\Requests\GuestAppointmentOtpRequest;
use App\Http\Requests\GuestAppointmentPendingBookingRequest;
use App\Services\Appointment\GuestAppointmentOtpService;
use App\Services\Appointment\GuestBookingService;
use App\Services\Appointment\GuestBookingResult;
use App\Services\Appointment\PatientIdentityMatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GuestAppointmentController extends Controller
{
    public function __construct(
        private GuestAppointmentOtpService $otpService,
        private GuestBookingService $guestBookings,
        private PatientIdentityMatchingService $identityMatching,
    ) {
        parent::__construct();
    }

    public function storePending(GuestAppointmentPendingBookingRequest $request): JsonResponse
    {
        $sessionHash = $this->guestSessionBindingHash($request);
        $data = $request->validated();
        $data['ip_address'] = $request->ip();

        $result = $this->otpService->createPending($data, $sessionHash);

        if (! $result->success) {
            return response()->json(['message' => $result->message, 'reason_code' => $result->reasonCode], 422);
        }

        $request->session()->put('guest_pending_booking_id', $result->pending->getKey());
        $request->session()->put('guest_pending_public_token', $result->publicToken);

        $delivery = $this->otpService->issueOtp(
            $result->pending->getKey(),
            $result->publicToken,
            $sessionHash
        );

        if (! $delivery->success) {
            return response()->json([
                'message' => $delivery->message,
                'reason_code' => $delivery->reasonCode,
                'pending_booking_id' => $result->pending->getKey(),
            ], 422);
        }

        return response()->json([
            'message' => 'Pending booking created. A verification code was sent.',
            'pending_booking_id' => $result->pending->getKey(),
            'public_token' => $result->publicToken,
        ], 201);
    }

    public function resend(GuestAppointmentOtpActionRequest $request): JsonResponse
    {
        $sessionHash = $this->guestSessionBindingHash($request);
        $result = $this->otpService->resendOtp(
            (int) $request->validated('pending_booking_id'),
            (string) $request->validated('public_token'),
            $sessionHash
        );

        return $this->otpResponse($result);
    }

    public function verify(GuestAppointmentOtpRequest $request): JsonResponse
    {
        $sessionHash = $this->guestSessionBindingHash($request);
        $result = $this->otpService->verifyOtp(
            (int) $request->validated('pending_booking_id'),
            (string) $request->validated('public_token'),
            $sessionHash,
            (string) $request->validated('otp')
        );

        return $this->otpResponse($result);
    }

    public function invalidate(GuestAppointmentOtpActionRequest $request): JsonResponse
    {
        $sessionHash = $this->guestSessionBindingHash($request);
        $result = $this->otpService->invalidateOtp(
            (int) $request->validated('pending_booking_id'),
            (string) $request->validated('public_token'),
            $sessionHash
        );

        $request->session()->forget(['guest_pending_booking_id', 'guest_pending_public_token']);

        return $this->otpResponse($result);
    }

    public function send(GuestAppointmentOtpActionRequest $request): JsonResponse
    {
        $sessionHash = $this->guestSessionBindingHash($request);
        $result = $this->otpService->issueOtp(
            (int) $request->validated('pending_booking_id'),
            (string) $request->validated('public_token'),
            $sessionHash
        );

        return $this->otpResponse($result);
    }

    public function create(Request $request): View
    {
        return view('appointments.guest-create', $this->guestBookings->pageData($request->query()));
    }

    public function options(Request $request): JsonResponse
    {
        $data = $this->guestBookings->pageData($request->query());

        return response()->json([
            'departments' => $data['departments']->map(fn ($department) => [
                'id' => (int) $department->getKey(),
                'name' => (string) $department->name,
            ])->values(),
            'doctors' => $data['doctors']->map(fn ($doctor) => [
                'id' => (int) $doctor->getKey(),
                'name' => (string) ($doctor->staff?->name ?: ($doctor->staff?->full_name ?: 'Doctor #'.$doctor->getKey())),
            ])->values(),
            'dates' => $data['availableDates']->values(),
            'slots' => $data['availableSlots']->map(fn (array $slot) => [
                'start' => (string) $slot['start_time'],
                'end' => (string) $slot['end_time'],
            ])->values(),
        ]);
    }

    public function complete(GuestAppointmentOtpRequest $request): JsonResponse
    {
        $sessionHash = $this->guestSessionBindingHash($request);
        $result = $this->guestBookings->complete(
            (int) $request->validated('pending_booking_id'),
            (string) $request->validated('public_token'),
            $sessionHash,
            (string) $request->validated('otp'),
        );

        if (! $result->success) {
            $status = in_array($result->reasonCode, ['resend_cooldown', 'maximum_attempts'], true) ? 429 : 422;

            return response()->json([
                'message' => $result->message,
                'reason_code' => $result->reasonCode,
                'match_status' => $result->matchStatus,
            ], $status);
        }

        $loginUrl = null;

        if ($result->reasonCode === 'patient_login_required' && $result->matchedPatientId !== null) {
            $nonce = Str::random(64);
            $expiresAt = now()->addMinutes(15);

            $request->session()->put(GuestBookingService::LOGIN_INVITATION_SESSION_KEY, [
                'pending_id' => (int) $result->pendingId,
                'matched_patient_id' => (int) $result->matchedPatientId,
                'nonce' => $nonce,
                'nonce_hash' => hash('sha256', $nonce),
                'expires_at' => $expiresAt->timestamp,
            ]);

            $loginUrl = URL::signedRoute('guest.appointments.login.resume', [
                'pendingId' => (int) $result->pendingId,
                'nonce' => $nonce,
            ], $expiresAt);
        }

        return response()->json([
            'message' => $result->message,
            'reason_code' => $result->reasonCode,
            'match_status' => $result->matchStatus,
            'appointment_code' => $result->appointment?->appointment_code,
            'login_url' => $loginUrl,
        ]);
    }

    public function evaluateIdentity(GuestAppointmentOtpActionRequest $request): JsonResponse
    {
        $result = $this->identityMatching->evaluatePending(
            (int) $request->validated('pending_booking_id')
        );

        return response()->json([
            'reason_code' => $result->reasonCode,
            'match_status' => $result->status,
            'manual_verification_required' => $result->manualVerificationRequired,
        ], $result->success ? 200 : 422);
    }

    public function verifyIdentity(GuestAppointmentOtpActionRequest $request): JsonResponse
    {
        $sessionHash = $this->guestSessionBindingHash($request);
        $result = $this->identityMatching->verifyIdentity(
            (int) $request->validated('pending_booking_id'),
            (string) $request->validated('public_token'),
            $sessionHash,
            $request->validated('selected_patient_id') !== null
                ? (int) $request->validated('selected_patient_id')
                : null,
        );

        if (! $result->success) {
            return response()->json([
                'reason_code' => $result->reasonCode,
                'match_status' => $result->status,
                'manual_verification_required' => $result->manualVerificationRequired,
            ], 422);
        }

        return response()->json([
            'reason_code' => $result->reasonCode,
            'match_status' => $result->status,
            'manual_verification_required' => false,
        ]);
    }

    public function submit(GuestAppointmentPendingBookingRequest $request): JsonResponse
    {
        $sessionHash = $this->guestSessionBindingHash($request);
        $data = $request->validated();
        $data['ip_address'] = $request->ip();

        $result = $this->guestBookings->submit($data, $sessionHash);

        if (! $result->success) {
            $status = in_array($result->reasonCode, ['resend_cooldown', 'maximum_attempts'], true)
                ? 429
                : 422;

            return response()->json([
                'message' => $result->message,
                'reason_code' => $result->reasonCode,
            ], $status);
        }

        $request->session()->put('guest_pending_booking_id', $result->pendingId);
        $request->session()->put('guest_pending_public_token', $result->publicToken);

        return response()->json([
            'message' => $result->message,
            'reason_code' => $result->reasonCode,
            'pending_booking_id' => $result->pendingId,
            'public_token' => $result->publicToken,
        ], 201);
    }

    public function resumeLogin(Request $request, int $pendingId, string $nonce): RedirectResponse
    {
        $invitation = $request->session()->get(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);

        if (! is_array($invitation)) {
            return redirect()->route('guest.appointments.create')
                ->with('error', 'The login invitation is invalid or has already been used.');
        }

        $result = $this->guestBookings->resumeLogin(
            $pendingId,
            $nonce,
            $invitation,
            $request->user(),
        );

        if ($result->invitationOutcome === GuestBookingResult::INVITATION_CONSUME
            || $result->invitationOutcome === null
        ) {
            $request->session()->forget(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);
        }

        if (! $result->success) {
            Log::warning('Guest appointment login resume failed', [
                'pending_id' => $pendingId,
                'reason_code' => $result->reasonCode,
                'user_id' => $request->user()?->getKey(),
            ]);

            return redirect()->route('guest.appointments.create')
                ->with('error', 'The guest appointment could not be resumed.');
        }

        return redirect()
            ->route('profile.edit', ['tab' => 'booking'])
            ->with('success', $result->message);
    }

    private function otpResponse($result): JsonResponse
    {
        if (! $result->success) {
            $status = in_array($result->reasonCode, ['resend_cooldown', 'maximum_attempts'], true) ? 429 : 422;

            return response()->json([
                'message' => $result->message,
                'reason_code' => $result->reasonCode,
            ], $status);
        }

        return response()->json([
            'message' => $result->message ?? 'OTP operation completed successfully.',
            'reason_code' => $result->reasonCode,
        ]);
    }

    private function guestSessionBindingHash(Request $request): string
    {
        $secret = $request->session()->get('guest_otp_session_binding_secret');

        if (! is_string($secret) || strlen($secret) !== 64) {
            $secret = Str::random(64);
            $request->session()->put('guest_otp_session_binding_secret', $secret);
        }

        return $this->otpService->sessionBindingHash($secret);
    }
}
