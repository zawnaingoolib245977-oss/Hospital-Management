@extends('layouts.app')

@section('title', 'Patient Management')
@section('description', 'Manage patient records and contact information.')

@section('content')
@php
    $patientPaginator = $patients ?? collect();
    $patientRecords = method_exists($patientPaginator, 'getCollection')
        ? $patientPaginator->getCollection()
        : $patientPaginator;
@endphp

<div class="space-y-6">
    @unless(($activeRole ?? null)?->name === 'Doctor')
    <div class="relative isolate overflow-hidden rounded-3xl border border-[#E2ECF3] bg-gradient-to-br from-[#F3F8FD] via-[#F8FBFE] to-[#EFF8F6] p-4 shadow-sm sm:p-6">
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 overflow-hidden">
        <svg class="absolute -right-20 -top-24 h-[420px] w-[520px] opacity-80" viewBox="0 0 520 420" fill="none" preserveAspectRatio="xMidYMid slice">
            <path d="M520 0H250C290 65 250 115 315 165C380 215 455 190 465 270C475 330 445 370 480 420H520V0Z" fill="#DCEBFA"/>
            <path d="M520 0H350C385 70 340 125 390 165C440 205 490 210 495 275C500 335 480 380 505 420H520V0Z" fill="#DDF0EB" opacity="0.85"/>
            <path d="M520 0H440C465 75 420 120 455 175C490 230 510 260 510 320V420H520V0Z" fill="#EAF3FA"/>
        </svg>
        <svg class="absolute -bottom-28 -left-24 h-[350px] w-[470px] opacity-75" viewBox="0 0 470 350" fill="none" preserveAspectRatio="xMidYMid slice">
            <path d="M0 350V190C65 130 130 145 185 195C240 245 290 260 345 225C400 190 435 220 470 255V350H0Z" fill="#E0EDF9"/>
            <path d="M0 350V265C75 205 140 220 195 265C250 310 310 315 365 280C410 250 445 270 470 295V350H0Z" fill="#DDF0EB" opacity="0.85"/>
        </svg>
    </div>

    <div class="relative z-10 space-y-6">
        @can('patients.create')
            <div class="flex justify-end">
                <a href="{{ route('role.patients.create', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-primary inline-flex items-center gap-2 whitespace-nowrap">
                    <x-icon name="plus" class="h-4 w-4" /> Add Patient
                </a>
            </div>
        @endcan

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="surface-card p-5">
                <p class="text-sm font-medium text-slate-500">Total Patients</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $totalPatients ?? 0 }}</p>
            </div>
            <div class="surface-card p-5">
                <p class="text-sm font-medium text-slate-500">Linked Accounts</p>
                <p class="mt-2 text-3xl font-bold text-sky-600">{{ $linkedPatients ?? 0 }}</p>
            </div>
            <div class="surface-card p-5">
                <p class="text-sm font-medium text-slate-500">Guest Records</p>
                <p class="mt-2 text-3xl font-bold text-amber-600">{{ $guestPatients ?? 0 }}</p>
            </div>
        </div>
    </div>
    </div>
    @endunless

    <form method="GET" action="{{ route('role.patients.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="surface-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
        <div class="min-w-0 flex-1">
            <input type="search" name="search" value="{{ request('search') }}" class="input-control" placeholder="Search name, code, phone or email">
        </div>

        <div class="w-full sm:w-52">
            <select name="gender" class="input-control w-full">
                <option value="">All Genders</option>
                @foreach (($genders ?? []) as $gender)
                    <option value="{{ $gender->id }}" @selected((string) request('gender') === (string) $gender->id)>
                        {{ $gender->label ?: $gender->value }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary whitespace-nowrap">Search</button>
            <a href="{{ route('role.patients.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary whitespace-nowrap">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($patientRecords->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-4">#</th>
                            <th class="px-5 py-4">Patient Code</th>
                            <th class="px-5 py-4">Full Name</th>
                            <th class="px-5 py-4">Gender</th>
                            <th class="px-5 py-4">Phone</th>
                            <th class="px-5 py-4">Email</th>
                            <th class="px-5 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($patientRecords as $index => $patient)
                            @php
                                $initial = strtoupper(substr(trim($patient->full_name ?: 'P'), 0, 1));
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 text-sm text-slate-500">{{ method_exists($patientPaginator, 'firstItem') ? $patientPaginator->firstItem() + $index : $index + 1 }}</td>
                                <td class="px-5 py-4"><span class="font-mono text-xs font-semibold text-slate-700">{{ $patient->patient_code }}</span></td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[linear-gradient(135deg,#dff5f3,#dbeafe)] text-sm font-bold text-[#117D73]">{{ $initial }}</span>
                                        <p class="font-semibold text-slate-800">{{ $patient->full_name }}</p>
                                    </div>
                                </td>
                                <td class="px-5 py-4"><span class="inline-flex rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">{{ $patient->genderOption?->label ?: $patient->genderOption?->value ?: '—' }}</span></td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $patient->phone ?: '—' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-600">{{ $patient->email ?: '—' }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-1.5">
                                        <a href="{{ route('role.patients.show', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]) }}" class="icon-button" title="View patient">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('patients.update')
                                            <a href="{{ route('role.patients.edit', ['roleSlug' => request()->route('roleSlug'), 'patient' => $patient->id]) }}" class="icon-button" title="Edit patient">
                                                <x-icon name="pencil" class="h-4 w-4" />
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (method_exists($patientPaginator, 'links'))
                <div class="border-t border-slate-100 px-5 py-4">{{ $patientPaginator->links() }}</div>
            @endif
        @else
            <div class="px-6 py-16 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[#E9F5F4] text-[#117D73]"><x-icon name="users" class="h-6 w-6" /></span>
                <h3 class="mt-4 font-semibold text-slate-900">No patients found</h3>
                <p class="mt-1 text-sm text-slate-500">Add a patient or adjust your filters.</p>
            </div>
        @endif
</div>
@endsection
