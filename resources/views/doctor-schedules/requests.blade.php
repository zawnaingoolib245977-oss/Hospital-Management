@extends('layouts.app')
@section('title', 'Doctor Schedule Requests')
@section('content')
<div class="surface-card space-y-4 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold">Doctor Leave and Specific Schedule Requests</h2>
        <a href="{{ route('role.doctor-schedule-history.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary inline-flex items-center gap-2">
            <x-icon name="activity" class="h-4 w-4" /> Schedule History
        </a>
    </div>
    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $errors->first() }}</div>
    @endif
    @foreach ($requests as $item)
        @php($doctorName = $item->doctorProfile?->staff?->user?->name ?? $item->doctorProfile?->staff?->full_name ?? 'Doctor')
        <div id="schedule-request-{{ $item->id }}" class="rounded-xl border border-slate-200 p-4">
            <div class="flex flex-wrap justify-between gap-3 text-sm">
                <div><strong>{{ $doctorName }}</strong> · {{ str_replace('_', ' ', ucfirst($item->request_type)) }} {{ $item->action }} · <span class="font-semibold">{{ ucfirst($item->status) }}</span>
                    <dl class="mt-3 grid gap-x-6 gap-y-2 sm:grid-cols-2">
                        @if ($item->request_type === 'leave')
                            <div><dt class="text-xs font-medium text-slate-500">Start</dt><dd>{{ \Illuminate\Support\Carbon::parse($item->payload['start_datetime'])->format('M d, Y g:i A') }}</dd></div>
                            <div><dt class="text-xs font-medium text-slate-500">End</dt><dd>{{ \Illuminate\Support\Carbon::parse($item->payload['end_datetime'])->format('M d, Y g:i A') }}</dd></div>
                            <div class="sm:col-span-2"><dt class="text-xs font-medium text-slate-500">Reason</dt><dd>{{ $item->payload['reason'] ?: '—' }}</dd></div>
                        @else
                            @if (! empty($item->payload['date']))
                                <div><dt class="text-xs font-medium text-slate-500">Date</dt><dd>{{ \Illuminate\Support\Carbon::parse($item->payload['date'])->format('M d, Y') }}</dd></div>
                            @endif
                            @if (! empty($item->payload['start_time']))
                                <div><dt class="text-xs font-medium text-slate-500">Start</dt><dd>{{ \Illuminate\Support\Carbon::parse($item->payload['start_time'])->format('g:i A') }}</dd></div>
                            @endif
                            @if (! empty($item->payload['end_time']))
                                <div><dt class="text-xs font-medium text-slate-500">End</dt><dd>{{ \Illuminate\Support\Carbon::parse($item->payload['end_time'])->format('g:i A') }}</dd></div>
                            @endif
                            @if (! empty($item->payload['slot_duration_minutes']))
                                <div><dt class="text-xs font-medium text-slate-500">Slot duration</dt><dd>{{ $item->payload['slot_duration_minutes'] }} minutes</dd></div>
                            @endif
                        @endif
                    </dl>
                    @if ($item->rejection_reason)<p class="text-rose-700">Reason: {{ $item->rejection_reason }}</p>@endif
                </div>
                @if ($item->status === 'pending')
                    <div class="flex items-start gap-2">
                        <form method="POST" action="{{ route('role.doctor-schedule-requests.review', ['roleSlug' => request()->route('roleSlug'), 'scheduleRequest' => $item->id]) }}">@csrf<input type="hidden" name="decision" value="approve"><button type="submit" class="btn-primary">Approve</button></form>
                        <form method="POST" action="{{ route('role.doctor-schedule-requests.review', ['roleSlug' => request()->route('roleSlug'), 'scheduleRequest' => $item->id]) }}" class="flex gap-2">@csrf<input type="hidden" name="decision" value="reject"><input name="rejection_reason" required maxlength="2000" placeholder="Reason" class="input-control"><button type="submit" class="btn-secondary">Reject</button></form>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
    {{ $requests->links() }}
</div>
@endsection
