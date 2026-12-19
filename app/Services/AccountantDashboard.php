<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Carbon;

class AccountantDashboard
{
    public function __construct(private readonly FinancialReports $financialReports)
    {
    }

    public function getDashboardData(bool $canViewInvoices, bool $canViewPayments): array
    {
        $data = [
            'totalInvoices' => null,
            'revenueThisMonth' => null,
            'recentPayments' => collect(),
            'recentInvoices' => collect(),
        ];

        if ($canViewInvoices) {
            $data['totalInvoices'] = Invoice::query()->count();
            $data['recentInvoices'] = Invoice::query()
                ->with(['patient:id,patient_code,full_name', 'statusOption:id,key,label'])
                ->latest('invoice_date')->latest('id')->limit(6)->get();
        }

        if ($canViewPayments) {
            $periodStart = Carbon::now()->startOfMonth();
            $periodEnd = Carbon::now();
            $data['revenueThisMonth'] = $this->financialReports->verifiedRevenueBetween(
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
                'cash',
            );
            $data['recentPayments'] = Payment::query()
                ->with([
                    'invoice:id,invoice_code,patient_id',
                    'invoice.patient:id,patient_code,full_name',
                    'paymentMethodOption:id,label,key',
                    'statusOption:id,label,key',
                ])
                ->latest('created_at')->latest('id')->limit(6)->get();
        }

        return $data;
    }
}
