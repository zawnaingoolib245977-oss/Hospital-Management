@extends('layouts.app')

@section('title', 'Guest Appointment Requests')

@section('content')
<div class="space-y-5">

    <form method="GET" class="flex gap-2">
        <input name="search" value="{{ request('search') }}" placeholder="Search guest name or reason" class="w-full rounded-lg border-slate-300">
        <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white">Search</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50"><tr>
                <th class="px-4 py-3 text-left">Guest</th><th class="px-4 py-3 text-left">Doctor</th>
                <th class="px-4 py-3 text-left">Date / Time</th><th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-left">Identity</th><th></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($requests as $pending)
                @php
                    $statusLabel = ucfirst(str_replace('_', ' ', $pending->listing_status));
                    $statusBadge = match ($pending->listing_status) {
                        'pending' => 'bg-amber-100 text-amber-800',
                        'approved' => 'bg-emerald-100 text-emerald-800',
                        'rejected' => 'bg-rose-100 text-rose-800',
                        'expired' => 'bg-slate-100 text-slate-700',
                        default => 'bg-slate-100 text-slate-700',
                    };
                    $identityLabel = ucfirst(str_replace('_', ' ', $pending->match_status));
                    $identityBadge = $pending->match_status === 'verified'
                        ? 'bg-emerald-100 text-emerald-800'
                        : 'bg-slate-100 text-slate-700';
                @endphp
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $pending->submitted_full_name }}</td>
                    <td class="px-4 py-3">{{ $pending->doctorProfile?->staff?->full_name ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $pending->appointment_date->format('Y-m-d') }} {{ $pending->start_time }}–{{ $pending->end_time }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusBadge }}">{{ $statusLabel }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $identityBadge }}">{{ $identityLabel }}</span>
                    </td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('role.guest-pending-bookings.show', ['roleSlug' => request()->route('roleSlug'), 'pending' => $pending->id]) }}" class="icon-button" aria-label="Review request from {{ $pending->submitted_full_name }}" title="View request"><x-icon name="eye" class="h-4 w-4" /></a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No pending guest requests.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $requests->links() }}
</div>
@endsection
