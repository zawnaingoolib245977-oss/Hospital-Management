<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Shared appointment creation service.
 *
 * Centralises the creation workflow used by guest booking, patient login
 * booking and receptionist booking. Authentication, authorization, patient
 * identity matching and guest OTP verification are the caller's responsibility.
 *
 * Failure contract:
 * - Invalid input (bad time values, unsupported channel, mismatched or
 *   inactive guest hold) throws InvalidArgumentException.
 * - Business rejections are returned as an AppointmentCreationResult with a
 *   stable reason code: doctor_missing, patient_missing, doctor_unavailable,
 *   doctor_conflict or patient_conflict.
 * - Database/system exceptions are allowed to propagate after the transaction
 *   has rolled back. Callers must not expose raw database errors publicly.
 *
 * Locking contract: the doctor row is locked first, then the patient row. The
 * availability and conflict checks run only after both locks are held. The
 * transaction and all locks are released before the caller performs any
 * external operation (OTP, email, SMS, network calls), which must happen
 * outside this service.
 */
class AppointmentService
{
    public const CHANNEL_GUEST = 'guest';

    public const CHANNEL_PATIENT = 'patient';

    public const CHANNEL_RECEPTIONIST = 'receptionist';

    public const ACTION_CREATED = 'created';

    /**
     * @var array<int, string>
     */
    private const BOOKING_CHANNELS = [
        self::CHANNEL_GUEST,
        self::CHANNEL_PATIENT,
        self::CHANNEL_RECEPTIONIST,
    ];

    private AppointmentStatusResolver $statusResolver;

    private DoctorAvailabilityService $availabilityService;

    private AppointmentSlotConflictChecker $conflictChecker;

    public function __construct(
        ?AppointmentStatusResolver $statusResolver = null,
        ?DoctorAvailabilityService $availabilityService = null,
        ?AppointmentSlotConflictChecker $conflictChecker = null,
    ) {
        $this->statusResolver = $statusResolver ?? new AppointmentStatusResolver;
        $this->availabilityService = $availabilityService ?? new DoctorAvailabilityService;
        $this->conflictChecker = $conflictChecker ?? new AppointmentSlotConflictChecker;
    }

    public function create(
        DoctorProfile $doctor,
        Patient $patient,
        CarbonInterface $appointmentDate,
        string $startTime,
        string $endTime,
        string $bookingChannel,
        ?string $reason = null,
        ?User $bookedBy = null,
        ?int $excludeAppointmentId = null,
        ?GuestAppointmentPendingBooking $pendingBooking = null,
        string $initialStatus = 'pending',
    ): AppointmentCreationResult {
        $this->assertSupportedBookingChannel($bookingChannel);

        $startSeconds = $this->parseTimeToSeconds($startTime, 'start');
        $endSeconds = $this->parseTimeToSeconds($endTime, 'end');

        if ($startSeconds >= $endSeconds) {
            throw new InvalidArgumentException(
                'Appointment start time must be before the appointment end time.'
            );
        }

        $date = $appointmentDate->format('Y-m-d');
        $normalizedStart = $this->secondsToTime($startSeconds);
        $normalizedEnd = $this->secondsToTime($endSeconds);

        $timezone = $this->hospitalTimezone();
        $requestedStart = CarbonImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $date.' '.$normalizedStart,
            $timezone,
        );

        if (
            $requestedStart !== false
            && $requestedStart->lessThanOrEqualTo(CarbonImmutable::now($timezone))
        ) {
            return AppointmentCreationResult::failed(
                'past_appointment_time',
                'The selected appointment time is in the past.'
            );
        }

        if ($pendingBooking !== null) {
            $this->assertPendingBookingMatches(
                $pendingBooking,
                $doctor,
                $date,
                $startSeconds,
                $endSeconds
            );
        }

        $result = DB::transaction(function () use (
            $doctor,
            $patient,
            $appointmentDate,
            $date,
            $normalizedStart,
            $normalizedEnd,
            $bookingChannel,
            $reason,
            $bookedBy,
            $excludeAppointmentId,
            $pendingBooking,
            $initialStatus
        ): AppointmentCreationResult {
            $lockedDoctor = $this->lockDoctor($doctor);

            if ($lockedDoctor === null) {
                return AppointmentCreationResult::failed(
                    'doctor_missing',
                    'The selected doctor no longer exists.'
                );
            }

            $lockedPatient = $this->lockPatient($patient);

            if ($lockedPatient === null) {
                return AppointmentCreationResult::failed(
                    'patient_missing',
                    'The selected patient no longer exists.'
                );
            }

            $availability = $this->availabilityService->check(
                $lockedDoctor,
                $appointmentDate,
                $normalizedStart,
                $normalizedEnd
            );

            if (! $availability->available) {
                return AppointmentCreationResult::failed(
                    'doctor_unavailable',
                    $availability->message ?? 'The doctor is not available for the requested time.'
                );
            }

            $conflict = $this->conflictChecker->check(
                $lockedDoctor,
                $appointmentDate,
                $normalizedStart,
                $normalizedEnd,
                $lockedPatient->getKey(),
                $excludeAppointmentId,
                $pendingBooking?->getKey(),
                true,
            );

            if ($conflict->hasConflict) {
                return AppointmentCreationResult::failed(
                    $conflict->reasonCode ?? 'slot_conflict',
                    'The selected time slot is no longer available. Please select another slot.'
                );
            }

            $pendingStatus = $this->statusResolver->resolveStatus($initialStatus);

            $appointmentAttributes = [
                'appointment_code' => $this->generateAppointmentCode(),
                'patient_id' => $lockedPatient->getKey(),
                'doctor_profile_id' => $lockedDoctor->getKey(),
                'appointment_date' => $date,
                'start_time' => $normalizedStart,
                'end_time' => $normalizedEnd,
                'reason' => $reason,
                'status_option_id' => $pendingStatus->getKey(),
                'booking_channel' => $bookingChannel,
                'created_by' => $bookedBy?->getKey(),
            ];

            if ($initialStatus === 'confirmed') {
                $appointmentAttributes['confirmed_at'] = now();
                $appointmentAttributes['confirmed_by'] = $bookedBy?->getKey();
            }

            $appointment = Appointment::create($appointmentAttributes);

            AppointmentStatusHistory::create([
                'appointment_id' => $appointment->getKey(),
                'from_status_option_id' => null,
                'to_status_option_id' => $pendingStatus->getKey(),
                'changed_by_user_id' => $bookedBy?->getKey(),
                'changed_at' => now(),
                'action' => self::ACTION_CREATED,
                'reason' => $reason,
            ]);

            // Link and consume the guest hold only after the appointment and
            // its status history were created inside this transaction.
            if ($pendingBooking !== null) {
                $this->consumePendingBooking($pendingBooking, $appointment);
            }

            return AppointmentCreationResult::created($appointment);
        });

        if ($result->created && $result->appointment !== null) {
            try {
                app(AppointmentInAppNotifier::class)->created($result->appointment);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $result;
    }

    private function lockDoctor(DoctorProfile $doctor): ?DoctorProfile
    {
        if ($doctor->getKey() === null) {
            return null;
        }

        return DoctorProfile::query()
            ->whereKey($doctor->getKey())
            ->lockForUpdate()
            ->first();
    }

    private function lockPatient(Patient $patient): ?Patient
    {
        if ($patient->getKey() === null) {
            return null;
        }

        return Patient::query()
            ->whereKey($patient->getKey())
            ->lockForUpdate()
            ->first();
    }

    private function consumePendingBooking(
        GuestAppointmentPendingBooking $pendingBooking,
        Appointment $appointment
    ): void {
        $updated = GuestAppointmentPendingBooking::query()
            ->whereKey($pendingBooking->getKey())
            ->whereNull('consumed_at')
            ->whereNull('appointment_id')
            ->update([
                'appointment_id' => $appointment->getKey(),
                'consumed_at' => now(),
            ]);

        if ($updated !== 1) {
            throw new RuntimeException(
                'The guest pending booking could not be linked to the created appointment.'
            );
        }
    }

    private function assertPendingBookingMatches(
        GuestAppointmentPendingBooking $pendingBooking,
        DoctorProfile $doctor,
        string $date,
        int $startSeconds,
        int $endSeconds
    ): void {
        if ((int) $pendingBooking->doctor_profile_id !== (int) $doctor->getKey()) {
            throw new InvalidArgumentException(
                'The guest pending booking does not match the selected doctor.'
            );
        }

        if ($pendingBooking->appointment_date?->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException(
                'The guest pending booking does not match the requested appointment date.'
            );
        }

        $holdStart = $this->parseTimeToSeconds((string) $pendingBooking->start_time, 'guest hold start');
        $holdEnd = $this->parseTimeToSeconds((string) $pendingBooking->end_time, 'guest hold end');

        if ($holdStart !== $startSeconds || $holdEnd !== $endSeconds) {
            throw new InvalidArgumentException(
                'The guest pending booking does not match the requested appointment time.'
            );
        }

        if ($pendingBooking->consumed_at !== null || $pendingBooking->appointment_id !== null) {
            throw new InvalidArgumentException(
                'The guest pending booking is no longer active.'
            );
        }

        if ($pendingBooking->review_status !== null
            && $pendingBooking->review_status !== GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING
        ) {
            throw new InvalidArgumentException(
                'The guest pending booking is no longer awaiting review.'
            );
        }

        if ($pendingBooking->review_expires_at !== null) {
            if ($pendingBooking->review_expires_at->isPast()) {
                throw new InvalidArgumentException(
                    'The guest request review window has expired.'
                );
            }
        } elseif ($pendingBooking->expires_at === null || $pendingBooking->expires_at->isPast()) {
            throw new InvalidArgumentException(
                'The guest pending booking has expired.'
            );
        }
    }

    private function assertSupportedBookingChannel(string $bookingChannel): void
    {
        if (! in_array($bookingChannel, self::BOOKING_CHANNELS, true)) {
            throw new InvalidArgumentException(
                "Unsupported booking channel [{$bookingChannel}]."
            );
        }
    }

    private function generateAppointmentCode(): string
    {
        do {
            $code = 'APT-'.Str::upper(Str::random(10));
        } while (Appointment::query()->where('appointment_code', $code)->exists());

        return $code;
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

    private function secondsToTime(int $seconds): string
    {
        return sprintf(
            '%02d:%02d:%02d',
            intdiv($seconds, 3600),
            intdiv($seconds % 3600, 60),
            $seconds % 60
        );
    }

    private function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
    }
}
