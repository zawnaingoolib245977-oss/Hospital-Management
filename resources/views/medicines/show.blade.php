@extends('layouts.app')

@section('title', 'Medicine Details')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('role.medicines.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-[#07345F]">
                <x-icon name="arrow-left" class="h-4 w-4" /> Back to Medicines
            </a>
            <h1 class="mt-4 text-xl font-bold text-slate-900">{{ $medicine->medicine_name }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $medicine->medicine_code }}</p>
        </div>

        @can('medicines.manage')
            <div class="flex gap-2">
                <a href="{{ route('role.medicines.edit', ['roleSlug' => request()->route('roleSlug'), 'medicine' => $medicine->id]) }}" class="btn-primary inline-flex items-center gap-2">
                    <x-icon name="pencil" class="h-4 w-4" /> Edit Medicine
                </a>

                @if ($medicine->is_active)
                    <form method="POST" action="{{ route('role.medicines.deactivate', ['roleSlug' => request()->route('roleSlug'), 'medicine' => $medicine->id]) }}" onsubmit="return confirm('Deactivate this medicine?')">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn-secondary text-amber-700">Deactivate</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('role.medicines.reactivate', ['roleSlug' => request()->route('roleSlug'), 'medicine' => $medicine->id]) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn-secondary text-emerald-700">Reactivate</button>
                    </form>
                @endif
            </div>
        @endcan
    </div>

    <div class="surface-card overflow-hidden">
        <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-5">
            <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $medicine->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                {{ $medicine->is_active ? 'Active' : 'Inactive' }}
            </span>
        </div>

        <dl class="grid gap-6 p-6 sm:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Generic Name</dt><dd class="mt-2 text-sm text-slate-800">{{ $medicine->generic_name ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Brand Name</dt><dd class="mt-2 text-sm text-slate-800">{{ $medicine->brand_name ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Category</dt><dd class="mt-2 text-sm text-slate-800">{{ $medicine->category ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Dosage Form</dt><dd class="mt-2 text-sm text-slate-800">{{ $medicine->dosage_form ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Strength</dt><dd class="mt-2 text-sm text-slate-800">{{ $medicine->strength ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Unit of Measure</dt><dd class="mt-2 text-sm text-slate-800">{{ $medicine->unit_of_measure }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Reorder Level</dt><dd class="mt-2 text-sm text-slate-800">{{ number_format((float) $medicine->reorder_level, 3) }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase text-slate-400">Description</dt><dd class="mt-2 text-sm text-slate-800">{{ $medicine->description ?: '—' }}</dd></div>
        </dl>
    </div>
</div>
@endsection
