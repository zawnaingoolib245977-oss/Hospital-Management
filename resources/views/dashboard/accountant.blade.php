@extends('layouts.app')

@section('title', 'Accountant Dashboard')
@section('description', 'Financial overview and cash collection.')

@section('content')
<div class="relative isolate space-y-6 overflow-hidden rounded-3xl border border-[#E2ECF3] bg-gradient-to-br from-[#F3F8FD] via-[#F8FBFE] to-[#EFF8F6] p-4 shadow-sm sm:p-6">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <svg class="absolute -right-20 -top-24 h-[420px] w-[520px] opacity-70" viewBox="0 0 520 420" fill="none" preserveAspectRatio="xMidYMid slice">
            <path d="M520 0H250C290 65 250 115 315 165C380 215 455 190 465 270C475 330 445 370 480 420H520V0Z" fill="#DCEBFA"/>
            <path d="M520 0H350C385 70 340 125 390 165C440 205 490 210 495 275C500 335 480 380 505 420H520V0Z" fill="#DDF0EB" opacity="0.85"/>
            <path d="M520 0H440C465 75 420 120 455 175C490 230 510 260 510 320V420H520V0Z" fill="#EAF3FA"/>
        </svg>
        <svg class="absolute -bottom-24 -left-20 h-[350px] w-[470px] opacity-65" viewBox="0 0 470 350" fill="none" preserveAspectRatio="xMidYMid slice">
            <path d="M0 350V190C65 130 130 145 185 195C240 245 290 260 345 225C400 190 435 220 470 255V350H0Z" fill="#E0EDF9"/>
            <path d="M0 350V265C75 205 140 220 195 265C250 310 310 315 365 280C410 250 445 270 470 295V350H0Z" fill="#DDF0EB" opacity="0.85"/>
        </svg>
        <svg class="absolute -right-16 top-[38%] h-[320px] w-[420px] opacity-55" viewBox="0 0 420 320" fill="none" preserveAspectRatio="xMidYMid slice">
            <path d="M420 0H220C250 55 210 95 260 140C320 190 385 175 395 240C405 285 385 300 400 320H420V0Z" fill="#DCEBFA"/>
            <path d="M420 40H300C330 85 295 120 335 155C375 190 405 205 410 255V320H420V40Z" fill="#DDF0EB" opacity="0.85"/>
        </svg>
        <svg class="absolute -left-20 bottom-[28%] h-[280px] w-[380px] opacity-55" viewBox="0 0 380 280" fill="none" preserveAspectRatio="xMidYMid slice">
            <path d="M0 280V150C55 100 110 115 155 155C205 200 255 210 300 180C340 155 365 170 380 195V280H0Z" fill="#E0EDF9"/>
            <path d="M0 280V205C65 160 120 175 165 210C210 245 260 245 305 220C340 200 365 210 380 230V280H0Z" fill="#DDF0EB" opacity="0.85"/>
        </svg>
    </div>

    <div class="relative z-10 space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/70 bg-white/80 px-5 py-4 shadow-sm backdrop-blur-sm">
            <div>
                <h1 class="mt-1 text-xl font-bold text-slate-900">Accountant Dashboard</h1>
                <p class="mt-1 text-sm text-slate-600">Invoices, cash collection, and payment history.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($canViewInvoices)
                    <a class="btn-secondary" href="{{ route('role.invoices.index', ['roleSlug' => request()->route('roleSlug')]) }}">Invoice Management</a>
                @endif
                @if($canViewPayments)
                    <a class="btn-secondary" href="{{ route('role.payments.index', ['roleSlug' => request()->route('roleSlug')]) }}">Payment Management</a>
                @endif
            </div>
        </header>

        <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5" aria-label="Financial summary">
            @if($canViewInvoices)
                <article class="surface-card p-4"><p class="text-sm text-slate-500">Total Invoices</p><p class="mt-1 text-2xl font-bold text-[#07345F]">{{ number_format($totalInvoices) }}</p></article>
            @endif
            @if($canViewPayments)
                <article class="surface-card p-4"><p class="text-sm text-slate-500">Cash Collected This Month</p><p class="mt-1 text-2xl font-bold text-[#07345F]"><x-currency-amount :amount="$revenueThisMonth" /></p></article>
            @endif
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            @if($canViewPayments)
                <section class="surface-card overflow-hidden" aria-labelledby="recent-payments-heading">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4"><h2 id="recent-payments-heading" class="font-semibold text-slate-900">Recent Payments</h2><a class="text-sm font-semibold text-[#117D73]" href="{{ route('role.payments.index', ['roleSlug' => request()->route('roleSlug')]) }}">All payments</a></div>
                    @if($recentPayments->isNotEmpty())
                        <div class="divide-y divide-slate-100">
                            @foreach($recentPayments as $payment)
                                <a class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50/70" href="{{ route('role.payments.show', ['roleSlug' => request()->route('roleSlug'), 'payment' => $payment]) }}"><span><span class="block font-semibold text-slate-800">{{ $payment->invoice?->patient?->full_name ?? 'Unknown patient' }}</span><span class="mt-1 block text-xs text-slate-500">{{ $payment->payment_code }} · {{ $payment->paymentMethodOption?->label }} · {{ $payment->created_at?->format('M j, Y') }}</span></span><span class="text-right"><span class="block font-semibold tabular-nums"><x-currency-amount :amount="$payment->amount" /></span><x-financial-status-badge type="payment" :status-key="$payment->statusOption?->key" :label="$payment->statusOption?->label ?? 'Legacy record'" /></span></a>
                            @endforeach
                        </div>
                    @else
                        <p class="px-5 py-10 text-center text-sm text-slate-500">No payments have been recorded.</p>
                    @endif
                </section>
            @endif

            @if($canViewInvoices)
                <section class="surface-card overflow-hidden" aria-labelledby="recent-invoices-heading">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4"><h2 id="recent-invoices-heading" class="font-semibold text-slate-900">Recent Invoices</h2><a class="text-sm font-semibold text-[#117D73]" href="{{ route('role.invoices.index', ['roleSlug' => request()->route('roleSlug')]) }}">All invoices</a></div>
                    @if($recentInvoices->isNotEmpty())
                        <div class="divide-y divide-slate-100">
                            @foreach($recentInvoices as $invoice)
                                <a class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 hover:bg-slate-50/70" href="{{ route('role.invoices.show', ['roleSlug' => request()->route('roleSlug'), 'invoice' => $invoice]) }}"><span><span class="block font-semibold text-slate-800">{{ $invoice->invoice_code }}</span><span class="mt-1 block text-xs text-slate-500">{{ $invoice->patient?->full_name ?? 'Unknown patient' }} · {{ $invoice->invoice_date?->format('M j, Y') }}</span></span><span class="text-right"><x-financial-status-badge type="invoice" :status-key="$invoice->statusOption?->key" :label="$invoice->statusOption?->label ?? '—'" /></span></a>
                            @endforeach
                        </div>
                    @else
                        <p class="px-5 py-10 text-center text-sm text-slate-500">No invoices have been created.</p>
                    @endif
                </section>
            @endif
        </div>

        @if($canViewReports)
            <section aria-labelledby="financial-reports-heading" class="space-y-3">
                <h2 id="financial-reports-heading" class="text-base font-bold tracking-tight text-slate-800">Financial Reports</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <a href="{{ route('role.reports.index', ['roleSlug' => request()->route('roleSlug'), 'report' => 'cash-collection']) }}" class="surface-card flex items-center justify-between gap-4 p-5 transition hover:border-[#117D73] hover:shadow-md">
                        <span class="flex items-center gap-3"><span class="rounded-xl bg-[#E5F5F3] p-3 text-[#117D73]"><x-icon name="banknote" class="h-5 w-5" /></span><span><span class="block font-semibold text-slate-900">Daily Cash Collection</span><span class="mt-1 block text-sm text-slate-500">View daily cash receipts</span></span></span>
                        <x-icon name="arrow-right" class="h-5 w-5 shrink-0 text-slate-400" />
                    </a>
                    <a href="{{ route('role.reports.index', ['roleSlug' => request()->route('roleSlug'), 'report' => 'doctor-fees']) }}" class="surface-card flex items-center justify-between gap-4 p-5 transition hover:border-[#117D73] hover:shadow-md">
                        <span class="flex items-center gap-3"><span class="rounded-xl bg-[#E5F5F3] p-3 text-[#117D73]"><x-icon name="chart-no-axes-combined" class="h-5 w-5" /></span><span><span class="block font-semibold text-slate-900">Doctor Fee Report</span><span class="mt-1 block text-sm text-slate-500">Consultation fees by doctor and date</span></span></span>
                        <x-icon name="arrow-right" class="h-5 w-5 shrink-0 text-slate-400" />
                    </a>
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
