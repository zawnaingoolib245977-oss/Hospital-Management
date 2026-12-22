@extends('layouts.app')
@section('title', 'Create Invoice')
@section('description', 'Create an invoice from eligible completed billing sources.')
@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Create Invoice</h2>
                <p class="mt-1 text-sm text-slate-600">Only completed consultations and completed dispensing records are available.</p>
            </div>
            <a href="{{ route('role.invoices.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary shrink-0">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Back to Invoice
            </a>
        </div>
    </div>
    <form method="GET" class="surface-card flex items-end gap-3 p-4"><input class="input-control min-w-0 flex-1" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Patient name, patient code or visit code" aria-label="Search"><input class="input-control w-40 shrink-0" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" aria-label="From date"><input class="input-control w-40 shrink-0" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" aria-label="To date"><button class="btn-primary shrink-0" type="submit">Search</button></form>
    <div class="surface-card divide-y divide-slate-100">
        @forelse($visits as $visit)
            @php($unbilledConsultation = $visit->consultation && !$visit->consultation->invoiceItem)
            @php($unbilledDispensing = $visit->consultation?->prescription?->dispensing?->items?->filter(fn($item) => !$item->invoiceItem) ?? collect())
            <div class="flex flex-col gap-4 p-5 md:flex-row md:items-center md:justify-between"><div><div class="font-semibold text-slate-900">{{ $visit->patient?->full_name }} <span class="text-sm font-normal text-slate-500">{{ $visit->patient?->patient_code }}</span></div><p class="mt-1 text-sm text-slate-600">{{ $visit->visit_code }} · {{ $visit->visit_date?->format('M d, Y') }} · {{ $visit->consultation?->doctorProfile?->staff?->full_name ?? 'Attending doctor' }}</p><p class="mt-1 text-xs text-slate-500">{{ $unbilledConsultation ? 'Consultation fee included' : '' }}{{ $unbilledConsultation && $unbilledDispensing->isNotEmpty() ? ' · ' : '' }}{{ $unbilledDispensing->count() }} completed dispensing item(s)</p></div><form method="POST" action="{{ route('role.invoices.store', ['roleSlug' => request()->route('roleSlug')]) }}">@csrf<input type="hidden" name="patient_visit_id" value="{{ $visit->id }}"><button class="btn-primary whitespace-nowrap">Create Invoice</button></form></div>
        @empty<div class="px-6 py-14 text-center"><h3 class="font-semibold text-slate-900">No billable visits</h3><p class="mt-1 text-sm text-slate-500">Completed visits with unbilled consultation or dispensing charges will appear here.</p></div>@endforelse
        @if($visits->isNotEmpty())<div class="p-4">{{ $visits->links() }}</div>@endif
    </div>
</div>
@endsection
