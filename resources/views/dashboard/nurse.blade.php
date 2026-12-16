@extends('layouts.app')

@section('title', 'Nurse Dashboard')
@section('description', 'Today’s patient queue and vital signs.')

@section('content')
<div class="space-y-6">
    <section class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-[#117D73]">Nurse Workspace</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900">Today’s Patient Queue</h1>
                <p class="mt-1 text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($todayDate)->format('l, M j, Y') }}</p>
            </div>
            <a href="{{ route('role.patient-visits.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Open Queue</a>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-3 sm:grid-cols-5" aria-label="Today's queue summary">
        @foreach (['total' => 'Total', 'waiting' => 'Waiting', 'in_consultation' => 'In Consultation', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $key => $label)
            <article class="surface-card p-4">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold text-[#07345F]">{{ $queueSummary[$key] ?? 0 }}</p>
            </article>
        @endforeach
    </section>

    <section class="surface-card overflow-hidden">
        @if ($todayQueue->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left">
                    <thead><tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-4">Queue</th><th class="px-5 py-4">Patient</th><th class="px-5 py-4">Doctor</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Checked In</th><th class="px-5 py-4 text-right">Vital Signs</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($todayQueue as $visit)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 font-semibold text-[#117D73]">{{ $visit->queue_number ?: '—' }}</td>
                                <td class="px-5 py-4"><p class="font-semibold text-slate-800">{{ $visit->patient?->full_name ?: 'Unknown Patient' }}</p><p class="text-xs text-slate-500">{{ $visit->patient?->patient_code ?: '—' }}</p></td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $visit->doctorProfile?->staff?->name ?: $visit->doctorProfile?->staff?->full_name ?: '—' }}</td>
                                <td class="px-5 py-4 text-sm">{{ $visit->statusOption?->label ?: $visit->statusOption?->value ?: '—' }}</td>
                                <td class="px-5 py-4 text-sm">{{ $visit->checked_in_at?->format('g:i A') ?: '—' }}</td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('role.patient-visits.vitals.show', ['roleSlug' => request()->route('roleSlug'), 'patientVisit' => $visit->id]) }}" class="btn-secondary inline-flex items-center justify-center gap-2 whitespace-nowrap">
                                        @if ($visit->statusOption?->key === 'completed')
                                            <x-icon name="eye" class="h-4 w-4" />
                                            View Vitals
                                        @elseif ($visit->consultation?->vitals_recorded_at)
                                            <x-icon name="eye" class="h-4 w-4" />
                                            View / Update
                                        @else
                                            Record Vitals
                                        @endif
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (method_exists($todayQueue, 'links'))
                <div class="border-t border-slate-100 px-5 py-4">{{ $todayQueue->links() }}</div>
            @endif
        @else
            <div class="px-6 py-12 text-center text-sm text-slate-500">There are no patient visits in today’s queue.</div>
        @endif
    </section>
</div>
@endsection
