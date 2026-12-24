@extends('layouts.app')
@section('title', 'Payments')
@section('description', 'Review cash and KPay payment records and receipts.')
@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 flex flex-wrap items-center justify-between gap-4"><div><h2 class="text-lg font-bold text-slate-900">Payment Management</h2><p class="mt-1 text-sm text-slate-600">Full-balance cash and KPay payments, verification status, and payment history.</p></div>@can('payments.create')<a class="btn-primary" href="{{ route('role.payments.create', ['roleSlug' => request()->route('roleSlug')]) }}">Record Payment</a>@endcan</div>
    <form method="GET" class="surface-card flex flex-nowrap items-center gap-3 overflow-x-auto p-4">
        <label class="relative block min-w-[12rem] flex-1">
            <span class="sr-only">Search payments</span>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input class="input-control w-full pl-10" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Payment, invoice, patient or reference">
        </label>
        <label class="block w-52 flex-none">
            <span class="sr-only">Filter by payment status</span>
            <select class="input-control w-full" name="status">
                <option value="">All statuses</option>
                @foreach(['paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'unpaid' => 'Unpaid'] as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn-primary inline-flex min-h-11 items-center justify-center whitespace-nowrap">Search</button>
        <a class="btn-secondary inline-flex min-h-11 items-center justify-center whitespace-nowrap" href="{{ route('role.payments.index', ['roleSlug' => request()->route('roleSlug')]) }}">Clear</a>
    </form>
    <div class="surface-card overflow-hidden text-sm">@if($payments->isNotEmpty())<div class="overflow-x-auto"><table class="w-full min-w-[900px] text-left"><thead><tr class="table-heading border-b border-slate-100"><th class="px-5 py-4">Payment</th><th class="px-5 py-4">Invoice / Patient</th><th class="px-5 py-4">Method</th><th class="px-5 py-4">Reference</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-right">Amount</th><th class="px-5 py-4"></th></tr></thead><tbody class="divide-y divide-slate-100">@foreach($payments as $payment)<tr class="hover:bg-slate-50/70"><td class="px-5 py-4 font-semibold">{{ $payment->payment_code }}<div class="text-xs font-normal text-slate-500">{{ $payment->paid_at?->format('M d, Y H:i') }}</div></td><td class="px-5 py-4">{{ $payment->invoice?->invoice_code }}<div class="text-xs text-slate-500">{{ $payment->invoice?->patient?->full_name }}</div></td><td class="px-5 py-4">{{ $payment->paymentMethodOption?->label }}</td><td class="px-5 py-4">{{ $payment->transaction_reference ?: '—' }}</td><td class="px-5 py-4"><x-financial-status-badge type="payment" :status-key="$payment->statusOption?->key" :label="$payment->statusOption?->label ?? 'Legacy record'" /></td><td class="px-5 py-4 text-right"><x-currency-amount :amount="$payment->amount" /></td><td class="px-5 py-4 text-right"><div class="flex items-center justify-end gap-2">@if($payment->statusOption?->key === 'paid' && $payment->successful_invoice_id !== null && (int) $payment->successful_invoice_id === (int) $payment->invoice_id)<a class="icon-button" href="{{ route('role.payments.receipt', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment]) }}" target="_blank" rel="noopener" aria-label="View / Print receipt {{ $payment->payment_code }}" title="View / Print Receipt"><x-icon name="printer" class="h-4 w-4" /></a>@endif<a class="icon-button" href="{{ route('role.payments.show', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment]) }}" aria-label="View payment {{ $payment->payment_code }}" title="View payment"><x-icon name="eye" class="h-4 w-4" /></a></div></td></tr>@endforeach</tbody></table></div><div class="border-t border-slate-100 p-4">{{ $payments->links() }}</div>@else<div class="px-6 py-14 text-center"><h3 class="font-semibold text-slate-900">No payments found</h3><p class="mt-1 text-sm text-slate-500">Payment activity will appear here.</p></div>@endif</div>
</div>
@endsection
