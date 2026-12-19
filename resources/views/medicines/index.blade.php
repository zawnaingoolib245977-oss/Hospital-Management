@extends('layouts.app')

@section('title', 'Medicine Catalog')

@section('content')
@php
    $catalogClearParameters = ['roleSlug' => request()->route('roleSlug')];
    if ($prescriptionReturnUrl) {
        $catalogClearParameters['prescription_context'] = request('prescription_context');
    }
@endphp
<div class="space-y-6">
    @if ($prescriptionReturnUrl)
        <a href="{{ $prescriptionReturnUrl }}" class="btn-secondary inline-flex items-center gap-2">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to Prescription
        </a>
    @endif
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <!-- <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#117D73]">ZENVORA Administration</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#07345F]">Medicine Catalog</h1>
            <p class="mt-1 text-sm text-slate-500">Manage medicines, categories, pricing reference levels, and availability.</p>
        </div> -->

        @can('medicines.manage')
            <a href="{{ route('role.medicines.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary inline-flex items-center gap-2">
                <x-icon name="plus" class="h-4 w-4" /> Add Medicine
            </a>
        @endcan
    </div>

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-3">
        <div class="surface-card p-4"><p class="text-xs text-slate-500">Total Medicines</p><p class="mt-1 text-2xl font-bold text-[#07345F]">{{ $totalMedicines }}</p></div>
        <div class="surface-card p-4"><p class="text-xs text-slate-500">Active</p><p class="mt-1 text-2xl font-bold text-emerald-700">{{ $activeMedicines }}</p></div>
        <div class="surface-card p-4"><p class="text-xs text-slate-500">Inactive</p><p class="mt-1 text-2xl font-bold text-slate-700">{{ $inactiveMedicines }}</p></div>
    </div>

    <div class="surface-card p-5">
        <form method="GET" action="{{ route('role.medicines.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="grid gap-4 lg:grid-cols-12 lg:items-end">
            @if ($prescriptionReturnUrl)
                <input type="hidden" name="prescription_context" value="{{ request('prescription_context') }}">
            @endif
            <div class="lg:col-span-5">
                <label for="medicine-search" class="field-label">Search</label>
                <input id="medicine-search" type="search" name="search" value="{{ request('search') }}" class="input-control" placeholder="Code, name, generic, brand, or category">
            </div>
            <div class="lg:col-span-3">
                <label for="medicine-category" class="field-label">Category</label>
                <select id="medicine-category" name="category" class="input-control">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="medicine-status" class="field-label">Status</label>
                <select id="medicine-status" name="status" class="input-control">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="flex gap-2 lg:col-span-2">
                <button type="submit" class="btn-primary w-full">Search</button>
                <a href="{{ route('role.medicines.index', $catalogClearParameters) }}" class="btn-secondary w-full text-center">Clear</a>
            </div>
        </form>
    </div>

    <div class="surface-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50"><tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Medicine</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Category</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Unit</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Reorder</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-slate-500">Status</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-slate-500">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($medicines as $medicine)
                        <tr>
                            <td class="px-5 py-4"><a href="{{ route('role.medicines.show', ['roleSlug' => request()->route('roleSlug'), 'medicine' => $medicine->id]) }}" class="font-medium text-[#07345F]">{{ $medicine->medicine_name }}</a><p class="text-xs text-slate-500">{{ $medicine->medicine_code }}</p></td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $medicine->category ?: '—' }}</td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $medicine->unit_of_measure }}</td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ number_format((float) $medicine->reorder_level, 3) }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $medicine->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $medicine->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('role.medicines.show', ['roleSlug' => request()->route('roleSlug'), 'medicine' => $medicine->id]) }}" class="icon-button" title="View medicine"><x-icon name="eye" class="h-4 w-4" /></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No medicines found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($medicines->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $medicines->links() }}</div>
        @endif
    </div>
</div>
@endsection
