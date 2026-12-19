<?php

namespace App\Services;

use App\Contracts\AppointmentInterface;
use App\Contracts\DoctorProfileInterface;
use App\Contracts\PatientVisitInterface;
use App\Models\Appointment;
use App\Models\Role;
use App\Models\User;
use App\Services\Appointment\AppointmentAvailabilityService;
use App\Services\Appointment\AppointmentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class Appointments extends Common
{
    public function __construct(
        protected AppointmentInterface $appointment,
        protected AppointmentAvailabilityService $availability,
        protected AppointmentService $appointmentService,
        protected Patients $patients,
        protected PatientVisitInterface $patientVisit,
        protected DoctorProfileInterface $doctorProfiles,
        protected VisitStatusResolver $visitStatusResolver,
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
                null,
                true,
            ));

            if ($appointmentDate !== '' && $availableDates->contains($appointmentDate)) {
                $availableSlots = collect($this->availability->availableSlots(
                    $selectedDoctor,
                    CarbonImmutable::createFromFormat('!Y-m-d', $appointmentDate, $timezone),
                    null,
                    null,
                    true,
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

            $selectedSlot = collect($availableSlots)->first(fn (array $slot) => $slot['start_time'] === $data['start_time']
                && $slot['end_time'] === $data['end_time']
            );

            if (! $selectedSlot) {
                throw ValidationException::withMessages([
                    'start_time' => 'The selected time slot is no longer available. Please select another slot.',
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
                throw ValidationException::withMessages([
                    'start_time' => $created->message ?? 'The selected time slot is no longer available. Please select another slot.',
                ]);
            }

            return $created;
        });

        if (! $created->created || ! $created->appointment) {
            throw ValidationException::withMessages([
                'start_time' => $created->message ?? 'The selected time slot is no longer available. Please select another slot.',
            ]);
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

        $indexData = [
            'appointmentStatuses' => $this->appointment->appointmentStatuses(),
            'search' => trim((string) request()->query('search', '')),
            'selectedDateFrom' => trim((string) request()->query('date_from', '')),
            'selectedDateTo' => trim((string) request()->query('date_to', '')),
            'selectedStatus' => trim((string) request()->query('status', '')),
            'doctorWaitingQueue' => request()->routeIs('role.appointments.index')
                ? $this->doctorWaitingQueue()
                : null,
        ];

        if (request()->routeIs('role.appointments.index')) {
            $indexData['appointmentSummaryCounts'] = $this->appointment->appointmentSummaryCounts($this->indexFilters());
        }

        return $indexData;
    }

    public function isDoctorScopedRequest(): bool
    {
        return $this->doctorProfileScopeId() !== null;
    }

    private function doctorWaitingQueue(): ?Collection
    {
        $user = request()->user();

        if (! $user instanceof User) {
            return null;
        }

        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctor === null) {
            return null;
        }

        $waitingStatus = $this->visitStatusResolver->resolveWaiting();

        return $this->patientVisit->waitingVisitsForDoctorOnDate(
            (int) $doctor->getKey(),
            CarbonImmutable::now($this->hospitalTimezone())->toDateString(),
            (int) $waitingStatus->getKey(),
        );
    }

    public function allByRole(?string $role = null)
    {
        $filters = $this->indexFilters();

        validator($filters, [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'doctor_profile_id' => ['nullable', 'integer', 'min:0'],
        ], [
            'date_from.date_format' => 'The date from value must use the Y-m-d format.',
            'date_to.date_format' => 'The date to value must use the Y-m-d format.',
        ])->after(function ($validator) use ($filters): void {
            if (
                $filters['date_from'] !== ''
                && $filters['date_to'] !== ''
                && $filters['date_from'] > $filters['date_to']
            ) {
                $validator->errors()->add(
                    'date_from',
                    'The date from value must not be later than the date to value.'
                );
            }
        })->validate();

        return $this->appointment->paginatedAppointments($filters);
    }

    private function indexFilters(): array
    {
        $filters = [
            'search' => trim((string) request()->query('search', '')),
            'status' => trim((string) request()->query('status', '')),
            'date_from' => trim((string) request()->query('date_from', '')),
            'date_to' => trim((string) request()->query('date_to', '')),
        ];

        $doctorProfileId = $this->doctorProfileScopeId();
        if ($doctorProfileId !== null) {
            $filters['doctor_profile_id'] = $doctorProfileId;
        }

        return $filters;
    }

    private function doctorProfileScopeId(): ?int
    {
        $user = request()->user();
        if (! $user instanceof User) {
            return null;
        }

        $activeRole = request()->attributes->get('activeRole');
        $roleName = strtolower((string) ($activeRole instanceof Role ? $activeRole->name : current_role()));

        if (! str_contains($roleName, 'doctor')) {
            return null;
        }

        return (int) ($this->doctorProfiles->findByUserId((int) $user->getKey())?->getKey() ?? 0);
    }

    private function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
    }

    public function findById(int $id)
    {
        return $this->getAppointmentDetails($id);
    }

    public function getAppointmentDetails(int $id): ?Appointment
    {
        return $this->appointment->findAppointmentDetails($id);
    }
}
