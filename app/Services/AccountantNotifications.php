<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;

class AccountantNotifications
{
    public function __construct(private InAppNotifications $notifications) {}

    public function invoiceCreated(Invoice $invoice): void
    {
        $invoice->loadMissing('patient');
        $this->notify(
            'invoice:'.$invoice->getKey().':created',
            'Invoice created',
            sprintf('%s for %s: %s.', $invoice->invoice_code, $invoice->patient?->full_name ?? 'patient', $this->amount((float) $invoice->total_amount)),
            route('role.invoices.show', ['roleSlug' => 'accountant', 'invoice' => $invoice->getKey()], false),
            'invoices.view',
        );
    }

    public function paymentReceived(Payment $payment): void
    {
        $payment->loadMissing('invoice.patient', 'statusOption', 'paymentMethodOption');
        if ($payment->statusOption?->key !== 'paid' || $payment->paymentMethodOption?->key !== 'cash') return;
        $this->notify(
            'payment:'.$payment->getKey().':received',
            'Payment received',
            sprintf('Invoice %s for %s: %s received in cash.', $payment->invoice?->invoice_code ?? '—', $payment->invoice?->patient?->full_name ?? 'patient', $this->amount((float) $payment->amount)),
            route('role.payments.show', ['roleSlug' => 'accountant', 'payment' => $payment->getKey()], false),
            'payments.view',
        );
    }

    private function notify(string $eventKey, string $title, string $message, string $url, string $permission): void
    {
        User::query()->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', 'Accountant'))
            ->get()
            ->filter(fn (User $user) => $user->can($permission))
            ->each(fn (User $user) => $this->notifications->send($user, $eventKey, $title, $message, $url));
    }

    private function amount(float $amount): string
    {
        return number_format($amount, 2, '.', ',');
    }
}
