@extends('layouts.app')

@section('title', 'Medical Records')
@section('description', 'Find a patient and review their medical record and visit history.')

@section('content')
<div class="space-y-6">
    @unless(($activeRole ?? null)?->name === 'Doctor')
        <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
            <div class="flex items-center gap-4">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#117D73] text-white shadow-sm">
                    <x-icon name="file-heart" class="h-6 w-6" />
                </span>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Medical Records</h2>
                    <p class="mt-1 text-sm text-slate-600">Find a patient to review their longitudinal record and clinical history.</p>
                </div>
            </div>
        </div>
    @endunless

    <form method="GET" action="{{ route('role.medical-records.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
        <div class="relative min-w-0 flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ $search }}" class="input-control pl-9" placeholder="Search patient name or code">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary inline-flex items-center gap-2 whitespace-nowrap">
                <x-icon name="search" class="h-4 w-4" /> Search
            </button>
            <a href="{{ route('role.medical-records.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary whitespace-nowrap">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($patients->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4">Patient Name</th>
                            <th class="px-5 py-4">Patient Code</th>
                            <th class="px-5 py-4">Blood Group</th>
                            <th class="px-5 py-4">Last Visit</th>
                            <th class="px-5 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($patients as $patient)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[linear-gradient(135deg,#dff5f3,#dbeafe)] text-sm font-bold text-[#117D73]">{{ strtoupper(substr(trim($patient->full_name ?: 'P'), 0, 1)) }}</span>
                                        <span class="font-semibold text-slate-800">{{ $patient->full_name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4"><span class="font-mono text-xs font-semibold text-slate-700">{{ $patient->patient_code }}</span></td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $patient->medicalRecord?->bloodGroupOption?->label ?: $patient->medicalRecord?->bloodGroupOption?->value ?: 'Not recorded' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $patient->last_visit_date ? \Illuminate\Support\Carbon::parse($patient->last_visit_date)->format('M d, Y') : 'No visits recorded' }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end">
                                        <a href="{{ route('role.medical-records.show', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]) }}" class="icon-button" aria-label="View medical record for {{ $patient->full_name }}" title="View medical record">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($patients->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $patients->links() }}</div>
            @endif
        @else
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E9F5F4] text-[#117D73]"><x-icon name="file-heart" class="h-6 w-6" /></span>
                <h3 class="mt-4 font-semibold text-slate-900">No patients found</h3>
                <p class="mt-1 text-sm text-slate-500">Try another name or patient code.</p>
            </div>
        @endif
    </div>
</div>
@endsection
