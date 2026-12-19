@extends('layouts.app')

@section('title', 'Prescriptions')
@section('description', 'Review prescriptions issued by hospital doctors.')

@section('content')
@php
    $prescriptionPaginator = $prescriptions;
    $prescriptionRecords = method_exists($prescriptionPaginator, 'getCollection')
        ? $prescriptionPaginator->getCollection()
        : $prescriptionPaginator;
@endphp

<!-- <div class="space-y-6">
    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex items-center gap-4">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#117D73] text-white shadow-sm">
                <x-icon name="file-heart" class="h-6 w-6" />
            </span>
            <div>
                <h2 class="text-lg font-bold text-slate-900">Prescriptions</h2>
                <p class="mt-1 text-sm text-slate-600">Review prescription records and their prescribed medicines.</p>
            </div>
        </div>
    </div> -->

    <form method="GET" action="{{ route('role.prescriptions.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
        <div class="relative min-w-0 flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="search" value="{{ $search ?? request('search') }}" class="input-control pl-9" placeholder="Search by prescription code, patient, consultation or doctor">
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary inline-flex items-center gap-2 whitespace-nowrap">
                @if (request()->route('roleSlug') !== 'doctor')
                    <x-icon name="filter" class="h-4 w-4" />
                @endif
                Search
            </button>
            <a href="{{ route('role.prescriptions.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary whitespace-nowrap">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($prescriptionRecords->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4">#</th>
                            <th class="px-5 py-4">Prescription</th>
                            <th class="px-5 py-4">Patient Name</th>
                            <th class="px-5 py-4">Doctor Name</th>
                            <th class="px-5 py-4">Consultation</th>
                            <th class="px-5 py-4">Prescribed At</th>
                            <th class="px-5 py-4">Status</th>
                            <th class="px-5 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($prescriptionRecords as $index => $prescription)
                            @php
                                $visit = $prescription->consultation?->patientVisit;
                                $patient = $prescription->patient ?: $visit?->patient;
                                $doctor = $prescription->doctorProfile;
                                $patientInitial = strtoupper(substr(trim($patient?->full_name ?: 'P'), 0, 1));
                                $doctorName = $doctor?->staff?->user?->name
                                    ?: ($doctor?->staff?->full_name ?: 'Unknown Doctor');
                                $statusKey = $prescription->statusOption?->key;
                                $statusLabel = $prescription->statusOption?->label
                                    ?: ucfirst(str_replace('-', ' ', (string) $statusKey));
                                $statusClasses = match ($statusKey) {
                                    'active' => 'bg-emerald-50 text-emerald-700',
                                    'inactive', 'archived' => 'bg-slate-100 text-slate-700',
                                    'pending' => 'bg-amber-50 text-amber-700',
                                    'rejected' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-sky-50 text-sky-700',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 text-sm text-slate-500">{{ method_exists($prescriptionPaginator, 'firstItem') ? $prescriptionPaginator->firstItem() + $index : $index + 1 }}</td>
                                <td class="px-5 py-4">
                                    <span class="font-mono text-xs font-semibold text-slate-700">{{ $prescription->prescription_code }}</span>
                                    <p class="mt-1 text-xs text-slate-500">{{ $prescription->items->count() }} {{ \Illuminate\Support\Str::plural('medicine', $prescription->items->count()) }}</p>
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
                                <td class="px-5 py-4">
                                    <span class="font-mono text-xs text-slate-600">{{ $prescription->consultation?->consultation_code ?: '—' }}</span>
                                    <p class="mt-1 text-xs text-slate-500">{{ $visit?->visit_code ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm font-semibold text-slate-800">
                                    {{ $prescription->prescribed_at ? $prescription->prescribed_at->format('M d, Y g:i A') : '—' }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
                                        {{ $statusLabel ?: '—' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    @can('prescriptions.view')
                                        <a href="{{ route('role.prescriptions.show', ['roleSlug' => request()->route('roleSlug'), 'prescription' => $prescription->id]) }}" class="icon-button" title="View prescription">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (method_exists($prescriptionPaginator, 'links'))
                <div class="border-t border-slate-100 px-5 py-4">{{ $prescriptionPaginator->links() }}</div>
            @endif
        @else
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E9F5F4] text-[#117D73]">
                    <x-icon name="file-heart" class="h-6 w-6" />
                </span>
                <h3 class="mt-4 font-semibold text-slate-900">No prescriptions found</h3>
                <p class="mt-1 text-sm text-slate-500">Prescriptions created for completed consultations will appear here.</p>
            </div>
        @endif
    </div>
</div>
@endsection
