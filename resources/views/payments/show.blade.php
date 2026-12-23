@extends('layouts.app')
@section('title', 'Payment '.$payment->payment_code)
@section('description', 'Payment detail and receipt history')
@section('content')
@php
    $statusKey = $payment->statusOption?->key;
    $isPendingKPay = $statusKey === 'pending' && $payment->paymentMethodOption?->key === 'kpay';
    $canVerify = auth()->user()?->can('verifyPayment', $payment) === true;
@endphp
<div class="mx-auto max-w-4xl space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 flex flex-wrap items-center justify-between gap-4">
        <div><h2 class="text-lg font-bold text-slate-900">{{ $payment->payment_code }}</h2><p class="mt-1 text-sm text-slate-600">{{ $payment->invoice?->invoice_code }} · {{ $payment->invoice?->patient?->full_name }}</p></div>
        <div class="flex items-center gap-3">
            @if($payment->statusOption?->key === 'paid' && $payment->successful_invoice_id !== null && (int) $payment->successful_invoice_id === (int) $payment->invoice_id)
                <a class="btn-primary" href="{{ route('role.payments.receipt', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment]) }}">View / Print Receipt</a>
            @endif
            <x-financial-status-badge type="payment" :status-key="$payment->statusOption?->key" :label="$payment->statusOption?->label ?? 'Legacy record'" />
            <a class="btn-secondary" href="{{ route('role.payments.index', ['roleSlug' => request()->route('roleSlug')]) }}">Back to payments</a>
        </div>
    </div>
    @if($isPendingKPay && $canVerify)
        <div class="surface-card space-y-4 p-6">
            <div><h3 class="text-base font-bold text-slate-900">Verify KPay Payment</h3><p class="mt-1 text-sm text-slate-600">Check the complete Transaction ID against KBZPay Merchant Transaction History before approving. Approval marks the invoice as paid and issues a receipt.</p></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <form method="POST" action="{{ route('role.payments.verify', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment]) }}" class="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">@csrf @method('PATCH')
                    <p class="text-sm font-semibold text-emerald-900">Approve payment</p>
                    <label class="block text-xs font-semibold text-slate-700" for="verification_notes">Verification notes (optional)</label>
                    <textarea id="verification_notes" name="verification_notes" class="input-control" rows="2" maxlength="5000">{{ old('verification_notes') }}</textarea>
                    @error('verification_notes')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <button class="btn-primary">Approve Payment</button>
                </form>
                <form method="POST" action="{{ route('role.payments.reject', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment]) }}" class="space-y-3 rounded-xl border border-red-200 bg-red-50/40 p-4">@csrf @method('PATCH')
                    <p class="text-sm font-semibold text-red-900">Reject payment</p>
                    <label class="block text-xs font-semibold text-slate-700" for="rejection_reason">Rejection reason</label>
                    <textarea id="rejection_reason" name="rejection_reason" class="input-control" rows="2" required maxlength="1000">{{ old('rejection_reason') }}</textarea>
                    @error('rejection_reason')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <button class="btn-secondary">Reject Payment</button>
                </form>
            </div>
        </div>
    @endif
    <div class="surface-card grid gap-5 p-6 sm:grid-cols-2">
        <div><p class="text-xs uppercase tracking-wide text-slate-500">Amount</p><p class="mt-1 text-lg font-semibold"><x-currency-amount :amount="$payment->amount" /></p></div>
        <div><p class="text-xs uppercase tracking-wide text-slate-500">Method</p><p class="mt-1 font-semibold">{{ $payment->paymentMethodOption?->label }}</p></div>
        <div><p class="text-xs uppercase tracking-wide text-slate-500">Transaction reference</p><p class="mt-1">{{ $payment->transaction_reference ?: '—' }}</p></div>
        <div><p class="text-xs uppercase tracking-wide text-slate-500">Recorded by</p><p class="mt-1">{{ $payment->receiver?->name ?? $payment->receiver?->email }}</p></div>
        <div><p class="text-xs uppercase tracking-wide text-slate-500">Recorded at</p><p class="mt-1">{{ $payment->paid_at?->format('M d, Y H:i') }}</p></div>
        <div><p class="text-xs uppercase tracking-wide text-slate-500">Invoice status</p><div class="mt-1"><x-financial-status-badge type="invoice" :status-key="$payment->invoice?->statusOption?->key" :label="$payment->invoice?->statusOption?->label ?? 'Unknown'" /></div></div>
        <div class="sm:col-span-2"><p class="text-xs uppercase tracking-wide text-slate-500">Payment notes</p><p class="mt-1 whitespace-pre-line">{{ $payment->notes ?: '—' }}</p></div>
        <div class="sm:col-span-2 border-t border-slate-100 pt-4"><p class="font-semibold">Verification audit</p><p class="mt-1 text-sm">{{ $payment->verified_by ? 'Verified by '.($payment->verifier?->name ?? $payment->verifier?->email).' at '.$payment->verified_at?->format('M d, Y H:i') : 'Not verified' }}</p><p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $statusKey === 'failed' ? 'Rejection reason: ' : '' }}{{ $payment->verification_notes ?: '—' }}</p></div>
    </div>
</div>
@endsection
