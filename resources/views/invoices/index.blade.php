@extends('layouts.app')

@section('title', 'Invoices')
@section('description', 'Search and review consultation and medicine invoices.')

@section('content')
<div class="space-y-6">
    @if (strtolower((string) (($activeRole ?? null)?->name ?? '')) === 'accountant')
        <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div><h2 class="text-lg font-bold text-slate-900">Invoice Management</h2><p class="mt-1 text-sm text-slate-600">Consultation and completed medicine dispensing charges.</p></div>
            @can('invoices.create')<a class="btn-primary" href="{{ route('role.invoices.create', ['roleSlug' => request()->route('roleSlug')]) }}">Create Invoice</a>@endcan
        </div>
    @else
        @can('invoices.create')
            <div class="flex justify-end">
                <a class="btn-primary" href="{{ route('role.invoices.create', ['roleSlug' => request()->route('roleSlug')]) }}">Create Invoice</a>
            </div>
        @endcan
    @endif
    <form method="GET" class="surface-card grid min-w-0 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-12 xl:items-center">
        <input class="input-control min-w-0 sm:col-span-2 xl:col-span-3" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Invoice, patient or visit code">
        <select class="input-control min-w-0 xl:col-span-2" name="status"><option value="">All statuses</option>@foreach($statuses as $status)<option value="{{ $status->key }}" @selected(($filters['status'] ?? '') === $status->key)>{{ $status->label }}</option>@endforeach</select>
        <input class="input-control min-w-0 xl:col-span-2" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" aria-label="From date">
        <input class="input-control min-w-0 xl:col-span-2" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" aria-label="To date">
        <button class="btn-primary inline-flex w-full justify-center whitespace-nowrap xl:col-span-1" type="submit">Search</button>
        <a class="btn-secondary inline-flex w-full justify-center whitespace-nowrap xl:col-span-2" href="{{ route('role.invoices.index', ['roleSlug' => request()->route('roleSlug')]) }}">Clear</a>
    </form>
    <div class="surface-card overflow-hidden">
        @if($invoices->isNotEmpty())
            <div class="overflow-x-auto"><table class="w-full min-w-[850px] text-left"><thead><tr class="table-heading border-b border-slate-100"><th class="px-5 py-4">Invoice</th><th class="px-5 py-4">Patient</th><th class="px-5 py-4">Visit</th><th class="px-5 py-4">Date</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-right">Total</th><th class="px-5 py-4"></th></tr></thead><tbody class="divide-y divide-slate-100">
            @foreach($invoices as $invoice)<tr class="hover:bg-slate-50/70"><td class="px-5 py-4 font-semibold">{{ $invoice->invoice_code }}</td><td class="px-5 py-4">{{ $invoice->patient?->full_name }}<div class="text-xs text-slate-500">{{ $invoice->patient?->patient_code }}</div></td><td class="px-5 py-4">{{ $invoice->patientVisit?->visit_code ?? '—' }}</td><td class="px-5 py-4">{{ $invoice->invoice_date?->format('M d, Y') }}</td><td class="px-5 py-4"><x-financial-status-badge type="invoice" :status-key="$invoice->statusOption?->key" :label="$invoice->statusOption?->label ?? 'Unknown'" /></td><td class="px-5 py-4 text-right"><x-currency-amount :amount="$invoice->total_amount" /></td><td class="px-5 py-4 text-right"><a class="icon-button" href="{{ route('role.invoices.show', ['roleSlug' => request()->route('roleSlug'), 'invoice' => $invoice]) }}" aria-label="View invoice {{ $invoice->invoice_code }}" title="View invoice"><x-icon name="eye" class="h-4 w-4" /></a></td></tr>@endforeach
            </tbody></table></div><div class="border-t border-slate-100 p-4">{{ $invoices->links() }}</div>
        @else<div class="px-6 py-14 text-center"><h3 class="font-semibold text-slate-900">No invoices found</h3><p class="mt-1 text-sm text-slate-500">Try changing your search or filters.</p></div>@endif
    </div>
</div>
@endsection
