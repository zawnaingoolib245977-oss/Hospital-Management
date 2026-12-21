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

    public function findPendingById(int $id, ?int $doctorProfileId = null): ?GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::query()
            ->whereKey($id)
            ->when($doctorProfileId !== null, fn ($query) => $query->where('doctor_profile_id', $doctorProfileId))
            ->first();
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

    public function lockPendingById(int $pendingId, ?int $doctorProfileId = null): ?GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::query()
            ->whereKey($pendingId)
            ->when($doctorProfileId !== null, fn ($query) => $query->where('doctor_profile_id', $doctorProfileId))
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
            ->with(['doctorProfile.staff.department', 'matchedPatient', 'createdPatient']);

        if (array_key_exists('doctor_profile_id', $filters)) {
            $query->where('doctor_profile_id', (int) $filters['doctor_profile_id']);
        }

        $status = $filters['status'] ?? null;
        $pendingReview = function ($q): void {
            $q->where('review_status', GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING)
                ->whereNotNull('otp_verified_at')
                ->whereNull('consumed_at')
                ->whereNull('appointment_id');
        };

        if ($status === 'all') {
            $query->where(function ($q) use ($pendingReview): void {
                $q->whereIn('review_status', [
                    GuestAppointmentPendingBooking::REVIEW_STATUS_APPROVED,
                    GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED,
                ])->orWhere($pendingReview);
            });
        } elseif ($status === 'expired') {
            $query->where($pendingReview)
                ->whereNotNull('review_expires_at')
                ->where('review_expires_at', '<=', now());
        } elseif (in_array($status, [
            GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
            GuestAppointmentPendingBooking::REVIEW_STATUS_APPROVED,
            GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED,
        ], true)) {
            $query->where('review_status', $status);
            if ($status === GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING) {
                $query->whereNotNull('otp_verified_at')
                    ->whereNull('consumed_at')
                    ->whereNull('appointment_id')
                    ->where(function ($q): void {
                        $q->whereNull('review_expires_at')
                            ->orWhere('review_expires_at', '>', now());
                    });
            }
        } else {
            $query->where($pendingReview)
                ->where(function ($q): void {
                    $q->whereNull('review_expires_at')
                        ->orWhere('review_expires_at', '>', now());
                });
        }

        if (($filters['search'] ?? '') !== '') {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('submitted_full_name', 'like', '%'.$search.'%')
                    ->orWhere('reason', 'like', '%'.$search.'%');
            });
        }

        $requests = $query->latest('otp_verified_at')->latest('id')->paginate(15)->withQueryString();
        $requests->getCollection()->each(function (GuestAppointmentPendingBooking $request): void {
            $request->listing_status = $request->review_status === GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING
                && $request->review_expires_at !== null
                && $request->review_expires_at->lessThanOrEqualTo(now())
                ? 'expired'
                : $request->review_status;
        });

        return $requests;
    }

    public function lockPatientById(int $patientId): ?Patient
    {
        return Patient::query()
            ->whereKey($patientId)
            ->lockForUpdate()
            ->first();
    }
}
