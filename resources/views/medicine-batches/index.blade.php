@extends('layouts.app')

@section('title', 'Medicine Batches')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#117D73]">ZENVORA Pharmacy</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#07345F]">Medicine Batch &amp; Expiry Tracking</h1>
            <p class="mt-1 text-sm text-slate-500">Monitor batch inventory, expiry dates, and remaining quantities.</p>
        </div>

        @can('medicines.expiry.manage')
            <a href="{{ route('role.medicine-batches.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary inline-flex items-center gap-2">
                <x-icon name="plus" class="h-4 w-4" /> Add Batch
            </a>
        @endcan
    </div>

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <div class="surface-card p-4"><p class="text-xs text-slate-500">Total Batches</p><p class="mt-1 text-2xl font-bold text-[#07345F]">{{ $totalBatches }}</p></div>
        <div class="surface-card p-4"><p class="text-xs text-slate-500">Expired</p><p class="mt-1 text-2xl font-bold text-rose-700">{{ $expiredBatches }}</p></div>
        <div class="surface-card p-4"><p class="text-xs text-slate-500">Urgent</p><p class="mt-1 text-2xl font-bold text-amber-700">{{ $urgentBatches }}</p></div>
        <div class="surface-card p-4"><p class="text-xs text-slate-500">Warning</p><p class="mt-1 text-2xl font-bold text-yellow-700">{{ $warningBatches }}</p></div>
    </div>

    <div class="surface-card p-5">
        <form method="GET" action="{{ route('role.medicine-batches.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="grid gap-4 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-4">
                <label for="batch-search" class="field-label">Search</label>
                <input id="batch-search" type="search" name="search" value="{{ request('search') }}" class="input-control" placeholder="Batch number or medicine">
            </div>
            <div class="lg:col-span-3">
                <label for="batch-medicine" class="field-label">Medicine</label>
                <select id="batch-medicine" name="medicine" class="input-control">
                    <option value="">All Medicines</option>
                    @foreach ($medicines as $medicine)
                        <option value="{{ $medicine->id }}" @selected((string) request('medicine') === (string) $medicine->id)>{{ $medicine->medicine_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-3">
                <label for="expiry-status" class="field-label">Expiry Status</label>
                <select id="expiry-status" name="expiry_status" class="input-control">
                    <option value="">All Expiry Statuses</option>
                    <option value="expired" @selected(request('expiry_status') === 'expired')>Expired</option>
                    <option value="urgent" @selected(request('expiry_status') === 'urgent')>Urgent: 30 days or less</option>
                    <option value="warning" @selected(request('expiry_status') === 'warning')>Warning: 31–90 days</option>
                    <option value="safe" @selected(request('expiry_status') === 'safe')>Safe: More than 90 days</option>
                </select>
            </div>
            <div class="flex gap-2 lg:col-span-2">
                <button type="submit" class="btn-primary w-full">Apply</button>
                <a href="{{ route('role.medicine-batches.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary w-full text-center">Clear</a>
            </div>
        </form>
    </div>

    <div class="surface-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Medicine</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Batch</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Expiry</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Remaining</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($batches as $batch)
                        @php
                            $expiry = \Carbon\Carbon::parse($batch->expiry_date)->startOfDay();
                            $today = now()->startOfDay();
                            $days = $today->lt($expiry) ? (int) $today->diffInDays($expiry, false) : null;
                            if ($expiry->lt($today)) { $key = 'expired'; $label = 'Expired'; }
                            elseif ($days <= 30) { $key = 'urgent'; $label = 'Urgent'; }
                            elseif ($days <= 90) { $key = 'warning'; $label = 'Warning'; }
                            else { $key = 'safe'; $label = 'Safe'; }
                        @endphp
                        <tr>
                            <td class="px-5 py-4"><p class="font-medium text-[#07345F]">{{ $batch->medicine->medicine_name }}</p><p class="text-xs text-slate-500">{{ $batch->medicine->medicine_code }}</p></td>
                            <td class="px-5 py-4"><a href="{{ route('role.medicine-batches.show', ['roleSlug' => request()->route('roleSlug'), 'batch' => $batch->id]) }}" class="font-medium text-[#07345F]">{{ $batch->batch_number }}</a></td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $batch->expiry_date->format('M d, Y') }}</td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ number_format((float) $batch->quantity_remaining, 3) }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $key === 'expired' ? 'bg-rose-50 text-rose-700' : ($key === 'urgent' ? 'bg-amber-50 text-amber-700' : ($key === 'warning' ? 'bg-yellow-50 text-yellow-700' : 'bg-emerald-50 text-emerald-700')) }}">{{ $label }}</span>
                            </td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('role.medicine-batches.show', ['roleSlug' => request()->route('roleSlug'), 'batch' => $batch->id]) }}" class="icon-button" title="View batch"><x-icon name="eye" class="h-4 w-4" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No medicine batches found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($batches->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $batches->links() }}</div>
        @endif
    </div>
</div>
@endsection
