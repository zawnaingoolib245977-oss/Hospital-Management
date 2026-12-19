<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Appointment slot conflict checker.
 *
 * This service never creates, updates, cancels or reschedules records and it
 * never starts a transaction. Callers can request current locking reads when
 * rechecking inside a booking transaction.
 *
 * The shared Appointment Service caller is responsible for:
 * - Start the database transaction.
 * - Lock the relevant `doctor_profiles` rows with `lockForUpdate()`, acquiring
 *   multiple doctor locks in ascending ID order.
 * - Lock the patient row when a patient ID exists.
     * - Call this checker only after those parent-row locks are held.
 * - Create the appointment and status history inside the same transaction.
 *
 * The parent doctor/patient row locks serialize competing bookings. Current
 * locking reads also ensure this check sees commits made after an outer
 * transaction established its repeatable-read snapshot.
 */
class AppointmentSlotConflictChecker
{
    private AppointmentStatusResolver $statusResolver;

    private PendingAppointmentExpiration $expiration;

    public function __construct(
        ?AppointmentStatusResolver $statusResolver = null,
        ?PendingAppointmentExpiration $expiration = null,
    )
    {
        $this->statusResolver = $statusResolver ?? new AppointmentStatusResolver;
        $this->expiration = $expiration ?? new PendingAppointmentExpiration;
    }

    public function check(
        DoctorProfile $doctor,
        CarbonInterface $appointmentDate,
        string $startTime,
        string $endTime,
        ?int $patientId = null,
        ?int $excludeAppointmentId = null,
        ?int $excludeGuestPendingBookingId = null,
        bool $useCurrentRead = false,
    ): AppointmentSlotConflictResult {
        $startSeconds = $this->parseTimeToSeconds($startTime, 'start');
        $endSeconds = $this->parseTimeToSeconds($endTime, 'end');

        if ($startSeconds >= $endSeconds) {
            throw new InvalidArgumentException(
                'Appointment start time must be before the appointment end time.'
            );
        }

        // Appointments store a hospital-local calendar date plus wall-clock
        // times, so the date is used as-is with no timezone conversion.
        $date = $appointmentDate->format('Y-m-d');

        $blockingStatusIds = $this->blockingStatusIds();

        if ($this->hasDoctorConflict(
            $doctor,
            $date,
            $startSeconds,
            $endSeconds,
            $blockingStatusIds,
            $excludeAppointmentId,
            $useCurrentRead,
        )) {
            return AppointmentSlotConflictResult::conflict(
                'doctor_conflict',
                'The doctor already has an appointment that overlaps the requested time.'
            );
        }

        if ($this->hasGuestPendingConflict(
            $doctor,
            $date,
            $startSeconds,
            $endSeconds,
            $excludeGuestPendingBookingId,
            $useCurrentRead,
        )) {
            return AppointmentSlotConflictResult::conflict(
                'doctor_conflict',
                'The doctor already has a pending guest request for an overlapping time.'
            );
        }

        if (
            $patientId !== null
            && $this->hasPatientConflict(
                $patientId,
                $date,
                $startSeconds,
                $endSeconds,
                $blockingStatusIds,
                $excludeAppointmentId,
                $useCurrentRead,
            )
        ) {
            return AppointmentSlotConflictResult::conflict(
                'patient_conflict',
                'The patient already has an appointment that overlaps the requested time.'
            );
        }

        return AppointmentSlotConflictResult::clear();
    }

    /**
     * Status IDs that block a slot, resolved through the appointment status
     * resolver so no database IDs or status names are hardcoded.
     *
     * @return array{pending: int, confirmed: int}
     */
    private function blockingStatusIds(): array
    {
        return [
            'pending' => (int) $this->statusResolver->resolveStatus('pending')->getKey(),
            'confirmed' => (int) $this->statusResolver->resolveStatus('confirmed')->getKey(),
        ];
    }

    /**
     * @param  array{pending: int, confirmed: int}  $blockingStatusIds
     */
    private function hasDoctorConflict(
        DoctorProfile $doctor,
        string $date,
        int $startSeconds,
        int $endSeconds,
        array $blockingStatusIds,
        ?int $excludeAppointmentId,
        bool $useCurrentRead,
    ): bool {
        $appointments = $this->blockingAppointmentsQuery($date, $blockingStatusIds, $excludeAppointmentId, $useCurrentRead)
            ->where('doctor_profile_id', $doctor->getKey())
            ->get(['id', 'start_time', 'end_time', 'appointment_date', 'created_at', 'status_option_id']);

        return $this->anyOverlaps($this->activeBlockingAppointments($appointments, $blockingStatusIds), $startSeconds, $endSeconds);
    }

    /**
     * Patient conflicts are checked across all doctors.
     *
     * @param  array{pending: int, confirmed: int}  $blockingStatusIds
     */
    private function hasPatientConflict(
        int $patientId,
        string $date,
        int $startSeconds,
        int $endSeconds,
        array $blockingStatusIds,
        ?int $excludeAppointmentId,
        bool $useCurrentRead,
    ): bool {
        $appointments = $this->blockingAppointmentsQuery($date, $blockingStatusIds, $excludeAppointmentId, $useCurrentRead)
            ->where('patient_id', $patientId)
            ->get(['id', 'start_time', 'end_time', 'appointment_date', 'created_at', 'status_option_id']);

        return $this->anyOverlaps($this->activeBlockingAppointments($appointments, $blockingStatusIds), $startSeconds, $endSeconds);
    }

    private function hasGuestPendingConflict(
        DoctorProfile $doctor,
        string $date,
        int $startSeconds,
        int $endSeconds,
        ?int $excludeGuestPendingBookingId,
        bool $useCurrentRead,
    ): bool {
        $holds = GuestAppointmentPendingBooking::query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->whereDate('appointment_date', $date)
            ->where('review_status', GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING)
            ->whereNull('consumed_at')
            ->whereNull('appointment_id')
            // A pending request reserves its slot for 24 hours from request
            // creation, including while the guest is completing OTP.
            ->where('created_at', '>', now()->subHours(24))
            ->when(
                $excludeGuestPendingBookingId !== null,
                fn (Builder $query) => $query->where('id', '!=', $excludeGuestPendingBookingId)
            )
            ->when($useCurrentRead, fn (Builder $query) => $query->lockForUpdate())
            ->get(['id', 'start_time', 'end_time']);

        return $this->anyOverlaps($holds, $startSeconds, $endSeconds);
    }

    /**
     * @param  array{pending: int, confirmed: int}  $blockingStatusIds
     */
    private function blockingAppointmentsQuery(
        string $date,
        array $blockingStatusIds,
        ?int $excludeAppointmentId,
        bool $useCurrentRead,
    ): Builder {
        // `booking_channel` is intentionally not constrained so legacy
        // appointments with a NULL booking channel still block slots.
        return Appointment::query()
            ->whereDate('appointment_date', $date)
            ->whereIn('status_option_id', array_values($blockingStatusIds))
            ->when(
                $excludeAppointmentId !== null,
                fn (Builder $query) => $query->where('id', '!=', $excludeAppointmentId)
            )
            ->when($useCurrentRead, fn (Builder $query) => $query->lockForUpdate());
    }

    /**
     * Confirmed appointments always reserve their slot. Pending appointments
     * stop reserving it as soon as either shared expiration cutoff is reached.
     *
     * @param  array{pending: int, confirmed: int}  $blockingStatusIds
     */
    private function activeBlockingAppointments(Collection $appointments, array $blockingStatusIds): Collection
    {
        return $appointments->filter(fn (Appointment $appointment): bool =>
            (int) $appointment->status_option_id === $blockingStatusIds['confirmed']
            || ((int) $appointment->status_option_id === $blockingStatusIds['pending']
                && ! $this->expiration->isExpired($appointment))
        );
    }

    /**
     * Half-open interval overlap: existing.start < requested_end AND
     * existing.end > requested_start. Touching boundaries do not overlap.
     *
     * @param  iterable<int, object>  $records
     */
    private function anyOverlaps(iterable $records, int $startSeconds, int $endSeconds): bool
    {
        foreach ($records as $record) {
            try {
                $existingStart = $this->parseTimeToSeconds((string) $record->start_time, 'existing start');
                $existingEnd = $this->parseTimeToSeconds((string) $record->end_time, 'existing end');
            } catch (InvalidArgumentException) {
                // Skip malformed stored rows rather than crashing the check.
                continue;
            }

            if ($existingEnd <= $existingStart) {
                continue;
            }

            if ($existingStart < $endSeconds && $existingEnd > $startSeconds) {
                return true;
            }
        }

        return false;
    }

    private function parseTimeToSeconds(string $value, string $label): int
    {
        $value = trim($value);

        foreach (['H:i:s', 'H:i'] as $format) {
            $parsed = DateTimeImmutable::createFromFormat('!'.$format, $value);

            if ($parsed === false) {
                continue;
            }

            $errors = DateTimeImmutable::getLastErrors();

            if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
                continue;
            }

            return ((int) $parsed->format('H')) * 3600
                + ((int) $parsed->format('i')) * 60
                + (int) $parsed->format('s');
        }

        throw new InvalidArgumentException(
            "Invalid {$label} time [{$value}]. Expected H:i or H:i:s."
        );
    }
}
