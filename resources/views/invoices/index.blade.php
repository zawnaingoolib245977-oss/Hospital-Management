@extends('layouts.app')

@section('title', 'Invoices')
@section('description', 'Search and review consultation and medicine invoices.')

@section('content')
<div class="space-y-6">
    @can('invoices.create')
        <section class="surface-card overflow-hidden text-sm" aria-labelledby="billable-visits-heading">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 id="billable-visits-heading" class="text-base font-bold text-slate-900">Completed Visits Ready for Invoicing</h2>
                <p class="mt-1 text-sm text-slate-500">Completed consultations and completed dispensing items that have not yet been invoiced.</p>
            </div>
            @if ($billableVisits->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1050px] text-left">
                        <thead><tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4">Patient</th><th class="px-5 py-4">Visit</th><th class="px-5 py-4">Date</th><th class="px-5 py-4">Doctor</th><th class="px-5 py-4">Completed Dispensing</th><th class="px-5 py-4 text-right">Action</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($billableVisits as $visit)
                                @php
                                    $unbilledConsultation = $visit->consultation && ! $visit->consultation->invoiceItem;
                                    $completedDispensingItems = $visit->consultation?->prescription?->dispensing?->statusOption?->key === 'completed'
                                        ? ($visit->consultation->prescription->dispensing->items?->filter(fn ($item) => ! $item->invoiceItem) ?? collect())
                                        : collect();
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-4"><p class="font-semibold text-slate-900">{{ $visit->patient?->full_name ?? 'Unknown patient' }}</p><p class="text-xs text-slate-500">{{ $visit->patient?->patient_code ?? '—' }}</p></td>
                                    <td class="px-5 py-4 font-mono text-sm">{{ $visit->visit_code }}</td>
                                    <td class="px-5 py-4 text-sm">{{ $visit->visit_date?->format('M d, Y') ?? '—' }}</td>
                                    <td class="px-5 py-4 text-sm">{{ $visit->consultation?->doctorProfile?->staff?->full_name ?? 'Attending doctor' }}</td>
                                    <td class="px-5 py-4 text-sm">
                                        @if ($completedDispensingItems->isNotEmpty())
                                            <ul class="space-y-1">
                                                @foreach ($completedDispensingItems as $item)
                                                    <li>{{ $item->medicine?->medicine_name ?? $item->medicineBatch?->medicine?->medicine_name ?? 'Dispensed medicine' }} <span class="text-slate-500">× {{ $item->quantity_dispensed }}</span></li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="text-slate-500">None unbilled</span>
                                        @endif
                                        @if ($unbilledConsultation)
                                            <p class="mt-1 text-xs text-slate-500">Consultation fee ready to bill</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <form method="POST" action="{{ route('role.invoices.store', ['roleSlug' => request()->route('roleSlug')]) }}">
                                            @csrf
                                            <input type="hidden" name="patient_visit_id" value="{{ $visit->id }}">
                                            <button class="btn-primary whitespace-nowrap">Create Invoice</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 p-4">{{ $billableVisits->links() }}</div>
            @else
                <div class="px-6 py-10 text-center text-sm text-slate-500">No completed visits are waiting to be invoiced.</div>
            @endif
        </section>
    @endcan

    <form method="GET" class="surface-card grid min-w-0 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-12 xl:items-center">
        <input class="input-control min-w-0 sm:col-span-2 xl:col-span-3" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Invoice, patient or visit code">
        <select class="input-control min-w-0 xl:col-span-2" name="status"><option value="">All statuses</option>@foreach($statuses as $status)<option value="{{ $status->key }}" @selected(($filters['status'] ?? '') === $status->key)>{{ $status->label }}</option>@endforeach</select>
        <label class="flex min-w-0 items-center gap-2 xl:col-span-2">
            <span class="shrink-0 text-sm font-medium text-slate-600">From</span>
            <input class="input-control min-w-0 flex-1" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" aria-label="From date">
        </label>
        <label class="flex min-w-0 items-center gap-2 xl:col-span-2">
            <span class="shrink-0 text-sm font-medium text-slate-600">To</span>
            <input class="input-control min-w-0 flex-1" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" aria-label="To date">
        </label>
        <button class="btn-primary inline-flex w-full justify-center whitespace-nowrap xl:col-span-1" type="submit">Search</button>
        <a class="btn-secondary inline-flex w-full justify-center whitespace-nowrap xl:col-span-2" href="{{ route('role.invoices.index', ['roleSlug' => request()->route('roleSlug')]) }}">Clear</a>
    </form>
    <div class="surface-card overflow-hidden text-sm">
        @if($invoices->isNotEmpty())
            <div class="overflow-x-auto"><table class="w-full min-w-[850px] text-left"><thead><tr class="table-heading border-b border-slate-100"><th class="px-5 py-4">Invoice</th><th class="px-5 py-4">Patient</th><th class="px-5 py-4">Visit</th><th class="px-5 py-4">Date</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-right">Total</th><th class="px-5 py-4"></th></tr></thead><tbody class="divide-y divide-slate-100">
            @foreach($invoices as $invoice)<tr class="hover:bg-slate-50/70"><td class="px-5 py-4 font-semibold">{{ $invoice->invoice_code }}</td><td class="px-5 py-4">{{ $invoice->patient?->full_name }}<div class="text-xs text-slate-500">{{ $invoice->patient?->patient_code }}</div></td><td class="px-5 py-4">{{ $invoice->patientVisit?->visit_code ?? '—' }}</td><td class="px-5 py-4">{{ $invoice->invoice_date?->format('M d, Y') }}</td><td class="px-5 py-4"><x-financial-status-badge type="invoice" :status-key="$invoice->statusOption?->key" :label="$invoice->statusOption?->label ?? 'Unknown'" /></td><td class="px-5 py-4 text-right"><x-currency-amount :amount="$invoice->total_amount" /></td><td class="px-5 py-4 text-right"><div class="flex items-center justify-end gap-2">@if($canRecordPayment && in_array($invoice->id, $payableInvoiceIds, true))<a class="btn-primary whitespace-nowrap" href="{{ route('role.payments.create', ['roleSlug' => request()->route('roleSlug'), 'invoice_id' => $invoice->id]) }}">Record Payment</a>@endif<a class="icon-button" href="{{ route('role.invoices.show', ['roleSlug' => request()->route('roleSlug'), 'invoice' => $invoice]) }}" aria-label="View invoice {{ $invoice->invoice_code }}" title="View invoice"><x-icon name="eye" class="h-4 w-4" /></a></div></td></tr>@endforeach
            </tbody></table></div><div class="border-t border-slate-100 p-4">{{ $invoices->links() }}</div>
        @else<div class="px-6 py-14 text-center"><h3 class="font-semibold text-slate-900">No invoices found</h3><p class="mt-1 text-sm text-slate-500">Try changing your search or filters.</p></div>@endif
    </div>
</div>
@endsection
