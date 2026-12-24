<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Department;
use App\Models\DoctorProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class FinancialReports
{
    public function verifiedRevenueBetween(?string $dateFrom, ?string $dateTo, ?string $paymentMethod = null): float
    {
        return (float) $this->successfulPaymentsQuery($dateFrom, $dateTo, $paymentMethod)->sum('payments.amount');
    }

    public function generate(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);

        return match ($filters['report']) {
            'revenue' => $this->revenueReport($filters),
            'outstanding' => $this->outstandingReport($filters),
            'cash-collection' => $this->cashCollectionReport($filters),
            'doctor-fees' => $this->doctorFeeReport($filters),
        };
    }

    public function doctorFeeFilterOptions(): array
    {
        return [
            'doctors' => DoctorProfile::query()->with('staff:id,full_name,department_id')->orderBy('id')->get(['id', 'staff_id']),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function normalizeFilters(array $filters): array
    {
        $today = Carbon::today();
        $report = $filters['report'] ?? 'cash-collection';
        $grouping = $filters['grouping'] ?? 'daily';

        if ($report === 'doctor-fees') {
            $grouping = in_array($grouping, ['daily', 'monthly', 'yearly', 'custom'], true) ? $grouping : 'daily';
            $timezone = 'Asia/Yangon';
            $today = Carbon::now($timezone);
            $period = $filters['period'] ?? null;
            if (! $period && filled($filters['date_from'] ?? null) && $grouping !== 'custom') {
                $dateAnchor = Carbon::parse($filters['date_from'], $timezone);
                $period = match ($grouping) {
                    'monthly' => $dateAnchor->format('Y-m'),
                    'yearly' => $dateAnchor->format('Y'),
                    default => $dateAnchor->toDateString(),
                };
            }

            if ($grouping === 'daily') {
                $day = $period ? Carbon::createFromFormat('Y-m-d', $period, $timezone) : $today;
                $from = $day->copy()->startOfDay();
                $to = $day->copy()->endOfDay();
            } elseif ($grouping === 'monthly') {
                $month = $period ? Carbon::createFromFormat('Y-m', $period, $timezone) : $today;
                $from = $month->copy()->startOfMonth();
                $to = $month->copy()->endOfMonth();
            } elseif ($grouping === 'yearly') {
                $year = $period ? (int) $period : (int) $today->year;
                $from = Carbon::create($year, 1, 1, 0, 0, 0, $timezone)->startOfYear();
                $to = $from->copy()->endOfYear();
            } else {
                $from = Carbon::createFromFormat('Y-m-d', $filters['date_from'], $timezone)->startOfDay();
                $to = Carbon::createFromFormat('Y-m-d', $filters['date_to'], $timezone)->endOfDay();
            }

            return [
                'report' => $report,
                'grouping' => $grouping,
                'period' => $period,
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
                'doctor_id' => $filters['doctor_id'] ?? null,
                'department_id' => $filters['department_id'] ?? null,
                'payment_method' => null,
            ];
        }

        if ($report === 'outstanding') {
            $defaultFrom = null;
            $defaultTo = null;
        } elseif ($report === 'revenue') {
            $period = match ($grouping) {
                'monthly' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
                'yearly' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
                default => [$today->copy(), $today->copy()],
            };
            $defaultFrom = $period[0]->toDateString();
            $defaultTo = $period[1]->toDateString();
        } else {
            $defaultFrom = $today->copy()->startOfMonth()->toDateString();
            $defaultTo = $today->toDateString();
        }

        return [
            'report' => $report,
            'grouping' => $grouping,
            'date_from' => $filters['date_from'] ?? $defaultFrom,
            'date_to' => $filters['date_to'] ?? $defaultTo,
            'payment_method' => $filters['payment_method'] ?? null,
        ];
    }

    private function doctorFeeReport(array $filters): array
    {
        $from = Carbon::parse($filters['date_from'], 'Asia/Yangon')->startOfDay()->format('Y-m-d H:i:s');
        $to = Carbon::parse($filters['date_to'], 'Asia/Yangon')->endOfDay()->format('Y-m-d H:i:s');
        $query = $this->completedConsultationQuery($filters)
            ->whereBetween('consultations.consulted_at', [$from, $to]);

        $feeExpression = 'COALESCE(consultations.consultation_fee, consultation_invoice_items.unit_price)';
        $summary = (clone $query)
            ->selectRaw('COUNT(DISTINCT consultations.id) as consultation_count, COALESCE(SUM('.$feeExpression.'), 0) as total_fees, SUM(CASE WHEN '.$feeExpression.' IS NULL THEN 1 ELSE 0 END) as fee_unavailable_count')
            ->first();
        $doctors = (clone $query)
            ->selectRaw('doctor_profiles.id as doctor_id, staff.full_name as doctor_name, departments.name as department_name, COUNT(DISTINCT consultations.id) as consultation_count, COALESCE(SUM('.$feeExpression.'), 0) as total_fees')
            ->groupBy('doctor_profiles.id', 'staff.full_name', 'departments.name')
            ->orderBy('staff.full_name')
            ->get()
            ->map(fn ($row) => [
                'doctor_id' => (int) $row->doctor_id,
                'doctor_name' => $row->doctor_name,
                'department_name' => $row->department_name,
                'consultation_count' => (int) $row->consultation_count,
                'total_fees' => (float) $row->total_fees,
            ])->all();

        $rows = (clone $query)
            ->selectRaw('consultations.id, patients.full_name as patient_name, patients.patient_code, patient_visits.visit_code, consultations.consulted_at as consultation_date, staff.full_name as doctor_name, departments.name as department_name, '.$feeExpression.' as fee')
            ->orderByDesc('consultations.consulted_at')
            ->orderByDesc('consultations.id')
            ->paginate(25)
            ->withQueryString();

        return [
            'report' => 'doctor-fees',
            'title' => 'Doctor Fee Report',
            'filters' => $filters,
            'summary' => [
                'consultation_count' => (int) ($summary->consultation_count ?? 0),
                'total_fees' => (float) ($summary->total_fees ?? 0),
                'fee_unavailable_count' => (int) ($summary->fee_unavailable_count ?? 0),
            ],
            'doctor_rows' => $doctors,
            'rows' => $rows,
            'columns' => ['Patient', 'Patient Code', 'Visit Code', 'Consultation Date', 'Fee'],
        ];
    }

    private function completedConsultationQuery(array $filters): \Illuminate\Database\Query\Builder
    {
        return DB::table('consultations')
            ->join('patient_visits', 'patient_visits.id', '=', 'consultations.patient_visit_id')
            ->join('patients', 'patients.id', '=', 'patient_visits.patient_id')
            ->join('doctor_profiles', 'doctor_profiles.id', '=', 'consultations.doctor_profile_id')
            ->join('staff', 'staff.id', '=', 'doctor_profiles.staff_id')
            ->leftJoin('departments', 'departments.id', '=', 'staff.department_id')
            ->leftJoin('invoice_items as consultation_invoice_items', 'consultation_invoice_items.consultation_id', '=', 'consultations.id')
            ->join('master_data_items as visit_statuses', 'visit_statuses.id', '=', 'patient_visits.status_option_id')
            ->join('master_data_categories as visit_status_categories', 'visit_status_categories.id', '=', 'visit_statuses.master_data_category_id')
            ->leftJoin('appointments', 'appointments.id', '=', 'patient_visits.appointment_id')
            ->leftJoin('master_data_items as appointment_statuses', 'appointment_statuses.id', '=', 'appointments.status_option_id')
            ->where('visit_status_categories.key', 'visit-status')
            ->where('visit_statuses.key', 'completed')
            ->whereNotNull('consultations.consulted_at')
            ->where(function ($query): void {
                $query->whereNull('appointments.id')
                    ->orWhereNull('appointment_statuses.key')
                    ->orWhereNotIn('appointment_statuses.key', ['cancelled', 'no_show']);
            })
            ->when($filters['doctor_id'] ?? null, fn ($query, $doctorId) => $query->where('consultations.doctor_profile_id', $doctorId))
            ->when($filters['department_id'] ?? null, fn ($query, $departmentId) => $query->where('staff.department_id', $departmentId));
    }

    private function cashCollectionReport(array $filters): array
    {
        $query = $this->successfulPaymentsQuery($filters['date_from'], $filters['date_to'], 'cash');
        $period = 'DATE(payments.paid_at)';
        $rows = (clone $query)
            ->selectRaw("{$period} as period, COUNT(payments.id) as payment_count, SUM(payments.amount) as revenue")
            ->groupBy('period')->orderByDesc('period')->get()
            ->map(fn ($row) => [
                'date' => $row->period,
                'payment_count' => (int) $row->payment_count,
                'cash_collected' => (float) $row->revenue,
            ])->all();

        return [
            'report' => $filters['report'],
            'title' => 'Daily Cash Collection Report',
            'filters' => $filters,
            'columns' => ['Date', 'Cash Payments', 'Cash Collected'],
            'rows' => $rows,
            'summary' => [
                'payment_count' => (int) (clone $query)->count('payments.id'),
                'cash_collected' => (float) (clone $query)->sum('payments.amount'),
            ],
        ];
    }

    private function revenueReport(array $filters): array
    {
        $query = $this->successfulPaymentsQuery($filters['date_from'], $filters['date_to'], $filters['payment_method']);
        $recognizedDate = "DATE(payments.paid_at)";
        $driver = Payment::query()->getConnection()->getDriverName();
        $periodExpression = match ($filters['grouping']) {
            'monthly' => $driver === 'sqlite' ? "strftime('%Y-%m', {$recognizedDate})" : "DATE_FORMAT({$recognizedDate}, '%Y-%m')",
            'yearly' => $driver === 'sqlite' ? "strftime('%Y', {$recognizedDate})" : "DATE_FORMAT({$recognizedDate}, '%Y')",
            default => $recognizedDate,
        };

        $rows = (clone $query)
            ->selectRaw("{$periodExpression} as period, COUNT(payments.id) as payment_count, SUM(payments.amount) as revenue")
            ->groupBy('period')->orderByDesc('period')->get()
            ->map(fn ($row) => [
                'period' => $row->period,
                'payment_count' => (int) $row->payment_count,
                'revenue' => (float) $row->revenue,
            ])->all();

        return [
            'report' => $filters['report'],
            'title' => ucfirst($filters['grouping']).' Revenue Report',
            'filters' => $filters,
            'columns' => ['Period', 'Successful Payments', 'Verified Revenue'],
            'rows' => $rows,
            'summary' => [
                'payment_count' => (int) (clone $query)->count('payments.id'),
                'revenue' => (float) (clone $query)->sum('payments.amount'),
            ],
        ];
    }

    private function outstandingReport(array $filters): array
    {
        $query = Invoice::query()
            ->with(['patient:id,patient_code,full_name', 'statusOption:id,key,label'])
            ->whereHas('statusOption', fn ($status) => $status->where('key', 'unpaid')
                ->whereHas('category', fn ($category) => $category->where('key', 'invoice-status')))
            ->where('due_amount', '>', 0);

        if ($filters['date_from']) {
            $query->whereDate('invoice_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to']) {
            $query->whereDate('invoice_date', '<=', $filters['date_to']);
        }

        $rows = (clone $query)->orderByDesc('invoice_date')->orderByDesc('id')->get()->map(fn (Invoice $invoice) => [
            'invoice_number' => $invoice->invoice_code,
            'invoice_date' => $invoice->invoice_date?->toDateString(),
            'patient_name' => $invoice->patient?->full_name,
            'patient_code' => $invoice->patient?->patient_code,
            'total_amount' => (float) $invoice->total_amount,
            'paid_amount' => (float) $invoice->paid_amount,
            'status' => $invoice->statusOption?->label,
        ])->all();

        return [
            'report' => $filters['report'],
            'title' => 'Unpaid Invoice Report',
            'filters' => $filters,
            'columns' => ['Invoice Number', 'Invoice Date', 'Patient Name', 'Patient Code', 'Total Amount', 'Paid Amount', 'Status'],
            'rows' => $rows,
            'summary' => [
                'invoice_count' => (int) (clone $query)->count(),
                'total_amount' => (float) (clone $query)->sum('total_amount'),
                'paid_amount' => (float) (clone $query)->sum('paid_amount'),
            ],
        ];
    }

    private function successfulPaymentsQuery(?string $dateFrom, ?string $dateTo, ?string $paymentMethod = null): Builder
    {
        $query = Payment::query()
            ->leftJoin('master_data_items as payment_methods', 'payment_methods.id', '=', 'payments.payment_method_option_id')
            ->whereNotNull('payments.successful_invoice_id')
            ->whereHas('paymentMethodOption', fn ($method) => $method
                ->whereHas('category', fn ($category) => $category->where('key', 'payment-method')))
            ->whereHas('statusOption', fn ($status) => $status
                ->where('key', 'paid')
                ->whereHas('category', fn ($category) => $category->where('key', 'payment-status')));

        if ($paymentMethod) {
            $query->where('payment_methods.key', $paymentMethod);
        }

        if ($dateFrom && $dateTo) {
            $query->whereDate('payments.paid_at', '>=', $dateFrom)
                ->whereDate('payments.paid_at', '<=', $dateTo);
        }

        return $query;
    }
}
