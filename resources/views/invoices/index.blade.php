@extends('layouts.app')

@section('title', 'Invoices')
@section('description', 'Search and review consultation and medicine invoices.')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div><h2 class="text-lg font-bold text-slate-900">Invoice Management</h2><p class="mt-1 text-sm text-slate-600">Consultation and completed medicine dispensing charges.</p></div>
        @can('invoices.create')<a class="btn-primary" href="{{ route('role.invoices.create', ['roleSlug' => request()->route('roleSlug')]) }}">Create Invoice</a>@endcan
    </div>
    <form method="GET" class="surface-card grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-5">
        <input class="input-control xl:col-span-2" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Invoice, patient or visit code">
        <select class="input-control" name="status"><option value="">All statuses</option>@foreach($statuses as $status)<option value="{{ $status->key }}" @selected(($filters['status'] ?? '') === $status->key)>{{ $status->label }}</option>@endforeach</select>
        <input class="input-control" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" aria-label="From date">
        <input class="input-control" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" aria-label="To date">
        <div class="flex gap-2 xl:col-span-5"><button class="btn-primary" type="submit">Search</button><a class="btn-secondary" href="{{ route('role.invoices.index', ['roleSlug' => request()->route('roleSlug')]) }}">Clear</a></div>
    </form>
    <div class="surface-card overflow-hidden">
        @if($invoices->isNotEmpty())
            <div class="overflow-x-auto"><table class="w-full min-w-[850px] text-left"><thead><tr class="table-heading border-b border-slate-100"><th class="px-5 py-4">Invoice</th><th class="px-5 py-4">Patient</th><th class="px-5 py-4">Visit</th><th class="px-5 py-4">Date</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-right">Total</th><th class="px-5 py-4"></th></tr></thead><tbody class="divide-y divide-slate-100">
            @foreach($invoices as $invoice)<tr class="hover:bg-slate-50/70"><td class="px-5 py-4 font-semibold">{{ $invoice->invoice_code }}</td><td class="px-5 py-4">{{ $invoice->patient?->full_name }}<div class="text-xs text-slate-500">{{ $invoice->patient?->patient_code }}</div></td><td class="px-5 py-4">{{ $invoice->patientVisit?->visit_code ?? '—' }}</td><td class="px-5 py-4">{{ $invoice->invoice_date?->format('M d, Y') }}</td><td class="px-5 py-4">{{ $invoice->statusOption?->label }}</td><td class="px-5 py-4 text-right">{{ number_format((float)$invoice->total_amount, 2) }}</td><td class="px-5 py-4 text-right"><a class="icon-button" href="{{ route('role.invoices.show', ['roleSlug' => request()->route('roleSlug'), 'invoice' => $invoice]) }}" aria-label="View invoice {{ $invoice->invoice_code }}" title="View invoice"><x-icon name="eye" class="h-4 w-4" /></a></td></tr>@endforeach
            </tbody></table></div><div class="border-t border-slate-100 p-4">{{ $invoices->links() }}</div>
        @else<div class="px-6 py-14 text-center"><h3 class="font-semibold text-slate-900">No invoices found</h3><p class="mt-1 text-sm text-slate-500">Try changing your search or filters.</p></div>@endif
    </div>
</div>
@endsection
