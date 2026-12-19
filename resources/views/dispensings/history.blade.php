@extends('layouts.app')

@section('title', 'Dispensing History')
@section('description', 'Review previously dispensed prescriptions and their dispensing details.')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-[#117D73]">Pharmacy</p>
        <h1 class="mt-1 text-xl font-bold text-slate-900">Dispensing History</h1>
        <p class="mt-1 text-sm text-slate-600">Previously recorded dispensing transactions and their medicine batch details.</p>
    </div>

    <div class="surface-card overflow-hidden">
        @if ($dispensings->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4">Dispensed At</th>
                            <th class="px-5 py-4">Prescription</th>
                            <th class="px-5 py-4">Patient</th>
                            <th class="px-5 py-4">Pharmacist</th>
                            <th class="px-5 py-4">Medicines Dispensed</th>
                            <th class="px-5 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dispensings as $dispensing)
                            @php
                                $prescription = $dispensing->prescription;
                                $patient = $prescription?->patient ?: $prescription?->consultation?->patientVisit?->patient;
                            @endphp
                            <tr class="align-top hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{{ $dispensing->dispensed_at?->format('M d, Y g:i A') ?: '—' }}</td>
                                <td class="px-5 py-4">
                                    @if ($prescription && auth()->user()->can('prescriptions.view'))
                                        <a href="{{ route('role.prescriptions.show', ['roleSlug' => request()->route('roleSlug'), 'prescription' => $prescription->id]) }}" class="font-mono text-xs font-semibold text-[#117D73] hover:underline">{{ $prescription->prescription_code }}</a>
                                    @elseif ($prescription)
                                        <span class="font-mono text-xs font-semibold text-slate-700">{{ $prescription->prescription_code }}</span>
                                    @else
                                        <span class="font-mono text-xs text-slate-500">Unavailable</span>
                                    @endif
                                    <p class="mt-1 font-mono text-xs text-slate-500">{{ $dispensing->dispensing_code }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-sm font-semibold text-slate-800">{{ $patient?->full_name ?: 'Unknown Patient' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $patient?->patient_code ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $dispensing->dispenser?->name ?: 'Unknown Pharmacist' }}</td>
                                <td class="px-5 py-4">
                                    <ul class="space-y-2">
                                        @foreach ($dispensing->items as $item)
                                            @php($medicine = $item->medicine ?: $item->prescriptionItem?->medicine)
                                            <li class="text-sm text-slate-700">
                                                <span class="font-semibold">{{ $medicine?->medicine_name ?: 'Unknown medicine' }}</span>
                                                <span class="text-slate-500">— {{ rtrim(rtrim(number_format((float) $item->quantity_dispensed, 3, '.', ''), '0'), '.') }} {{ $medicine?->unit_of_measure }}</span>
                                                @if ($item->medicineBatch)
                                                    <span class="block text-xs text-slate-500">Batch {{ $item->medicineBatch->batch_number }} · Unit price <x-currency-amount :amount="$item->unit_price" /></span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">{{ $dispensing->statusOption?->label ?: $dispensing->statusOption?->value ?: 'Recorded' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $dispensings->links() }}</div>
        @else
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E9F5F4] text-[#117D73]"><x-icon name="history" class="h-6 w-6" /></span>
                <h2 class="mt-4 font-semibold text-slate-900">No dispensing records yet</h2>
                <p class="mt-1 text-sm text-slate-500">Completed dispensing transactions will appear here.</p>
            </div>
        @endif
    </div>
</div>
@endsection
