@extends('layouts.app')

@section('title', 'Financial Reports')
@section('description', 'Cash collection and outstanding invoice reports.')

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
    </div>

    <div class="relative z-10 space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200/70 bg-white/80 px-5 py-4 shadow-sm backdrop-blur-sm">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#117D73]">ZENVORA Finance</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900">Financial Reports</h1>
            </div>
        </header>

        <section class="surface-card p-5" aria-labelledby="report-filters-heading">
            <form method="GET" action="{{ route('role.reports.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="flex flex-wrap items-end gap-4">
                <label class="block min-w-[180px] flex-1 text-sm font-medium text-slate-700">Report
                    <select name="report" class="input-control mt-1">
                        <option value="cash-collection" @selected($report['filters']['report'] === 'cash-collection')>Daily Cash Collection</option>
                        <option value="revenue" @selected($report['filters']['report'] === 'revenue')>Revenue History</option>
                        <option value="outstanding" @selected($report['filters']['report'] === 'outstanding')>Unpaid Invoices</option>
                    </select>
                </label>
                @if($report['filters']['report'] === 'revenue')
                    <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">Group by
                        <select name="grouping" class="input-control mt-1">
                            <option value="daily" @selected($report['filters']['grouping'] === 'daily')>Day</option>
                            <option value="monthly" @selected($report['filters']['grouping'] === 'monthly')>Month</option>
                            <option value="yearly" @selected($report['filters']['grouping'] === 'yearly')>Year</option>
                        </select>
                    </label>
                @endif
                <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">{{ $report['filters']['report'] === 'outstanding' ? 'Invoice Date From' : 'From' }}
                    <input type="date" name="date_from" value="{{ $report['filters']['date_from'] }}" class="input-control mt-1">
                </label>
                <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">{{ $report['filters']['report'] === 'outstanding' ? 'Invoice Date To' : 'To' }}
                    <input type="date" name="date_to" value="{{ $report['filters']['date_to'] }}" class="input-control mt-1">
                </label>
                @if($report['filters']['report'] === 'revenue')
                    <label class="block min-w-[180px] flex-1 text-sm font-medium text-slate-700">Payment Method
                        <select name="payment_method" class="input-control mt-1">
                            <option value="">All methods</option>
                            <option value="cash" @selected($report['filters']['payment_method'] === 'cash')>Cash</option>
                        </select>
                    </label>
                @endif
                <div class="flex items-end gap-2 shrink-0">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="{{ route('role.reports.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Clear</a>
                </div>
            </form>
            @if($errors->any())
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">{{ $errors->first() }}</div>
            @endif
        </section>

        <section aria-labelledby="report-results-heading" class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="report-results-heading" class="text-lg font-bold text-slate-900">{{ $report['title'] }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        @if($report['filters']['report'] === 'outstanding')
                            Invoice date: {{ $report['filters']['date_from'] ?: 'Any date' }} to {{ $report['filters']['date_to'] ?: 'Any date' }}
                        @else
                            Reporting period: {{ $report['filters']['date_from'] }} to {{ $report['filters']['date_to'] }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                @foreach($report['summary'] as $key => $value)
                    <article class="surface-card p-4">
                        <p class="text-sm text-slate-500">{{ \Illuminate\Support\Str::headline($key) }}</p>
                        <p class="mt-1 text-xl font-bold tabular-nums text-[#07345F]">@if(in_array($key, ['revenue', 'cash_collected', 'total_amount', 'paid_amount', 'pending_amount', 'verified_amount', 'failed_amount'], true))<x-currency-amount :amount="$value" />@else{{ number_format((int) $value) }}@endif</p>
                    </article>
                @endforeach
            </div>

            <div class="surface-card overflow-hidden">
                @if(count($report['rows']))
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead><tr class="table-heading border-b border-slate-100">
                                @foreach($report['columns'] as $column)<th class="px-4 py-3">{{ $column }}</th>@endforeach
                            </tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($report['rows'] as $row)
                                    <tr class="hover:bg-slate-50/70">
                                        @foreach($row as $key => $value)
                                            <td class="px-4 py-3 {{ is_numeric($value) ? 'tabular-nums' : '' }}">
                                                @if($key === 'status' && $report['report'] === 'outstanding')
                                                    <x-financial-status-badge type="invoice" :status-key="$value" :label="$value ?: 'Unknown'" />
                                                @elseif(in_array($key, ['revenue', 'cash_collected', 'total_amount', 'paid_amount', 'amount'], true) && is_numeric($value))
                                                    <x-currency-amount :amount="$value" />
                                                @else
                                                    {{ is_int($value) ? number_format($value) : (is_float($value) ? number_format($value, 2) : ($value ?: '—')) }}
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="px-5 py-12 text-center text-sm text-slate-500">No records match the selected report filters.</p>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
