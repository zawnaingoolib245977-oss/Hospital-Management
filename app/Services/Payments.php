<?php

namespace App\Services;

use App\Contracts\PaymentInterface;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Payments extends Common
{
    public function __construct(
        protected PaymentInterface $payments,
        protected PaymentStatusResolver $paymentStatuses,
        protected InvoiceStatusResolver $invoiceStatuses,
    ) {
        parent::__construct($payments);
    }

    public function paginatedPayments(array $filters = [])
    {
        return $this->payments->paginatedPayments($filters);
    }

    public function payableInvoices()
    {
        return $this->payments->payableInvoices();
    }

    public function paymentMethods()
    {
        return $this->payments->paymentMethods();
    }

    public function createForInvoice(int $invoiceId, int $methodId, float $amount, ?string $reference, ?string $notes, User $actor): Payment
    {
        try {
            return $this->payments->transaction(function () use ($invoiceId, $methodId, $amount, $reference, $notes, $actor): Payment {
                $invoice = $this->payments->lockInvoice($invoiceId);
                if (! $invoice) {
                    throw ValidationException::withMessages(['invoice_id' => 'The invoice could not be found.']);
                }
                $method = $this->paymentMethods()->firstWhere('id', $methodId);
                if (! $method) {
                    throw ValidationException::withMessages(['payment_method_option_id' => 'Choose a supported payment method.']);
                }
                if ($invoice->statusOption()->value('key') !== 'unpaid' || (float) $invoice->paid_amount > 0) {
                    throw ValidationException::withMessages(['invoice_id' => 'Only unpaid invoices can receive a payment.']);
                }
                if ($this->payments->hasSuccessfulPayment($invoiceId)) {
                    throw ValidationException::withMessages(['invoice_id' => 'A successful payment is already recorded for this invoice.']);
                }
                if ($this->payments->hasPendingPayment($invoiceId)) {
                    throw ValidationException::withMessages(['invoice_id' => 'This invoice already has a bank transfer awaiting verification.']);
                }
                $amountCents = (int) round($amount * 100);
                $dueCents = (int) round((float) $invoice->due_amount * 100);
                if ($amountCents <= 0 || $amountCents !== $dueCents) {
                    throw ValidationException::withMessages(['amount' => 'Payment must equal the full outstanding invoice balance.']);
                }
                if ($method->key === 'bank-transfer' && blank($reference)) {
                    throw ValidationException::withMessages(['transaction_reference' => 'A bank transfer reference is required.']);
                }
                if ($reference && $this->payments->transactionReferenceExists($reference)) {
                    throw ValidationException::withMessages(['transaction_reference' => 'This transaction reference has already been recorded.']);
                }

                $pending = $method->key === 'bank-transfer';
                $payment = $this->payments->createPayment([
                    'payment_code' => $this->newPaymentCode(),
                    'invoice_id' => $invoice->getKey(),
                    'successful_invoice_id' => $pending ? null : $invoice->getKey(),
                    'pending_invoice_id' => $pending ? $invoice->getKey() : null,
                    'paid_at' => now(),
                    'amount' => $amountCents / 100,
                    'payment_method_option_id' => $method->getKey(),
                    'transaction_reference' => $reference,
                    'received_by' => $actor->getKey(),
                    'status_option_id' => $this->paymentStatuses->resolve($pending ? 'pending' : 'paid')->getKey(),
                    'verified_by' => $pending ? null : $actor->getKey(),
                    'verified_at' => $pending ? null : now(),
                    'verification_notes' => $pending ? null : 'Confirmed at payment entry.',
                    'notes' => $notes,
                ]);

                if ($pending) {
                    $this->payments->updateInvoice($invoice, [
                        'status_option_id' => $this->invoiceStatuses->resolve('pending_verification')->getKey(),
                    ]);
                } else {
                    $this->confirmInvoice($invoice, $amountCents);
                }

                return $payment;
            });
        } catch (QueryException $exception) {
            $message = strtolower($exception->getMessage());
            if (str_contains($message, 'transaction_reference') || str_contains($message, 'successful_invoice_id')) {
                throw ValidationException::withMessages(['transaction_reference' => 'The transaction reference or successful invoice payment already exists.']);
            }
            if (str_contains($message, 'pending_invoice_id')) {
                throw ValidationException::withMessages(['invoice_id' => 'This invoice already has a bank transfer awaiting verification.']);
            }
            throw $exception;
        }
    }

    public function verifyBankTransfer(int $paymentId, string $decision, ?string $notes, User $actor): Payment
    {
        return $this->payments->transaction(function () use ($paymentId, $decision, $notes, $actor): Payment {
            $payment = $this->payments->lockPayment($paymentId);
            if (! $payment) {
                throw ValidationException::withMessages(['payment' => 'The payment could not be found.']);
            }
            $invoice = $this->payments->lockInvoice((int) $payment->invoice_id);
            if (! $invoice || $payment->statusOption()->value('key') !== 'pending'
                || $payment->paymentMethodOption()->value('key') !== 'bank-transfer'
                || $invoice->statusOption()->value('key') !== 'pending_verification') {
                throw ValidationException::withMessages(['payment' => 'Only pending bank transfers can be verified.']);
            }

            $approved = $decision === 'approve';
            $updated = $this->payments->updatePayment($payment, [
                'status_option_id' => $this->paymentStatuses->resolve($approved ? 'paid' : 'failed')->getKey(),
                'successful_invoice_id' => $approved ? $invoice->getKey() : null,
                'pending_invoice_id' => null,
                'verified_by' => $actor->getKey(),
                'verified_at' => now(),
                'verification_notes' => $notes,
            ]);
            if ($approved) {
                $this->confirmInvoice($invoice, (int) round((float) $payment->amount * 100));
            } else {
                $this->payments->updateInvoice($invoice, [
                    'paid_amount' => 0,
                    'due_amount' => $invoice->total_amount,
                    'status_option_id' => $this->invoiceStatuses->unpaid()->getKey(),
                ]);
            }
            return $updated;
        });
    }

    private function confirmInvoice($invoice, int $amountCents): void
    {
        $dueCents = (int) round((float) $invoice->due_amount * 100);
        if ($amountCents !== $dueCents || (float) $invoice->paid_amount > 0) {
            throw ValidationException::withMessages(['payment' => 'This invoice is already paid or the payment amount no longer matches its balance.']);
        }
        $this->payments->updateInvoice($invoice, [
            'paid_amount' => $amountCents / 100,
            'due_amount' => 0,
            'status_option_id' => $this->invoiceStatuses->resolve('paid')->getKey(),
        ]);
    }

    private function newPaymentCode(): string
    {
        return 'PAY-'.Str::upper(Str::random(10));
    }
}
