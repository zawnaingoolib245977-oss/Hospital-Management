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
                $amountCents = (int) round($amount * 100);
                $dueCents = (int) round((float) $invoice->due_amount * 100);
                if ($amountCents <= 0 || $amountCents !== $dueCents) {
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
