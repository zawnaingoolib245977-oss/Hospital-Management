<?php

namespace App\Repositories;

use App\Contracts\GuestAppointmentInterface;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentOtp;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuestAppointmentRepository extends BaseRepository implements GuestAppointmentInterface
{
    public function __construct()
    {
        parent::__construct('GuestAppointmentPendingBooking');
    }

    public function findDoctor(int $doctorId): ?DoctorProfile
    {
        return DoctorProfile::query()->whereKey($doctorId)->first();
    }

    public function findPendingById(int $id): ?GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::query()->whereKey($id)->first();
    }

    public function findPendingByPublicTokenHash(string $hash): ?GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::query()
            ->where('public_token_hash', $hash)
            ->first();
    }

    public function findOtpForPending(int $pendingId): ?GuestAppointmentOtp
    {
        return GuestAppointmentOtp::query()
            ->where('pending_booking_id', $pendingId)
            ->first();
    }

    public function createPending(array $attributes): GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::create($attributes);
    }

    public function lockPendingAndOtp(int $pendingId): array
    {
        return DB::transaction(function () use ($pendingId): array {
            $pending = GuestAppointmentPendingBooking::query()
                ->whereKey($pendingId)
                ->lockForUpdate()
                ->first();

            $otp = $pending === null
                ? null
                : GuestAppointmentOtp::query()
                    ->where('pending_booking_id', $pendingId)
                    ->lockForUpdate()
                    ->first();

            return [$pending, $otp];
        });
    }

    public function invalidateOtp(GuestAppointmentOtp $otp): GuestAppointmentOtp
    {
        $otp->forceFill(['invalidated_at' => now()])->save();

        return $otp->refresh();
    }

    public function saveOtp(GuestAppointmentOtp $otp): GuestAppointmentOtp
    {
        $otp->save();

        return $otp->refresh();
    }

    public function savePending(GuestAppointmentPendingBooking $pending): GuestAppointmentPendingBooking
    {
        $pending->save();

        return $pending->refresh();
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function findPendingByIdempotencyKey(string $key): ?GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::query()
            ->where('idempotency_key', $key)
            ->first();
    }

    public function lockPendingById(int $pendingId): ?GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::query()
            ->whereKey($pendingId)
            ->lockForUpdate()
            ->first();
    }

    public function createGuestPatient(array $attributes): Patient
    {
        $attributes['user_id'] = null;

        do {
            $attributes['patient_code'] = 'PT-'.Str::upper(Str::random(8));
        } while (Patient::query()->where('patient_code', $attributes['patient_code'])->exists());

        return Patient::create($attributes);
    }

    public function findPatientById(int $patientId): ?Patient
    {
        return Patient::query()->whereKey($patientId)->first();
    }

    public function findAppointmentById(int $appointmentId): ?Appointment
    {
        return Appointment::query()->whereKey($appointmentId)->first();
    }

    public function paginatedPendingRequests(array $filters = []): mixed
    {
        $query = GuestAppointmentPendingBooking::query()
            ->with(['doctorProfile.staff.department', 'matchedPatient', 'createdPatient'])
            ->where('review_status', GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING)
            ->whereNotNull('otp_verified_at')
            ->whereNull('consumed_at')
            ->whereNull('appointment_id')
            ->where(function ($q) {
                $q->whereNull('review_expires_at')
                    ->orWhere('review_expires_at', '>', now());
            })
            ->where('match_status', '!=', GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW);

        if (($filters['search'] ?? '') !== '') {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('submitted_full_name', 'like', '%'.$search.'%')
                    ->orWhere('reason', 'like', '%'.$search.'%');
            });
        }

        return $query->latest('otp_verified_at')->paginate(15)->withQueryString();
    }

    public function lockPatientById(int $patientId): ?Patient
    {
        return Patient::query()
            ->whereKey($patientId)
            ->lockForUpdate()
            ->first();
    }
}
