<?php

namespace App\Http\Controllers\Web;

use App\Contracts\GuestAppointmentInterface;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\DoctorDashboard;
use App\Services\AccountantDashboard;
use App\Services\PatientQueues;
use App\Services\ReceptionistDashboard;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class DashboardController
{
    public function __construct(
        private readonly DoctorDashboard $doctorDashboard,
        private readonly ReceptionistDashboard $receptionistDashboard,
        private readonly PatientQueues $patientQueues,
        private readonly AccountantDashboard $accountantDashboard,
        private readonly GuestAppointmentInterface $guestAppointments,
    ) {
    }

    public function __invoke(): View|RedirectResponse
    {
        $user = request()->user();
        $activeRole = request()->attributes->get('activeRole');

        // Keep the existing role-based dashboard redirect.
        if (request()->routeIs('dashboard')) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        // Doctors only ever see their own workload, never the hospital-wide overview.
        if ($this->isDoctorRole($activeRole)) {
            return $this->renderDoctorDashboard($user, $activeRole);
        }

        // Receptionists get a dedicated front-desk operational dashboard.
        if ($this->isReceptionistRole($activeRole)) {
            return $this->renderReceptionistDashboard($user, $activeRole);
        }


        if ($this->isAccountantRole($activeRole)) {
            return $this->renderAccountantDashboard($user, $activeRole);
        }

        $isSuperAdmin = AdminDashboardAccess::isSuperAdmin($user);

        $stats = [];
        $recentUsers = collect();
        $recentPatients = collect();
        $expiringMedicines = collect();
        $appointmentTrend = collect();
        $upcomingAppointments = collect();
        $pendingGuestBookings = collect();

        $canManageUsers = $user->can('users.view')
            || $user->can('users.create')
            || $user->can('manage users');

        $canViewPatients = $user->can('patients.view');
        $canViewDoctors = $user->can('doctors.manage');
        $canViewStaff = $user->can('staff.view');
        $canViewDepartments = $user->can('departments.manage');
        $canViewAppointments = $user->can('appointments.view');

        $canViewPharmacy = false;

        // Super Admin gets system-level information only.
        if ($isSuperAdmin) {
            $stats[] = [
                'label' => 'Total Users',
                'value' => User::query()->count(),
                'icon' => 'users-round',
                'tone' => 'indigo',
            ];

            $stats[] = [
                'label' => 'System Roles',
                'value' => Role::query()->where('guard_name', 'web')->count(),
                'icon' => 'shield',
                'tone' => 'amber',
            ];

            $stats[] = [
                'label' => 'System Permissions',
                'value' => Permission::query()->where('guard_name', 'web')->count(),
                'icon' => 'key-round',
                'tone' => 'violet',
            ];

            $recentUsers = User::query()
                ->latest()
                ->limit(6)
                ->get([
                    'id',
                    'first_name',
                    'middle_name',
                    'last_name',
                    'email',
                    'created_at',
                ]);
        } else {
            // Hospital overview.
            if ($canViewPatients) {
                $stats[] = [
                    'label' => 'Total Patients',
                    'value' => DB::table('patients')->count(),
                    'icon' => 'users-round',
                    'tone' => 'indigo',
                ];

                $recentPatients = DB::table('patients')
                    ->latest('created_at')
                    ->limit(6)
                    ->get([
                        'id',
                        'patient_code',
                        'full_name',
                        'created_at',
                    ]);
            }

            if ($canViewDoctors) {
                $stats[] = [
                    'label' => 'Total Doctors',
                    'value' => DB::table('doctor_profiles')->count(),
                    'icon' => 'stethoscope',
                    'tone' => 'emerald',
                ];
            }

            if ($canViewStaff) {
                $stats[] = [
                    'label' => 'Total Staff',
                    'value' => DB::table('staff')->count(),
                    'icon' => 'users',
                    'tone' => 'violet',
                ];
            }

            if ($canViewDepartments) {
                $stats[] = [
                    'label' => 'Departments',
                    'value' => DB::table('departments')->count(),
                    'icon' => 'building-2',
                    'tone' => 'amber',
                ];
            }

            // Appointment overview.
            if ($canViewAppointments) {
                $today = now()->toDateString();

                $nextSevenDays = now()
                    ->copy()
                    ->startOfDay()
                    ->addDays(6)
                    ->toDateString();

                // Today's appointments.
                $todayCount = DB::table('appointments')
                    ->whereDate('appointment_date', $today)
                    ->count();

                // Future appointments after today.
                $upcomingCount = DB::table('appointments')
                    ->whereDate('appointment_date', '>', $today)
                    ->count();

                $stats[] = [
                    'label' => "Today's Appointments",
                    'value' => $todayCount,
                    'icon' => 'calendar-check',
                    'tone' => 'indigo',
                ];

                $stats[] = [
                    'label' => 'Upcoming Appointments',
                    'value' => $upcomingCount,
                    'icon' => 'calendar-days',
                    'tone' => 'emerald',
                ];

                // Count appointments for each day in the next 7 days.
                $dailyCounts = DB::table('appointments')
                    ->selectRaw('DATE(appointment_date) as appointment_day, COUNT(*) as total')
                    ->whereBetween('appointment_date', [$today, $nextSevenDays])
                    ->groupBy('appointment_day')
                    ->pluck('total', 'appointment_day');

                // Always create 7 days, including days with zero appointments.
                for ($i = 0; $i < 7; $i++) {
                    $date = now()
                        ->copy()
                        ->startOfDay()
                        ->addDays($i);

                    $dateKey = $date->toDateString();

                    $appointmentTrend->push((object) [
                        'date' => $dateKey,
                        'label' => $date->format('D'),
                        'total' => (int) ($dailyCounts[$dateKey] ?? 0),
                    ]);
                }

                // Upcoming appointment list.
                $upcomingAppointments = DB::table('appointments')
                    ->join('patients', 'patients.id', '=', 'appointments.patient_id')
                    ->leftJoin(
                        'doctor_profiles',
                        'doctor_profiles.id',
                        '=',
                        'appointments.doctor_profile_id'
                    )
                    ->leftJoin(
                        'staff',
                        'staff.id',
                        '=',
                        'doctor_profiles.staff_id'
                    )
                    ->leftJoin(
                        'users as doctor_users',
                        'doctor_users.id',
                        '=',
                        'staff.user_id'
                    )
                    ->leftJoin(
                        'master_data_items as appointment_status',
                        'appointment_status.id',
                        '=',
                        'appointments.status_option_id'
                    )
                    ->whereDate('appointments.appointment_date', '>=', $today)
                    ->orderBy('appointments.appointment_date')
                    ->orderBy('appointments.start_time')
                    ->limit(5)
                    ->get([
                        'appointments.appointment_code',
                        'appointments.appointment_date',
                        'appointments.start_time',
                        'appointments.end_time',
                        'patients.full_name as patient_name',
                        'doctor_users.first_name as doctor_first_name',
                        'doctor_users.middle_name as doctor_middle_name',
                        'doctor_users.last_name as doctor_last_name',
                        DB::raw(
                            "COALESCE(
                                appointment_status.label,
                                appointment_status.value,
                                'Not specified'
                            ) as status_label"
                        ),
                    ]);

                // Use the same eligibility filters as the staff review queue.
                // Guest requests remain pending records until staff confirms them.
                $isHospitalAdmin = $activeRole instanceof Role
                    && Str::lower((string) $activeRole->name) === 'hospital admin';
                if ($isHospitalAdmin) {
                    $guestQueue = $this->guestAppointments->paginatedPendingRequests();
                    $pendingGuestBookings = $guestQueue->getCollection()->take(5)->map(function ($pending) {
                        $doctorStaff = $pending->doctorProfile?->staff;
                        $doctorName = $doctorStaff?->user
                            ? collect([$doctorStaff->user->first_name, $doctorStaff->user->middle_name, $doctorStaff->user->last_name])->filter()->implode(' ')
                            : $doctorStaff?->full_name;

                        return (object) [
                            'id' => $pending->id,
                            'patient_name' => $pending->submitted_full_name,
                            'patient_phone' => $this->decryptGuestContact($pending->submitted_phone_encrypted),
                            'patient_email' => $this->decryptGuestContact($pending->submitted_email_encrypted),
                            'doctor_name' => $doctorName ?: 'Not assigned',
                            'department_name' => $doctorStaff?->department?->name ?: 'Not specified',
                            'appointment_date' => $pending->appointment_date,
                            'start_time' => $pending->start_time,
                            'end_time' => $pending->end_time,
                            'otp_verified_at' => $pending->otp_verified_at,
                            'review_status' => $pending->review_status,
                            'match_status' => $pending->match_status,
                        ];
                    });
                }
            }

            // Pharmacy overview.
            // prescriptions.view is included for Hospital Admin oversight.
            $canViewPharmacy = $user->can('prescriptions.view')
                || $user->can('medicines.view')
                || $user->can('medicines.manage')
                || $user->can('manage medicines');

            if ($canViewPharmacy) {
                $today = now()->toDateString();
                $within30Days = now()->addDays(30)->toDateString();
                $within90Days = now()->addDays(90)->toDateString();

                $stats[] = [
                    'label' => 'Total Medicines',
                    'value' => DB::table('medicines')
                        ->where('is_active', true)
                        ->count(),
                    'icon' => 'pill',
                    'tone' => 'indigo',
                ];

                $stats[] = [
                    'label' => 'Low Stock Medicines',
                    'value' => DB::table('medicines as m')
                        ->where('m.is_active', true)
                        ->whereRaw(
                            'COALESCE((
                                SELECT SUM(mb.quantity_remaining)
                                FROM medicine_batches mb
                                WHERE mb.medicine_id = m.id
                                AND mb.expiry_date >= ?
                            ), 0) <= m.reorder_level',
                            [$today]
                        )
                        ->count(),
                    'icon' => 'package',
                    'tone' => 'amber',
                ];

                $stats[] = [
                    'label' => 'Expiring Within 30 Days',
                    'value' => DB::table('medicine_batches')
                        ->whereDate('expiry_date', '>=', $today)
                        ->whereDate('expiry_date', '<=', $within30Days)
                        ->where('quantity_remaining', '>', 0)
                        ->count(),
                    'icon' => 'calendar-clock',
                    'tone' => 'amber',
                ];

                $stats[] = [
                    'label' => 'Expired Batches',
                    'value' => DB::table('medicine_batches')
                        ->whereDate('expiry_date', '<', $today)
                        ->where('quantity_remaining', '>', 0)
                        ->count(),
                    'icon' => 'alert-triangle',
                    'tone' => 'rose',
                ];

                // Show batches expiring within 90 days.
                $expiringMedicines = DB::table('medicine_batches as batches')
                    ->join('medicines', 'medicines.id', '=', 'batches.medicine_id')
                    ->where('batches.quantity_remaining', '>', 0)
                    ->whereDate('batches.expiry_date', '>=', $today)
                    ->whereDate('batches.expiry_date', '<=', $within90Days)
                    ->orderBy('batches.expiry_date')
                    ->limit(8)
                    ->get([
                        'medicines.medicine_name',
                        'medicines.medicine_code',
                        'batches.batch_number',
                        'batches.expiry_date',
                        'batches.quantity_remaining',
                        'medicines.unit_of_measure',
                    ]);
            }
        }

        return view('dashboard', [
            'stats' => $stats,
            'activeRole' => $activeRole,
            'isSuperAdmin' => $isSuperAdmin,
            'canManageUsers' => $canManageUsers,
            'canViewPatients' => $canViewPatients,
            'canViewAppointments' => $canViewAppointments,
            'canViewPharmacy' => $canViewPharmacy,
            'recentUsers' => $recentUsers,
            'recentPatients' => $recentPatients,
            'expiringMedicines' => $expiringMedicines,
            'appointmentTrend' => $appointmentTrend,
            'upcomingAppointments' => $upcomingAppointments,
            'pendingGuestBookings' => $pendingGuestBookings,
        ]);
    }

    private function decryptGuestContact(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function isDoctorRole(mixed $activeRole): bool
    {
        return $activeRole instanceof Role
            && Str::lower((string) $activeRole->name) === 'doctor';
    }

    private function isReceptionistRole(mixed $activeRole): bool
    {
        return $activeRole instanceof Role
            && Str::lower((string) $activeRole->name) === 'receptionist';
    }

    private function isAccountantRole(mixed $activeRole): bool
    {
        return $activeRole instanceof Role
            && Str::lower((string) $activeRole->name) === 'accountant';
    }

    private function renderAccountantDashboard(User $user, Role $activeRole): View
    {
        $canViewInvoices = $user->can('invoices.view');
        $canViewPayments = $user->can('payments.view');
        $canViewReports = $user->can('reports.view');
        abort_unless($canViewInvoices || $canViewPayments, 403);

        return view('dashboard.accountant', [
            'activeRole' => $activeRole,
            'canViewInvoices' => $canViewInvoices,
            'canViewPayments' => $canViewPayments,
            'canViewReports' => $canViewReports,
            ...$this->accountantDashboard->getDashboardData(
                $canViewInvoices,
                $canViewPayments,
            ),
        ]);
    }

    private function renderReceptionistDashboard(User $user, Role $activeRole): View
    {
        $receptionistData = $this->receptionistDashboard->getDashboardData($user);
        $permissions = $receptionistData['permissions'] ?? [];
        $appointmentSummary = $receptionistData['todayAppointmentSummary'] ?? [];

        $stats = [];

        if ($permissions['appointments_view'] ?? false) {
            $stats[] = [
                'label' => "Today's Appointments",
                'value' => (int) ($appointmentSummary['total'] ?? 0),
                'icon' => 'calendar-check',
                'tone' => 'indigo',
            ];

            $stats[] = [
                'label' => 'Awaiting Check-In',
                'value' => (int) ($receptionistData['awaitingCheckInCount'] ?? 0),
                'icon' => 'clock-3',
                'tone' => 'amber',
            ];

            $stats[] = [
                'label' => 'Checked In',
                'value' => (int) ($receptionistData['checkedInCount'] ?? 0),
                'icon' => 'check-circle',
                'tone' => 'emerald',
            ];

            $stats[] = [
                'label' => 'Pending Guest Bookings',
                'value' => (int) ($receptionistData['pendingGuestBookingCount'] ?? 0),
                'icon' => 'mail',
                'tone' => 'rose',
            ];
        }

        if ($permissions['visits_view'] ?? false) {
            $stats[] = [
                'label' => 'Waiting Patients',
                'value' => (int) ($receptionistData['waitingCount'] ?? 0),
                'icon' => 'users-round',
                'tone' => 'amber',
            ];

            $stats[] = [
                'label' => 'In Consultation',
                'value' => (int) ($receptionistData['inConsultationCount'] ?? 0),
                'icon' => 'stethoscope',
                'tone' => 'indigo',
            ];
        }

        if ($permissions['patients_view'] ?? false) {
            $stats[] = [
                'label' => 'Total Patients',
                'value' => (int) ($receptionistData['totalPatients'] ?? 0),
                'icon' => 'contact-round',
                'tone' => 'emerald',
            ];
        }

        return view('dashboard', array_merge($receptionistData, [
            'receptionistDashboard' => $receptionistData,
            'stats' => $stats,
            'activeRole' => $activeRole,
            'isSuperAdmin' => false,
            'canManageUsers' => false,
            'canViewPatients' => (bool) ($permissions['patients_view'] ?? false),
            'canViewAppointments' => (bool) ($permissions['appointments_view'] ?? false),
            'canViewPharmacy' => false,
            'recentUsers' => collect(),
            'expiringMedicines' => collect(),
        ]));
    }

    private function renderDoctorDashboard(User $user, Role $activeRole): View
    {
        // The service resolves the doctor profile from the authenticated user
        // only; no doctor identifier is ever read from the request.
        $doctorData = $this->doctorDashboard->getDashboardData($user);
        $appointmentSummary = $doctorData['todayAppointmentSummary'] ?? [];

        return view('dashboard', array_merge($doctorData, [
            'doctorDashboard' => $doctorData,
            'stats' => [
                [
                    'label' => 'Waiting Patients',
                    'value' => (int) ($doctorData['waitingCount'] ?? 0),
                    'icon' => 'users-round',
                    'tone' => 'amber',
                ],
                [
                    'label' => 'In Consultation',
                    'value' => (int) ($doctorData['inConsultationCount'] ?? 0),
                    'icon' => 'stethoscope',
                    'tone' => 'indigo',
                ],
                [
                    'label' => 'Completed Today',
                    'value' => (int) ($doctorData['completedTodayCount'] ?? 0),
                    'icon' => 'calendar-check',
                    'tone' => 'emerald',
                ],
                [
                    'label' => "Today's Appointments",
                    'value' => (int) ($appointmentSummary['total'] ?? 0),
                    'icon' => 'calendar-days',
                    'tone' => 'violet',
                ],
            ],
            'activeRole' => $activeRole,
            'isSuperAdmin' => false,
            'canManageUsers' => false,
            'canViewPatients' => false,
            'canViewAppointments' => false,
            'canViewPharmacy' => false,
            'recentUsers' => collect(),
            'recentPatients' => collect(),
            'expiringMedicines' => collect(),
            'appointmentTrend' => collect(),
        ]));
    }
}
