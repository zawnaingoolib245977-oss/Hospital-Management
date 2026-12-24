@extends('layouts.app')

@section('title', 'Financial Reports')
@section('description', 'Hospital revenue, doctor fee, and outstanding invoice reports.')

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

        <nav class="flex flex-wrap gap-2 rounded-2xl border border-slate-200/70 bg-white/90 p-2 shadow-sm" aria-label="Financial report navigation">
            @foreach ([
                'cash-collection' => 'Daily Cash Collection',
                'doctor-fees' => 'Doctor Fee Report',
                'outstanding' => 'Unpaid Invoices',
            ] as $reportKey => $reportLabel)
                <a href="{{ route('role.reports.index', ['roleSlug' => request()->route('roleSlug'), 'report' => $reportKey]) }}"
                   @class([
                       'inline-flex min-h-10 items-center rounded-xl px-4 py-2 text-sm font-semibold transition',
                       'bg-[#0e0e0e] text-white shadow-sm' => $report['filters']['report'] === $reportKey,
                       'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => $report['filters']['report'] !== $reportKey,
                   ])
                   @if ($report['filters']['report'] === $reportKey) aria-current="page" @endif>
                    {{ $reportLabel }}
                </a>
            @endforeach
        </nav>

        <section class="surface-card p-5" aria-labelledby="report-filters-heading">
            <form method="GET" action="{{ route('role.reports.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="flex flex-wrap items-end gap-4">
                @if($report['filters']['report'] === 'doctor-fees')
                    <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">Group by
                        <select name="grouping" class="input-control mt-1">
                            <option value="daily" @selected($report['filters']['grouping'] === 'daily')>Daily</option>
                            <option value="monthly" @selected($report['filters']['grouping'] === 'monthly')>Monthly</option>
                            <option value="yearly" @selected($report['filters']['grouping'] === 'yearly')>Yearly</option>
                            <option value="custom" @selected($report['filters']['grouping'] === 'custom')>Custom Date Range</option>
                        </select>
                    </label>
                    @if ($report['filters']['grouping'] === 'custom')
                        <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">Date From
                            <input type="date" name="date_from" value="{{ request('date_from', $report['filters']['date_from']) }}" class="input-control mt-1">
                        </label>
                        <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">Date To
                            <input type="date" name="date_to" value="{{ request('date_to', $report['filters']['date_to']) }}" class="input-control mt-1">
                        </label>
                    @else
                        @php
                            $periodType = match ($report['filters']['grouping']) { 'monthly' => 'month', 'yearly' => 'number', default => 'date' };
                            $periodValue = request('period', match ($report['filters']['grouping']) {
                                'monthly' => substr($report['filters']['date_from'], 0, 7),
                                'yearly' => substr($report['filters']['date_from'], 0, 4),
                                default => '',
                            });
                        @endphp
                        <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">{{ ucfirst($report['filters']['grouping']) }} period
                            <input type="{{ $periodType }}" name="period" value="{{ $periodValue }}" @if ($periodType === 'number') min="1900" max="2200" @endif class="input-control mt-1">
                        </label>
                    @endif
                    <label class="block min-w-[180px] flex-1 text-sm font-medium text-slate-700">Doctor
                        <select name="doctor_id" class="input-control mt-1">
                            <option value="">All doctors</option>
                            @foreach ($reportOptions['doctors'] as $doctor)
                                <option value="{{ $doctor->id }}" @selected((string) request('doctor_id') === (string) $doctor->id)>{{ $doctor->staff?->full_name ?? 'Doctor #'.$doctor->id }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block min-w-[180px] flex-1 text-sm font-medium text-slate-700">Department
                        <select name="department_id" class="input-control mt-1">
                            <option value="">All departments</option>
                            @foreach ($reportOptions['departments'] as $department)
                                <option value="{{ $department->id }}" @selected((string) request('department_id') === (string) $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @if ($report['filters']['report'] !== 'doctor-fees')
                    @if ($report['filters']['report'] === 'revenue')
                        <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">Group by
                            <select name="grouping" class="input-control mt-1">
                                <option value="daily" @selected($report['filters']['grouping'] === 'daily')>Day</option>
                                <option value="monthly" @selected($report['filters']['grouping'] === 'monthly')>Month</option>
                                <option value="yearly" @selected($report['filters']['grouping'] === 'yearly')>Year</option>
                            </select>
                        </label>
                    @endif
                    <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">{{ $report['filters']['report'] === 'outstanding' ? 'Invoice Date From' : 'From' }}
                        <input type="date" name="date_from" value="{{ request('date_from', '') }}" class="input-control mt-1">
                    </label>
                    <label class="block min-w-[160px] flex-1 text-sm font-medium text-slate-700">{{ $report['filters']['report'] === 'outstanding' ? 'Invoice Date To' : 'To' }}
                        <input type="date" name="date_to" value="{{ request('date_to', '') }}" class="input-control mt-1">
                    </label>
                @endif
                @if($report['filters']['report'] === 'revenue')
                    <label class="block min-w-[180px] flex-1 text-sm font-medium text-slate-700">Payment Method
                        <select name="payment_method" class="input-control mt-1">
                            <option value="">All methods</option>
                            <option value="cash" @selected($report['filters']['payment_method'] === 'cash')>Cash</option>
                            <option value="kpay" @selected($report['filters']['payment_method'] === 'kpay')>KBZPay (KPay)</option>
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
                        @elseif($report['filters']['report'] === 'doctor-fees')
                            Consultation date: {{ $report['filters']['date_from'] }} to {{ $report['filters']['date_to'] }} (Asia/Yangon)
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
                        <p class="mt-1 text-xl font-bold tabular-nums text-[#07345F]">@if(in_array($key, ['revenue', 'cash_collected', 'total_amount', 'paid_amount', 'pending_amount', 'verified_amount', 'failed_amount', 'total_fees'], true))<x-currency-amount :amount="$value" />@else{{ number_format((int) $value) }}@endif</p>
                    </article>
                @endforeach
            </div>

            @if ($report['report'] === 'doctor-fees')
                <div class="surface-card overflow-hidden">
                    <h3 class="px-4 py-3 text-sm font-semibold text-slate-900">Doctor-wise Summary</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[600px] text-left text-sm">
                            <thead><tr class="table-heading border-y border-slate-100"><th class="px-4 py-3">Doctor</th><th class="px-4 py-3">Department</th><th class="px-4 py-3">Consultations</th><th class="px-4 py-3">Total Fees</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($report['doctor_rows'] as $doctorRow)
                                    <tr><td class="px-4 py-3">{{ $doctorRow['doctor_name'] }}</td><td class="px-4 py-3">{{ $doctorRow['department_name'] ?: '—' }}</td><td class="px-4 py-3 tabular-nums">{{ number_format($doctorRow['consultation_count']) }}</td><td class="px-4 py-3"><x-currency-amount :amount="$doctorRow['total_fees']" /></td></tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No completed consultations match the selected filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="surface-card overflow-hidden">
                    <h3 class="px-4 py-3 text-sm font-semibold text-slate-900">Individual Consultations</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] text-left text-sm">
                            <thead><tr class="table-heading border-y border-slate-100"><th class="px-4 py-3">Patient</th><th class="px-4 py-3">Patient Code</th><th class="px-4 py-3">Visit Code</th><th class="px-4 py-3">Consultation Date</th><th class="px-4 py-3">Doctor</th><th class="px-4 py-3">Fee</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($report['rows'] as $row)
                                    <tr><td class="px-4 py-3">{{ $row->patient_name }}</td><td class="px-4 py-3">{{ $row->patient_code }}</td><td class="px-4 py-3">{{ $row->visit_code }}</td><td class="px-4 py-3">{{ \Illuminate\Support\Carbon::parse($row->consultation_date, 'Asia/Yangon')->timezone('Asia/Yangon')->format('M d, Y g:i A') }}</td><td class="px-4 py-3">{{ $row->doctor_name }}</td><td class="px-4 py-3">@if ($row->fee === null)<span class="text-slate-500">Unavailable</span>@else<x-currency-amount :amount="$row->fee" />@endif</td></tr>
                                @empty
                                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No individual consultations match the selected filters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4">{{ $report['rows']->links() }}</div>
                </div>
            @else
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
            @endif
        </section>
    </div>
</div>
@endsection
