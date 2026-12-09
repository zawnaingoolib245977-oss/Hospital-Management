<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use Illuminate\Contracts\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Read-only checker for appointment slot conflicts.
 *
 * This service never creates, updates, cancels or reschedules records and it
 * never starts a transaction or acquires locks.
 *
 * Caller responsibility (the future shared Appointment Service):
 * - Start the database transaction.
 * - Lock the relevant `doctor_profiles` rows with `lockForUpdate()`, acquiring
 *   multiple doctor locks in ascending ID order.
 * - Lock the patient row when a patient ID exists.
 * - Call this checker only after those parent-row locks are held.
 * - Create the appointment and status history inside the same transaction.
 *
 * Locking the matching appointment rows alone does NOT prevent concurrent
 * inserts. The parent doctor/patient row locks are the serialization point that
 * makes this check-then-insert sequence safe.
 */
class AppointmentSlotConflictChecker
{
    private AppointmentStatusResolver $statusResolver;

    public function __construct(?AppointmentStatusResolver $statusResolver = null)
    {
        $this->statusResolver = $statusResolver ?? new AppointmentStatusResolver;
    }

    public function check(
        DoctorProfile $doctor,
        CarbonInterface $appointmentDate,
        string $startTime,
        string $endTime,
        ?int $patientId = null,
        ?int $excludeAppointmentId = null,
        ?int $excludeGuestPendingBookingId = null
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
            $excludeAppointmentId
        )) {
            return AppointmentSlotConflictResult::conflict(
                'doctor_conflict',
                'The doctor already has an appointment that overlaps the requested time.'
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
                $excludeAppointmentId
            )
        ) {
            return AppointmentSlotConflictResult::conflict(
                'patient_conflict',
                'The patient already has an appointment that overlaps the requested time.'
            );
        }

        if ($this->hasActiveGuestHold(
            $doctor,
            $date,
            $startSeconds,
            $endSeconds,
            $excludeGuestPendingBookingId
        )) {
            return AppointmentSlotConflictResult::conflict(
                'guest_hold_conflict',
                'An active guest booking hold overlaps the requested time.'
            );
        }

        return AppointmentSlotConflictResult::clear();
    }

    /**
     * Status IDs that block a slot, resolved through the appointment status
     * resolver so no database IDs or status names are hardcoded.
     *
     * @return array<int, int>
     */
    private function blockingStatusIds(): array
    {
        return array_values(array_unique([
            (int) $this->statusResolver->resolveStatus('pending')->getKey(),
            (int) $this->statusResolver->resolveStatus('confirmed')->getKey(),
        ]));
    }

    /**
     * @param  array<int, int>  $blockingStatusIds
     */
    private function hasDoctorConflict(
        DoctorProfile $doctor,
        string $date,
        int $startSeconds,
        int $endSeconds,
        array $blockingStatusIds,
        ?int $excludeAppointmentId
    ): bool {
        $appointments = $this->blockingAppointmentsQuery($date, $blockingStatusIds, $excludeAppointmentId)
            ->where('doctor_profile_id', $doctor->getKey())
            ->get(['id', 'start_time', 'end_time']);

        return $this->anyOverlaps($appointments, $startSeconds, $endSeconds);
    }

    /**
     * Patient conflicts are checked across all doctors.
     *
     * @param  array<int, int>  $blockingStatusIds
     */
    private function hasPatientConflict(
        int $patientId,
        string $date,
        int $startSeconds,
        int $endSeconds,
        array $blockingStatusIds,
        ?int $excludeAppointmentId
    ): bool {
        $appointments = $this->blockingAppointmentsQuery($date, $blockingStatusIds, $excludeAppointmentId)
            ->where('patient_id', $patientId)
            ->get(['id', 'start_time', 'end_time']);

        return $this->anyOverlaps($appointments, $startSeconds, $endSeconds);
    }

    /**
     * @param  array<int, int>  $blockingStatusIds
     */
    private function blockingAppointmentsQuery(
        string $date,
        array $blockingStatusIds,
        ?int $excludeAppointmentId
    ): Builder {
        // `booking_channel` is intentionally not constrained so legacy
        // appointments with a NULL booking channel still block slots.
        return Appointment::query()
            ->whereDate('appointment_date', $date)
            ->whereIn('status_option_id', $blockingStatusIds)
            ->when(
                $excludeAppointmentId !== null,
                fn (Builder $query) => $query->where('id', '!=', $excludeAppointmentId)
            );
    }

    /**
     * A guest hold blocks only while it is genuinely active and unconsumed:
     * - not expired (`expires_at` in the future),
     * - not consumed (`consumed_at` is null),
     * - not already linked to an appointment (`appointment_id` is null).
     *
     * The schema has no cancelled/invalidated flag, so no such state is
     * considered here.
     *
     * The current guest pending booking may be excluded so that a guest
     * booking does not conflict with its own, not-yet-consumed hold.
     */
    private function hasActiveGuestHold(
        DoctorProfile $doctor,
        string $date,
        int $startSeconds,
        int $endSeconds,
        ?int $excludeGuestPendingBookingId
    ): bool {
        $holds = GuestAppointmentPendingBooking::query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->whereDate('appointment_date', $date)
            ->whereNull('consumed_at')
            ->whereNull('appointment_id')
            ->where('expires_at', '>', now())
            ->when(
                $excludeGuestPendingBookingId !== null,
                fn (Builder $query) => $query->where('id', '!=', $excludeGuestPendingBookingId)
            )
            ->get(['id', 'start_time', 'end_time']);

        return $this->anyOverlaps($holds, $startSeconds, $endSeconds);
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
