@extends('layouts.app')

@section('title', 'Patient Queue')
@section('description', 'Review checked-in patient visits in the queue.')

@section('content')
@php
    $queuePaginator = $patientqueues;
    $queueVisits = method_exists($queuePaginator, 'getCollection')
        ? $queuePaginator->getCollection()
        : $queuePaginator;
    $roleSlug = request()->route('roleSlug');
@endphp

<div class="space-y-6">
    @unless ($isDoctorScoped)
        <!-- <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Patient Queue</h2>
            <p class="mt-1 text-sm text-slate-600">Review patient visits for {{ $selectedVisitDate ?: $todayDate }}.</p>
        </div> -->

        <section class="grid grid-cols-2 gap-3 sm:grid-cols-5" aria-label="Today's queue summary">
            @foreach (['total' => 'Total', 'waiting' => 'Waiting', 'in_consultation' => 'In Consultation', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $key => $label)
                <article class="surface-card p-4">
                    <p class="text-sm text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-bold text-[#07345F]">{{ $queueSummary[$key] ?? 0 }}</p>
                </article>
            @endforeach
        </section>
    @endunless

    <form method="GET" action="{{ route('role.patient-visits.index', ['roleSlug' => $roleSlug]) }}" class="{{ $isDoctorScoped ? 'surface-card flex flex-wrap items-center gap-3 p-4' : 'surface-card flex flex-nowrap items-center gap-3 overflow-x-auto p-4' }}">
        <input type="search" name="search" value="{{ $search }}" class="input-control {{ $isDoctorScoped ? 'min-w-0 flex-1 basis-56' : 'min-w-[14rem] flex-1' }}" placeholder="Search patient or visit code" aria-label="Search patient or visit code">
        <input type="date" name="visit_date" value="{{ $selectedVisitDate }}" class="input-control {{ $isDoctorScoped ? 'w-full sm:w-auto sm:min-w-[11rem]' : 'w-44 flex-none' }}" aria-label="Visit date">
        <select name="status" class="input-control {{ $isDoctorScoped ? 'w-full sm:w-auto sm:min-w-[12rem]' : 'w-48 flex-none' }}" aria-label="Visit status">
            <option value="">All statuses</option>
            @foreach ($visitStatuses as $status)
                <option value="{{ $status->key }}" @selected($selectedStatus === $status->key)>{{ $status->label ?: $status->value }}</option>
            @endforeach
        </select>
        @unless ($isDoctorScoped)
            <select name="doctor_profile_id" class="input-control w-52 flex-none" aria-label="Doctor">
                <option value="">All doctors</option>
                @foreach ($doctors as $doctor)
                    <option value="{{ $doctor->id }}" @selected((string) $selectedDoctorProfileId === (string) $doctor->id)>
                        {{ $doctor->staff?->name ?: $doctor->staff?->full_name ?: 'Doctor '.$doctor->id }}
                    </option>
                @endforeach
            </select>
        @endunless
        <div class="{{ $isDoctorScoped ? 'flex flex-wrap items-center gap-2 sm:ml-auto' : 'flex flex-none gap-2' }}">
            <button type="submit" class="btn-primary whitespace-nowrap">Search</button>
            <a href="{{ route('role.patient-visits.index', ['roleSlug' => $roleSlug]) }}" class="btn-secondary whitespace-nowrap">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($queueVisits->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left">
                    <thead><tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-4">Queue</th><th class="px-5 py-4">Visit</th><th class="px-5 py-4">Patient</th><th class="px-5 py-4">Doctor</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Checked In</th><th class="px-5 py-4 text-right">Action</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($queueVisits as $visit)
                            @php
                                $visitStatusKey = $visit->statusOption?->key;
                                $visitStatusLabel = $visit->statusOption?->label ?: $visit->statusOption?->value ?: '—';
                                $visitStatusClasses = match ($visitStatusKey) {
                                    'waiting' => 'bg-amber-50 text-amber-700',
                                    'in_consultation' => 'bg-indigo-50 text-indigo-700',
                                    'completed' => 'bg-emerald-50 text-emerald-700',
                                    'cancelled' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 font-semibold text-[#117D73]">{{ $visit->queue_number ?: '—' }}</td>
                                <td class="px-5 py-4 font-mono text-xs">{{ $visit->visit_code }}</td>
                                <td class="px-5 py-4"><p class="font-semibold text-slate-800">{{ $visit->patient?->full_name ?: 'Unknown Patient' }}</p><p class="text-xs text-slate-500">{{ $visit->patient?->patient_code ?: '—' }}</p></td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $visit->doctorProfile?->staff?->name ?: $visit->doctorProfile?->staff?->full_name ?: '—' }}</td>
                                <td class="px-5 py-4 text-sm"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $visitStatusClasses }}">{{ $visitStatusLabel }}</span></td>
                                <td class="px-5 py-4 text-sm">{{ $visit->checked_in_at?->format('g:i A') ?: '—' }}</td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                    @can('viewVitals', $visit)
                                        <a href="{{ route('role.patient-visits.vitals.show', ['roleSlug' => $roleSlug, 'patientVisit' => $visit->id]) }}" class="btn-secondary whitespace-nowrap">Vital Signs</a>
                                    @endcan
                                    @if ($isDoctorScoped && $visit->statusOption?->key === 'waiting')
                                        @can('start', [\App\Models\Consultation::class, $visit])
                                            <form method="POST" action="{{ route('role.consultations.start', ['roleSlug' => $roleSlug, 'patientVisit' => $visit->id]) }}">
                                                @csrf
                                                <button type="submit" class="btn-primary whitespace-nowrap">Start Consultation</button>
                                            </form>
                                        @endcan
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (method_exists($queuePaginator, 'links'))
                <div class="border-t border-slate-100 px-5 py-4">{{ $queuePaginator->links() }}</div>
            @endif
        @else
            <div class="px-6 py-12 text-center text-sm text-slate-500">No patient visits match these filters.</div>
        @endif
    </div>
</div>
@endsection
