<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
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
        };
    }

    private function normalizeFilters(array $filters): array
    {
        $today = Carbon::today();
        $report = $filters['report'] ?? 'cash-collection';
        $grouping = $filters['grouping'] ?? 'daily';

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

    private function cashCollectionReport(array $filters): array
    {
        $query = $this->successfulPaymentsQuery($filters['date_from'], $filters['date_to'], 'cash');
        $period = 'DATE(payments.paid_at)';
        $rows = (clone $query)
            ->selectRaw("{$period} as period, COUNT(payments.id) as payment_count, SUM(payments.amount) as revenue")
            ->groupBy('period')->orderBy('period')->get()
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
            ->groupBy('period')->orderBy('period')->get()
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

        $rows = (clone $query)->orderBy('invoice_date')->orderBy('id')->get()->map(fn (Invoice $invoice) => [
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
