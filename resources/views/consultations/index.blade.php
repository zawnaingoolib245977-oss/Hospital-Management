@extends('layouts.app')

@section('title', 'Consultation Records')
@section('description', 'Review consultation records across the hospital.')

@section('content')
@php
    $consultationPaginator = $consultations;
    $consultationRecords = method_exists($consultationPaginator, 'getCollection')
        ? $consultationPaginator->getCollection()
        : $consultationPaginator;
@endphp

<div class="space-y-6">
    @unless(($activeRole ?? null)?->name === 'Doctor')
        <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
            <div class="flex items-center gap-4">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#117D73] text-white shadow-sm">
                    <x-icon name="stethoscope" class="h-6 w-6" />
                </span>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Consultation Records</h2>
                    <p class="mt-1 text-sm text-slate-600">Review patient consultations and their assigned doctors.</p>
                </div>
            </div>
        </div>
    @endunless

    <form method="GET" action="{{ route('role.consultations.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
        <div class="relative min-w-0 flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ $search ?? request('search') }}" class="input-control pl-9" placeholder="Search by consultation code, patient or doctor">
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary inline-flex items-center gap-2 whitespace-nowrap">
                <x-icon name="filter" class="h-4 w-4" /> Search
            </button>
            <a href="{{ route('role.consultations.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary whitespace-nowrap">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($consultationRecords->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4">#</th>
                            <th class="px-5 py-4">Consultation Code</th>
                            <th class="px-5 py-4">Patient Name</th>
                            <th class="px-5 py-4">Doctor Name</th>
                            <th class="px-5 py-4">Consultation Date</th>
                            <th class="px-5 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($consultationRecords as $index => $consultation)
                            @php
                                $patient = $consultation->patientVisit?->patient;
                                $doctor = $consultation->doctorProfile;
                                $patientInitial = strtoupper(substr(trim($patient?->full_name ?: 'P'), 0, 1));
                                $doctorName = $doctor?->staff?->user?->name
                                    ?: ($doctor?->staff?->full_name ?: 'Unknown Doctor');
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 text-sm text-slate-500">{{ method_exists($consultationPaginator, 'firstItem') ? $consultationPaginator->firstItem() + $index : $index + 1 }}</td>
                                <td class="px-5 py-4">
                                    <span class="font-mono text-xs font-semibold text-slate-700">{{ $consultation->consultation_code }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[linear-gradient(135deg,#dff5f3,#dbeafe)] text-sm font-bold text-[#117D73]">{{ $patientInitial }}</span>
                                        <div>
                                            <p class="font-semibold text-slate-800">{{ $patient?->full_name ?: 'Unknown Patient' }}</p>
                                            <p class="text-xs text-slate-500">{{ $patient?->patient_code ?: '—' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $doctorName }}</td>
                                <td class="px-5 py-4 text-sm font-semibold text-slate-800">
                                    {{ $consultation->consulted_at ? $consultation->consulted_at->format('M d, Y g:i A') : '—' }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    @can('consultations.view')
                                        <a href="{{ route('role.consultations.show', ['roleSlug' => request()->route('roleSlug'), 'consultation' => $consultation->id]) }}" class="icon-button" title="View consultation details">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (method_exists($consultationPaginator, 'links'))
                <div class="border-t border-slate-100 px-5 py-4">{{ $consultationPaginator->links() }}</div>
            @endif
        @else
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E9F5F4] text-[#117D73]">
                    <x-icon name="stethoscope" class="h-6 w-6" />
                </span>
                <h3 class="mt-4 font-semibold text-slate-900">No consultation records found</h3>
                <p class="mt-1 text-sm text-slate-500">Adjust the search filter to find other records.</p>
            </div>
        @endif
    </div>
</div>
@endsection
