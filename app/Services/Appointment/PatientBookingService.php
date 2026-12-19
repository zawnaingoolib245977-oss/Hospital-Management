<?php

namespace App\Services\Appointment;

use App\Contracts\AppointmentInterface;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Services\Common;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Authenticated patient booking.
 *
 * The Patient record is always resolved from the authenticated User. Any
 * submitted patient identifier is ignored, which prevents a patient from
 * booking against another patient's record.
 */
class PatientBookingService extends Common
{
    public function __construct(
        protected AppointmentInterface $appointments,
        protected AppointmentAvailabilityService $availability,
        protected AppointmentService $appointmentService,
        private PatientAccountService $patientAccounts,
    ) {
        parent::__construct($appointments);
    }

    /**
     * @return array<string, mixed>
     */
    public function bookingPageData(Patient $patient, array $query): array
    {
        $timezone = $this->hospitalTimezone();
        $today = CarbonImmutable::now($timezone)->startOfDay();

        $departmentId = (int) ($query['department_id'] ?? 0);
        $doctorId = (int) ($query['doctor_profile_id'] ?? 0);
        $appointmentDate = trim((string) ($query['appointment_date'] ?? ''));

        $departments = $this->appointments->activeDepartments();
        $doctors = $departmentId > 0
            ? $this->appointments->eligibleDoctors($departmentId)
            : collect();

        $selectedDoctor = $doctorId > 0
            ? $doctors->first(fn ($doctor) => (int) $doctor->getKey() === $doctorId)
            : null;

        $availableDates = collect();
        $availableSlots = collect();

        if ($selectedDoctor) {
            $availableDates = collect($this->availability->availableDates(
                $selectedDoctor,
                $today,
                $today->addDays(30),
                (int) $patient->getKey(),
                true,
            ));

            if ($appointmentDate !== '' && $availableDates->contains($appointmentDate)) {
                $availableSlots = collect($this->availability->availableSlots(
                    $selectedDoctor,
                    CarbonImmutable::createFromFormat('!Y-m-d', $appointmentDate, $timezone),
                    (int) $patient->getKey(),
                    null,
                    true,
                ));
            }
        }

        return [
            'patient' => $patient,
            'departments' => $departments,
            'doctors' => $doctors,
            'availableDates' => $availableDates,
            'availableSlots' => $availableSlots,
            'selectedDepartmentId' => $departmentId,
            'selectedDoctorId' => $doctorId,
            'selectedAppointmentDate' => $appointmentDate,
        ];
    }

    public function book(User $user, array $data): Appointment
    {
        $resolution = $this->patientAccounts->resolveForBooking($user);

        if (! $resolution->resolved || ! $resolution->patient instanceof Patient) {
            throw ValidationException::withMessages([
                'patient' => $resolution->message,
            ]);
        }

        $patient = $resolution->patient;

        $created = $this->appointments->transaction(function () use ($data, $patient, $user) {
            $patient = Patient::query()
                ->lockForUpdate()
                ->findOrFail($patient->getKey());

            $department = $this->appointments->findDepartment((int) $data['department_id']);
            $doctor = $this->appointments->findDoctorForDepartment(
                (int) $data['doctor_profile_id'],
                $department->getKey(),
            );

            $appointmentDate = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                (string) $data['appointment_date'],
                $this->hospitalTimezone(),
            );

            if ($appointmentDate === false) {
                throw ValidationException::withMessages([
                    'appointment_date' => 'The appointment date is invalid.',
                ]);
            }

            $availableSlots = $this->availability->availableSlots(
                $doctor,
                $appointmentDate,
                $patient->getKey(),
            );

            $selectedSlot = $this->findSlot(
                $availableSlots,
                (string) $data['start_time'],
                (string) $data['end_time'],
            );

            if ($selectedSlot === null) {
                throw ValidationException::withMessages([
                    'start_time' => 'The selected time slot is no longer available. Please select another slot.',
                ]);
            }

            $result = $this->appointmentService->create(
                $doctor,
                $patient,
                $appointmentDate,
                $selectedSlot['start_time'],
                $selectedSlot['end_time'],
                AppointmentService::CHANNEL_PATIENT,
                $data['reason'] ?? null,
                $user,
            );

            if (! $result->created || $result->appointment === null) {
                throw ValidationException::withMessages([
                    'start_time' => $result->message ?? 'The appointment could not be created.',
                ]);
            }

            $profileUpdates = [];
            if ($patient->date_of_birth === null && filled($data['date_of_birth'] ?? null)) {
                $profileUpdates['date_of_birth'] = $data['date_of_birth'];
            }
            if ($patient->gender_option_id === null && filled($data['gender_option_id'] ?? null)) {
                $profileUpdates['gender_option_id'] = $data['gender_option_id'];
            }
            if ($profileUpdates !== []) {
                $patient->fill($profileUpdates)->save();
            }

            return $result->appointment;
        });

        return $created;
    }

    /**
     * @param  Collection<int, array{start_time: string, end_time: string}>  $availableSlots
     * @return array{start_time: string, end_time: string}|null
     */
    private function findSlot(Collection|array $availableSlots, string $startTime, string $endTime): ?array
    {
        return collect($availableSlots)->first(fn (array $slot): bool => $slot['start_time'] === $startTime
            && $slot['end_time'] === $endTime);
    }

    private function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
    }
}
