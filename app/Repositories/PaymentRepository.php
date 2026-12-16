<?php

namespace App\Repositories;

use App\Contracts\PaymentInterface;
use App\Models\Invoice;
use App\Models\MasterDataItem;
use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PaymentRepository extends BaseRepository implements PaymentInterface
{
    public function __construct()
    {
        parent::__construct('Payment');
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function paginatedPayments(array $filters = []): LengthAwarePaginator
    {
        $query = Payment::query()->with([
            'invoice:id,invoice_code,patient_id,total_amount,status_option_id',
            'invoice.patient:id,patient_code,full_name',
            'paymentMethodOption:id,key,label',
            'statusOption:id,key,label',
            'receiver:id,first_name,last_name',
            'verifier:id,first_name,last_name',
        ]);

        if (! empty($filters['status'])) {
            $query->whereHas('statusOption', fn ($status) => $status->where('key', $filters['status']));
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(fn ($payments) => $payments
                ->where('payment_code', 'like', '%'.$search.'%')
                ->orWhere('transaction_reference', 'like', '%'.$search.'%')
                ->orWhereHas('invoice', fn ($invoice) => $invoice
                    ->where('invoice_code', 'like', '%'.$search.'%')
                    ->orWhereHas('patient', fn ($patient) => $patient
                        ->where('full_name', 'like', '%'.$search.'%')
                        ->orWhere('patient_code', 'like', '%'.$search.'%'))));
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function payableInvoices(): Collection
    {
        return Invoice::query()->with(['patient:id,patient_code,full_name', 'statusOption:id,key,label'])
            ->whereHas('statusOption', fn ($status) => $status->where('key', 'unpaid'))
            ->whereDoesntHave('payments', fn ($payment) => $payment->whereHas('statusOption', fn ($status) => $status->where('key', 'pending')))
            ->orderByDesc('invoice_date')->get();
    }

    public function paymentMethods(): Collection
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($category) => $category->where('key', 'payment-method'))
            ->where('is_active', true)->whereIn('key', ['cash', 'card', 'mobile-wallet', 'bank-transfer'])
            ->orderBy('sort_order')->get();
    }

    public function lockInvoice(int $invoiceId): ?Invoice
    {
        return Invoice::query()->whereKey($invoiceId)->lockForUpdate()->first();
    }

    public function lockPayment(int $paymentId): ?Payment
    {
        return Payment::query()->whereKey($paymentId)->lockForUpdate()->first();
    }

    public function hasPendingPayment(int $invoiceId): bool
    {
        return Payment::query()->where('invoice_id', $invoiceId)
            ->whereHas('statusOption', fn ($status) => $status->where('key', 'pending'))->exists();
    }

    public function hasSuccessfulPayment(int $invoiceId): bool
    {
        return Payment::query()->where(function ($payments) use ($invoiceId): void {
            $payments->where('successful_invoice_id', $invoiceId)
                ->orWhere(function ($legacy) use ($invoiceId): void {
                    $legacy->where('invoice_id', $invoiceId)
                        ->whereNull('status_option_id');
                });
        })->exists();
    }

    public function transactionReferenceExists(string $reference): bool
    {
        return Payment::query()->where('transaction_reference', $reference)->exists();
    }

    public function createPayment(array $attributes): Payment
    {
        return Payment::query()->create($attributes)->load([
            'invoice.patient', 'paymentMethodOption', 'statusOption', 'receiver', 'verifier',
        ]);
    }

    public function updateInvoice(Invoice $invoice, array $attributes): Invoice
    {
        $invoice->fill($attributes)->save();
        return $invoice->refresh()->load('statusOption');
    }

    public function updatePayment(Payment $payment, array $attributes): Payment
    {
        $payment->fill($attributes)->save();
        return $payment->refresh()->load(['invoice', 'statusOption', 'verifier']);
    }
}
