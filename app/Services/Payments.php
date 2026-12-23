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

    public function createForInvoice(int $invoiceId, int $methodId, float $amount, ?string $notes, User $actor): Payment
    {
        try {
            $payment = $this->payments->transaction(function () use ($invoiceId, $methodId, $amount, $notes, $actor): Payment {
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
                    throw ValidationException::withMessages(['invoice_id' => 'This invoice has a legacy pending payment and requires review.']);
                }
                $amountCents = (int) round((float) $invoice->due_amount * 100);
                $submittedAmountCents = (int) round($amount * 100);
                if ($amountCents <= 0 || $submittedAmountCents !== $amountCents) {
                    throw ValidationException::withMessages(['amount' => 'Payment must equal the full outstanding invoice balance.']);
                }
                if ($method->key !== 'cash') {
                    throw ValidationException::withMessages(['payment_method_option_id' => 'Only cash payments are supported.']);
                }
                $payment = $this->payments->createPayment([
                    'payment_code' => $this->newPaymentCode(),
                    'invoice_id' => $invoice->getKey(),
                    'successful_invoice_id' => $invoice->getKey(),
                    'pending_invoice_id' => null,
                    'paid_at' => now(),
                    'amount' => $amountCents / 100,
                    'payment_method_option_id' => $method->getKey(),
                    'transaction_reference' => null,
                    'received_by' => $actor->getKey(),
                    'status_option_id' => $this->paymentStatuses->resolve('paid')->getKey(),
                    'verified_by' => null,
                    'verified_at' => null,
                    'verification_notes' => null,
                    'notes' => $notes,
                    'receipt_branding_snapshot' => app(WebsiteSettings::class)->receiptSnapshot(),
                ]);

                $this->confirmInvoice($invoice, $amountCents);

                return $payment;
            });

            try {
                $notifier = app(AccountantNotifications::class);
                $notifier->paymentReceived($payment);
            } catch (\Throwable $exception) {
                report($exception);
            }

            return $payment;
        } catch (QueryException $exception) {
            $message = strtolower($exception->getMessage());
            if (str_contains($message, 'successful_invoice_id')) {
                throw ValidationException::withMessages(['invoice_id' => 'A successful payment already exists for this invoice.']);
            }
            if (str_contains($message, 'pending_invoice_id')) {
                throw ValidationException::withMessages(['invoice_id' => 'This invoice has a legacy pending payment and requires review.']);
            }
            throw $exception;
        }
    }

    public function submitKPayForInvoice(
        int $invoiceId,
        int $methodId,
        float $amount,
        string $transactionReference,
        ?string $notes,
        User $actor,
    ): Payment {
        try {
            $payment = $this->payments->transaction(function () use ($invoiceId, $methodId, $amount, $transactionReference, $notes, $actor): Payment {
                $invoice = $this->payments->lockInvoice($invoiceId);
                if (! $invoice) {
                    throw ValidationException::withMessages(['invoice_id' => 'The invoice could not be found.']);
                }
                $method = $this->paymentMethods()->firstWhere('id', $methodId);
                if (! $method || $method->key !== 'kpay') {
                    throw ValidationException::withMessages(['payment_method_option_id' => 'Choose KPay to submit a payment for verification.']);
                }
                if ($invoice->statusOption()->value('key') !== 'unpaid' || (float) $invoice->paid_amount > 0) {
                    throw ValidationException::withMessages(['invoice_id' => 'Only unpaid invoices can receive a payment.']);
                }
                if ($this->payments->hasSuccessfulPayment($invoiceId)) {
                    throw ValidationException::withMessages(['invoice_id' => 'A successful payment is already recorded for this invoice.']);
                }
                if ($this->payments->hasPendingPayment($invoiceId)) {
                    throw ValidationException::withMessages(['invoice_id' => 'This invoice already has a payment awaiting verification.']);
                }
                $amountCents = (int) round((float) $invoice->due_amount * 100);
                $submittedAmountCents = (int) round($amount * 100);
                if ($amountCents <= 0 || $submittedAmountCents !== $amountCents) {
                    throw ValidationException::withMessages(['amount' => 'Payment must equal the full outstanding invoice balance.']);
                }
                if ($transactionReference === '') {
                    throw ValidationException::withMessages(['transaction_reference' => 'A KPay Transaction ID is required.']);
                }

                return $this->payments->createPayment([
                    'payment_code' => $this->newPaymentCode(),
                    'invoice_id' => $invoice->getKey(),
                    'successful_invoice_id' => null,
                    'pending_invoice_id' => $invoice->getKey(),
                    'paid_at' => now(),
                    'amount' => $amountCents / 100,
                    'payment_method_option_id' => $method->getKey(),
                    'transaction_reference' => $transactionReference,
                    'received_by' => $actor->getKey(),
                    'status_option_id' => $this->paymentStatuses->pending()->getKey(),
                    'verified_by' => null,
                    'verified_at' => null,
                    'verification_notes' => null,
                    'notes' => $notes,
                    'receipt_branding_snapshot' => null,
                ]);
            });

            try {
                app(AccountantNotifications::class)->paymentSubmittedForVerification($payment);
            } catch (\Throwable $exception) {
                report($exception);
            }

            return $payment;
        } catch (QueryException $exception) {
            $this->throwPaymentQueryValidationException($exception);
        }
    }

    public function verifyPayment(Payment $payment, User $verifier, ?string $verificationNotes = null): Payment
    {
        try {
            $verified = $this->payments->transaction(function () use ($payment, $verifier, $verificationNotes): Payment {
                $locked = $this->payments->lockPayment((int) $payment->getKey());
                if ($locked === null) {
                    throw ValidationException::withMessages(['payment' => 'The payment could not be found.']);
                }
                if ($locked->statusOption()->value('key') !== 'pending'
                    || $locked->paymentMethodOption()->value('key') !== 'kpay'
                    || $locked->pending_invoice_id === null) {
                    throw ValidationException::withMessages(['payment' => 'Only a pending KPay payment can be verified.']);
                }

                $invoice = $this->payments->lockInvoice((int) $locked->pending_invoice_id);
                if ($invoice === null || (int) $invoice->getKey() !== (int) $locked->invoice_id) {
                    throw ValidationException::withMessages(['payment' => 'The linked invoice could not be found.']);
                }
                if ($invoice->statusOption()->value('key') !== 'unpaid' || (float) $invoice->paid_amount > 0) {
                    throw ValidationException::withMessages(['invoice_id' => 'Only unpaid invoices can receive a payment.']);
                }
                if ($this->payments->hasSuccessfulPayment((int) $invoice->getKey())) {
                    throw ValidationException::withMessages(['invoice_id' => 'A successful payment is already recorded for this invoice.']);
                }
                if ($this->payments->hasPendingPayment((int) $invoice->getKey(), (int) $locked->getKey())) {
                    throw ValidationException::withMessages(['invoice_id' => 'This invoice has another payment awaiting verification.']);
                }
                $amountCents = (int) round((float) $locked->amount * 100);
                if ($amountCents <= 0 || $amountCents !== (int) round((float) $invoice->due_amount * 100)) {
                    throw ValidationException::withMessages(['payment' => 'This invoice is already paid or the payment amount no longer matches its balance.']);
                }

                $this->confirmInvoice($invoice, $amountCents);

                return $this->payments->updatePayment($locked, [
                    'status_option_id' => $this->paymentStatuses->resolve('paid')->getKey(),
                    'successful_invoice_id' => $invoice->getKey(),
                    'pending_invoice_id' => null,
                    'verified_by' => $verifier->getKey(),
                    'verified_at' => now(),
                    'verification_notes' => $verificationNotes,
                    'receipt_branding_snapshot' => app(WebsiteSettings::class)->receiptSnapshot(),
                ]);
            });

            try {
                app(AccountantNotifications::class)->paymentVerified($verified);
            } catch (\Throwable $exception) {
                report($exception);
            }

            return $verified;
        } catch (QueryException $exception) {
            $this->throwPaymentQueryValidationException($exception);
        }
    }

    public function rejectPendingPayment(Payment $payment, User $verifier, string $rejectionReason): Payment
    {
        $rejected = $this->payments->transaction(function () use ($payment, $verifier, $rejectionReason): Payment {
            $locked = $this->payments->lockPayment((int) $payment->getKey());
            if ($locked === null) {
                throw ValidationException::withMessages(['payment' => 'The payment could not be found.']);
            }
            if ($locked->statusOption()->value('key') !== 'pending'
                || $locked->paymentMethodOption()->value('key') !== 'kpay'
                || $locked->pending_invoice_id === null) {
                throw ValidationException::withMessages(['payment' => 'Only a pending KPay payment can be rejected.']);
            }

            $this->payments->lockInvoice((int) $locked->pending_invoice_id);

            return $this->payments->updatePayment($locked, [
                'status_option_id' => $this->paymentStatuses->failed()->getKey(),
                'pending_invoice_id' => null,
                'verified_by' => $verifier->getKey(),
                'verified_at' => now(),
                'verification_notes' => trim($rejectionReason),
            ]);
        });

        try {
            app(AccountantNotifications::class)->paymentRejected($rejected);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $rejected;
    }

    private function throwPaymentQueryValidationException(QueryException $exception): never
    {
        $message = strtolower($exception->getMessage());
        if (str_contains($message, 'transaction_reference')) {
            throw ValidationException::withMessages(['transaction_reference' => 'This KPay Transaction ID has already been submitted.']);
        }
        if (str_contains($message, 'successful_invoice_id')) {
            throw ValidationException::withMessages(['invoice_id' => 'A successful payment already exists for this invoice.']);
        }
        if (str_contains($message, 'pending_invoice_id')) {
            throw ValidationException::withMessages(['invoice_id' => 'This invoice already has a payment awaiting verification.']);
        }
        throw $exception;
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
