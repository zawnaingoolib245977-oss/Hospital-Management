<?php

namespace App\Contracts;

use App\Models\Address;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use Illuminate\Support\Collection;

interface AppointmentInterface extends BaseInterface
{
    public function activeDepartments(): Collection;

    public function eligibleDoctors(int $departmentId): Collection;

    public function searchPatients(string $search): mixed;

    public function findPatient(int $patientId): Patient;

    public function findDepartment(int $departmentId): Department;

    public function findDoctorForDepartment(int $doctorId, int $departmentId): DoctorProfile;

    public function genderOptions(): Collection;

    public function addresses(): Collection;

    public function recentAppointments(int $limit = 10): Collection;

    public function doctorAppointmentSummaryOnDate(int $doctorProfileId, string $appointmentDate): array;

    public function doctorUpcomingAppointments(int $doctorProfileId, string $fromDate, int $limit = 5): Collection;

    public function paginatedAppointments(array $filters = []): mixed;

    public function appointmentSummaryCounts(array $filters = []): array;

    public function findAppointmentDetails(int $appointmentId): ?Appointment;

    public function appointmentStatuses(): Collection;

    public function transaction(callable $callback): mixed;

    public function lockAppointmentForStatusTransition(int $appointmentId): ?Appointment;

    public function updateAppointmentStatus(Appointment $appointment, array $attributes): Appointment;

    public function createStatusHistory(array $attributes): AppointmentStatusHistory;
}
