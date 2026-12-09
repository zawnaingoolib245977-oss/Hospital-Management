<?php

namespace App\Services;

use App\Contracts\AppointmentInterface;
use App\Models\User;
use App\Services\Appointment\AppointmentAvailabilityService;
use App\Services\Appointment\AppointmentService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Appointments extends Common
{
    public function __construct(
        protected AppointmentInterface $appointment,
        protected AppointmentAvailabilityService $availability,
        protected AppointmentService $appointmentService,
        protected Patients $patients,
    ) {
        parent::__construct($appointment);
    }

    private function getCreatePageData(
        int $departmentId,
        int $doctorId,
        string $appointmentDate,
        string $patientSearch,
        bool $canViewPatients,
    ): array {
        $timezone = $this->hospitalTimezone();
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $departments = $this->appointment->activeDepartments();
        $doctors = $departmentId > 0
            ? $this->appointment->eligibleDoctors($departmentId)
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
            ));

            if ($appointmentDate !== '' && $availableDates->contains($appointmentDate)) {
                $availableSlots = collect($this->availability->availableSlots(
                    $selectedDoctor,
                    CarbonImmutable::createFromFormat('!Y-m-d', $appointmentDate, $timezone),
                ));
            }
        }

        return [
            'departments' => $departments,
            'doctors' => $doctors,
            'availableDates' => $availableDates,
            'availableSlots' => $availableSlots,
            'patients' => $canViewPatients
                ? $this->appointment->searchPatients($patientSearch)
                : collect(),
            'patientSearch' => $patientSearch,
            'genders' => $this->appointment->genderOptions(),
            'addresses' => $this->appointment->addresses(),
            'selectedDepartmentId' => $departmentId,
            'selectedDoctorId' => $doctorId,
            'selectedAppointmentDate' => $appointmentDate,
        ];
    }

    public function create(array $data): Model
    {
        $actor = Auth::user();
        $existingPatient = null;

        if (($data['patient_mode'] ?? 'existing') === 'existing') {
            $existingPatient = $this->appointment->findPatient((int) $data['patient_id']);
        }

        $created = $this->appointment->transaction(function () use ($data, $actor, $existingPatient) {
            $patient = null;

            if ($data['patient_mode'] === 'existing') {
                $patient = $existingPatient;
            } else {
                $patient = $this->patients->create([
                    'full_name' => $data['full_name'],
                    'date_of_birth' => $data['date_of_birth'] ?? null,
                    'gender_option_id' => $data['gender_option_id'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'email' => $data['email'] ?? null,
                    'residential_address_id' => $data['residential_address_id'] ?? null,
                    'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                    'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                    'emergency_contact_relationship' => $data['emergency_contact_relationship'] ?? null,
                ]);
            }

            $department = $this->appointment->findDepartment((int) $data['department_id']);
            $doctor = $this->appointment->findDoctorForDepartment(
                (int) $data['doctor_profile_id'],
                $department->getKey(),
            );

            $appointmentDate = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $data['appointment_date'],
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

            $selectedSlot = collect($availableSlots)->first(fn (array $slot) =>
                $slot['start_time'] === $data['start_time']
                && $slot['end_time'] === $data['end_time']
            );

            if (! $selectedSlot) {
                throw ValidationException::withMessages([
                    'start_time' => 'The selected time slot is no longer available.',
                ]);
            }

            $created = $this->appointmentService->create(
                $doctor,
                $patient,
                $appointmentDate,
                $selectedSlot['start_time'],
                $selectedSlot['end_time'],
                AppointmentService::CHANNEL_RECEPTIONIST,
                $data['reason'] ?? null,
                $actor,
            );

            if (! $created->created) {
                throw new RuntimeException($created->message ?? 'The appointment could not be created.');
            }

            return $created;
        });

        if (! $created->created || ! $created->appointment) {
            throw new RuntimeException($created->message ?? 'The appointment could not be created.');
        }

        return $created->appointment;
    }

    public function getIndexData(array $filters = []): array
    {
        if (request()->routeIs('role.appointments.create')) {
            return $this->getCreatePageData(
                (int) request()->integer('department_id'),
                (int) request()->integer('doctor_profile_id'),
                trim((string) request()->query('appointment_date', '')),
                trim((string) request()->query('search', '')),
                request()->user()?->can('patients.view') ?? false,
            );
        }

        return [
            'appointmentStatuses' => $this->appointment->appointmentStatuses(),
            'search' => trim((string) request()->query('search', '')),
            'selectedDate' => trim((string) request()->query('date', '')),
            'selectedStatus' => trim((string) request()->query('status', '')),
        ];
    }

    public function allByRole(?string $role = null)
    {
        return $this->appointment->paginatedAppointments([
            'search' => trim((string) request()->query('search', '')),
            'date' => trim((string) request()->query('date', '')),
            'status' => trim((string) request()->query('status', '')),
        ]);
    }

    private function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
    }
}
