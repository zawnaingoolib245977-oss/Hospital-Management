@extends('layouts.app')

@section('title', 'Medicine Batch Details')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Batch {{ $batch->batch_number }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $batch->medicine->medicine_name }} — {{ $batch->medicine->medicine_code }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('medicines.expiry.manage')
                <a href="{{ route('role.medicine-batches.edit', ['roleSlug' => request()->route('roleSlug'), 'batch' => $batch->id]) }}" class="btn-primary inline-flex items-center gap-2">
                    <x-icon name="pencil" class="h-4 w-4" /> Edit Batch
                </a>
            @endcan
            <a href="{{ route('role.medicine-batches.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary inline-flex items-center gap-2">
                <x-icon name="arrow-left" class="h-4 w-4" /> Back to Batches
            </a>
        </div>
    </div>

    <div class="surface-card overflow-hidden">
        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-5">
            <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $expiry['key'] === 'expired' ? 'bg-rose-50 text-rose-700' : ($expiry['key'] === 'urgent' ? 'bg-amber-50 text-amber-700' : ($expiry['key'] === 'warning' ? 'bg-yellow-50 text-yellow-700' : 'bg-emerald-50 text-emerald-700')) }}">
                {{ $expiry['label'] }}
            </span>
        </div>

        <dl class="grid gap-6 p-6 sm:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Medicine</dt><dd class="mt-2 text-sm text-slate-800">{{ $batch->medicine->medicine_name }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Batch Number</dt><dd class="mt-2 text-sm text-slate-800">{{ $batch->batch_number }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Manufacturing Date</dt><dd class="mt-2 text-sm text-slate-800">{{ $batch->manufacturing_date?->format('M d, Y') ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Expiry Date</dt><dd class="mt-2 text-sm text-slate-800">{{ $batch->expiry_date->format('M d, Y') }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Purchase Price</dt><dd class="mt-2 text-sm text-slate-800"><x-currency-amount :amount="$batch->purchase_price" /></dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Selling Price</dt><dd class="mt-2 text-sm text-slate-800"><x-currency-amount :amount="$batch->selling_price" /></dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Quantity Received</dt><dd class="mt-2 text-sm text-slate-800">{{ number_format((float) $batch->quantity_received, 3) }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Remaining Quantity</dt><dd class="mt-2 text-sm text-slate-800">{{ number_format((float) $batch->quantity_remaining, 3) }}</dd></div>
        </dl>
    </div>
</div>
@endsection
