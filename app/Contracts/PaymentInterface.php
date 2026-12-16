<?php

namespace App\Contracts;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PaymentInterface extends BaseInterface
{
    public function transaction(callable $callback): mixed;

    public function paginatedPayments(array $filters = []): LengthAwarePaginator;

    public function payableInvoices(): Collection;

    public function paymentMethods(): Collection;

    public function lockInvoice(int $invoiceId): ?Invoice;

    public function lockPayment(int $paymentId): ?Payment;

    public function hasPendingPayment(int $invoiceId): bool;

    public function hasSuccessfulPayment(int $invoiceId): bool;

    public function transactionReferenceExists(string $reference): bool;

    public function createPayment(array $attributes): Payment;

    public function updateInvoice(Invoice $invoice, array $attributes): Invoice;

    public function updatePayment(Payment $payment, array $attributes): Payment;
}
