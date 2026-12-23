<?php

namespace App\Repositories;

use App\Contracts\AppointmentInterface;
use App\Models\Address;
use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataItem;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AppointmentRepository extends BaseRepository implements AppointmentInterface
{
    public function __construct()
    {
        parent::__construct('Appointment');
    }

    public function activeDepartments(): Collection
    {
        return Department::query()
            ->with('statusOption.category')
            ->whereHas('statusOption.category', fn ($query) => $query->where('key', 'status'))
            ->whereHas('statusOption', fn ($query) => $query
                ->where('key', 'active')
                ->where('is_active', true))
            ->orderBy('name')
            ->get(['id', 'name', 'status_option_id']);
    }

    public function eligibleDoctors(int $departmentId): Collection
    {
        return DoctorProfile::query()
            ->with([
                'staff.user',
                'staff.department.statusOption.category',
                'staff.employmentStatusOption.category',
            ])
            ->whereHas('staff', function ($query) use ($departmentId) {
                $query->where('department_id', $departmentId)
                    ->whereHas('employmentStatusOption.category', fn ($statusCategory) => $statusCategory->where('key', 'status'))
                    ->whereHas('employmentStatusOption', fn ($status) => $status
                        ->where('key', 'active')
                        ->where('is_active', true))
                    ->where(function ($staff) {
                        $staff->whereNull('user_id')
                            ->orWhereHas('user', fn ($user) => $user->where('is_active', true));
                    });
            })
            ->orderBy('id')
            ->get();
    }

    public function searchPatients(string $search): mixed
    {
        $query = Patient::query()->with(['genderOption', 'residentialAddress']);

        if ($search !== '') {
            $query->where(function ($patientQuery) use ($search) {
                $patientQuery->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('patient_code', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        return $query->latest('id')->paginate(10)->withQueryString();
    }

    public function findPatient(int $patientId): Patient
    {
        return Patient::query()
            ->with(['genderOption', 'residentialAddress'])
            ->findOrFail($patientId);
    }

    public function findDepartment(int $departmentId): Department
    {
        return Department::query()
            ->with('statusOption.category')
            ->whereKey($departmentId)
            ->whereHas('statusOption.category', fn ($query) => $query->where('key', 'status'))
            ->whereHas('statusOption', fn ($query) => $query
                ->where('key', 'active')
                ->where('is_active', true))
            ->firstOrFail();
    }

    public function findDoctorForDepartment(int $doctorId, int $departmentId): DoctorProfile
    {
        return DoctorProfile::query()
            ->with(['staff.user', 'staff.department.statusOption.category', 'staff.employmentStatusOption.category'])
            ->whereKey($doctorId)
            ->whereHas('staff', fn ($staff) => $staff->where('department_id', $departmentId))
            ->firstOrFail();
    }

    public function genderOptions(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'gender'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function addresses(): Collection
    {
        return Address::query()->latest('id')->get();
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function recentAppointments(int $limit = 10): Collection
    {
        return Appointment::query()
            ->with([
                'patient:id,patient_code,full_name,phone,email',
                'doctorProfile:id,staff_id,license_number',
                'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
                'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
                'doctorProfile.staff.department:id,name',
                'statusOption:id,key,value,label,is_active',
                'creator:id,first_name,middle_name,last_name,email',
            ])
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function paginatedAppointments(array $filters = []): mixed
    {
        if (($filters['status'] ?? '') === 'rejected') {
            return $this->paginatedRejectedRecords($filters);
        }

        $query = Appointment::query()->with([
            'patient:id,patient_code,full_name,phone,email',
            'doctorProfile:id,staff_id,license_number',
            'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
            'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
            'doctorProfile.staff.department:id,name',
            'statusOption:id,key,value,label,is_active',
            'visit:id,appointment_id,checked_in_at',
            'visit.consultation:id,patient_visit_id',
            'creator:id,first_name,middle_name,last_name,email',
        ]);

        $this->applyAppointmentFilters($query, $filters);

        return $query
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->paginate(10)
            ->withQueryString();
    }

    public function appointmentSummaryCounts(array $filters = []): array
    {
        $query = Appointment::query();
        $this->applyAppointmentFilters($query, $filters);

        $counts = $query
            ->leftJoin('master_data_items as appointment_status', 'appointment_status.id', '=', 'appointments.status_option_id')
            ->selectRaw('COUNT(appointments.id) as total_matching')
            ->selectRaw("COALESCE(SUM(CASE WHEN appointment_status.key = 'pending' THEN 1 ELSE 0 END), 0) as pending")
            ->selectRaw("COALESCE(SUM(CASE WHEN appointment_status.key = 'confirmed' THEN 1 ELSE 0 END), 0) as confirmed")
            ->selectRaw("COALESCE(SUM(CASE WHEN appointment_status.key = 'completed' THEN 1 ELSE 0 END), 0) as completed")
            ->selectRaw("COALESCE(SUM(CASE WHEN appointment_status.key IN ('rejected', 'cancelled', 'no_show', 'expired') THEN 1 ELSE 0 END), 0) as closed")
            ->first();
        $rejectedGuestCount = ($filters['status'] ?? '') === 'rejected'
            ? $this->rejectedGuestRequests($filters)->count()
            : 0;

        return [
            'total_matching' => (int) $counts->total_matching + $rejectedGuestCount,
            'pending' => (int) $counts->pending,
            'confirmed' => (int) $counts->confirmed,
            'completed' => (int) $counts->completed,
            'closed' => (int) $counts->closed + $rejectedGuestCount,
        ];
    }

    private function paginatedRejectedRecords(array $filters): mixed
    {
        $appointmentQuery = Appointment::query()
            ->selectRaw("'appointment' as record_type")
            ->addSelect('appointments.id as record_id', 'appointments.appointment_date', 'appointments.start_time');
        $this->applyAppointmentFilters($appointmentQuery, $filters);

        $union = $appointmentQuery->toBase()->unionAll($this->rejectedGuestRequests($filters)->toBase());
        $paginator = DB::query()
            ->fromSub($union, 'rejected_records')
            ->select(['record_type', 'record_id', 'appointment_date', 'start_time'])
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->orderBy('record_type')
            ->orderByDesc('record_id')
            ->paginate(10)
            ->withQueryString();

        $pageRows = $paginator->getCollection();
        $appointmentIds = $pageRows->where('record_type', 'appointment')->pluck('record_id');
        $guestRequestIds = $pageRows->where('record_type', 'guest')->pluck('record_id');

        $appointments = Appointment::query()->with([
            'patient:id,patient_code,full_name,phone,email',
            'doctorProfile:id,staff_id,license_number',
            'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
            'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
            'doctorProfile.staff.department:id,name',
            'statusOption:id,key,value,label,is_active',
            'creator:id,first_name,middle_name,last_name,email',
        ])->whereIn('id', $appointmentIds)->get()->keyBy('id');

        $guestRequests = GuestAppointmentPendingBooking::query()
            ->with(['doctorProfile:id,staff_id,license_number', 'doctorProfile.staff:id,user_id,full_name,employee_code,department_id', 'doctorProfile.staff.user:id,first_name,middle_name,last_name,email', 'doctorProfile.staff.department:id,name'])
            ->whereIn('id', $guestRequestIds)
            ->get()
            ->keyBy('id');

        $paginator->setCollection($pageRows->map(function ($row) use ($appointments, $guestRequests) {
            if ($row->record_type === 'appointment') {
                $appointment = $appointments->get($row->record_id);
                if ($appointment !== null) {
                    $appointment->listing_type = 'patient';
                }

                return $appointment;
            }

            $guestRequest = $guestRequests->get($row->record_id);
            if ($guestRequest !== null) {
                $guestRequest->listing_type = 'guest';
            }

            return $guestRequest;
        })->filter()->values());

        return $paginator;
    }

    private function rejectedGuestRequests(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $query = GuestAppointmentPendingBooking::query()
            ->selectRaw("'guest' as record_type")
            ->addSelect(
                'guest_appointment_pending_bookings.id as record_id',
                'guest_appointment_pending_bookings.appointment_date',
                'guest_appointment_pending_bookings.start_time',
            )
            ->where('review_status', GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED);

        if (array_key_exists('doctor_profile_id', $filters) && $filters['doctor_profile_id'] !== null) {
            $query->where('doctor_profile_id', (int) $filters['doctor_profile_id']);
        }

        if (($filters['search'] ?? '') !== '') {
            $search = trim((string) $filters['search']);
            $query->where(function ($guestQuery) use ($search): void {
                $guestQuery->where('submitted_full_name', 'like', '%'.$search.'%')
                    ->orWhere('reason', 'like', '%'.$search.'%')
                    ->orWhereHas('doctorProfile.staff', fn ($staff) => $staff
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('middle_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%')));
            });
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateFrom !== '' && $dateTo === '') {
            $query->whereDate('appointment_date', $dateFrom);
        } elseif ($dateTo !== '' && $dateFrom === '') {
            $query->whereDate('appointment_date', $dateTo);
        } elseif ($dateFrom !== '' && $dateTo !== '') {
            $query->whereDate('appointment_date', '>=', $dateFrom)
                ->whereDate('appointment_date', '<=', $dateTo);
        }

        return $query;
    }

    private function applyAppointmentFilters(Builder $query, array $filters): void
    {

        if (array_key_exists('doctor_profile_id', $filters) && $filters['doctor_profile_id'] !== null) {
            $query->where('doctor_profile_id', (int) $filters['doctor_profile_id']);
        }

        if (($filters['search'] ?? '') !== '') {
            $search = trim((string) $filters['search']);
            $query->where(function ($appointmentQuery) use ($search) {
                $appointmentQuery->where('appointment_code', 'like', '%'.$search.'%')
                    ->orWhere('reason', 'like', '%'.$search.'%')
                    ->orWhereHas('patient', fn ($patient) => $patient
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('patient_code', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'))
                    ->orWhereHas('doctorProfile.staff', fn ($staff) => $staff
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('middle_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%')));
            });
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));

        if ($dateFrom !== '' && $dateTo === '') {
            $query->whereDate('appointment_date', $dateFrom);
        } elseif ($dateTo !== '' && $dateFrom === '') {
            $query->whereDate('appointment_date', $dateTo);
        } elseif ($dateFrom !== '' && $dateTo !== '') {
            $query->whereDate('appointment_date', '>=', $dateFrom)
                ->whereDate('appointment_date', '<=', $dateTo);
        }

        if (($filters['status'] ?? '') !== '') {
            $query->whereHas('statusOption', fn ($status) => $status
                ->where('key', (string) $filters['status']));
        }
    }

    public function appointmentStatuses(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'appointment-status'))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'key', 'value', 'label', 'is_active']);
    }

    public function lockAppointmentForStatusTransition(int $appointmentId): ?Appointment
    {
        return Appointment::query()
            ->with('statusOption')
            ->whereKey($appointmentId)
            ->lockForUpdate()
            ->first();
    }

    public function updateAppointmentStatus(Appointment $appointment, array $attributes): Appointment
    {
        $appointment->update($attributes);

        return $appointment->refresh()->load('statusOption');
    }

    public function createStatusHistory(array $attributes): AppointmentStatusHistory
    {
        return AppointmentStatusHistory::create($attributes);
    }

    public function findAppointmentDetails(int $appointmentId): ?Appointment
    {
        return Appointment::query()
            ->with([
                'patient.genderOption',
                'patient.residentialAddress',
                'doctorProfile.staff.user',
                'doctorProfile.staff.department.statusOption',
                'doctorProfile.staff.department',
                'doctorProfile.staff.employmentStatusOption',
                'statusOption',
                'visit' => fn ($query) => $query->with([
                    'patient',
                    'statusOption',
                    'consultation',
                ]),
                'creator',
                'confirmedBy',
                'cancelledBy',
                'rejectedBy',
                'completedBy',
                'noShowBy',
                'statusHistories' => fn ($query) => $query
                    ->with(['fromStatusOption', 'toStatusOption', 'changedBy'])
                    ->orderBy('changed_at')
                    ->orderBy('id'),
            ])
            ->find($appointmentId);
    }

    public function doctorAppointmentSummaryOnDate(int $doctorProfileId, string $appointmentDate): array
    {
        $baseQuery = Appointment::query()
            ->where('doctor_profile_id', $doctorProfileId)
            ->whereDate('appointment_date', $appointmentDate);

        $statusCounts = (clone $baseQuery)
            ->join('master_data_items as appointment_status', 'appointment_status.id', '=', 'appointments.status_option_id')
            ->selectRaw('appointment_status.key as status_key, COUNT(*) as total')
            ->groupBy('appointment_status.key')
            ->pluck('total', 'status_key')
            ->map(fn ($total) => (int) $total)
            ->all();

        return [
            'total' => (clone $baseQuery)->count(),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'confirmed' => (int) ($statusCounts['confirmed'] ?? 0),
            'completed' => (int) ($statusCounts['completed'] ?? 0),
            'cancelled' => (int) ($statusCounts['cancelled'] ?? 0),
            'no_show' => (int) ($statusCounts['no_show'] ?? 0),
            'expired' => (int) ($statusCounts['expired'] ?? 0),
        ];
    }

    public function doctorUpcomingAppointments(int $doctorProfileId, string $fromDate, int $limit = 5): Collection
    {
        return Appointment::query()
            ->with([
                'patient:id,patient_code,full_name,phone,email',
                'doctorProfile:id,staff_id,license_number',
                'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
                'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
                'statusOption:id,key,value,label,is_active',
            ])
            ->where('doctor_profile_id', $doctorProfileId)
            ->whereDate('appointment_date', '>', $fromDate)
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->limit($limit)
            ->get();
    }
}
