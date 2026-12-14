@extends('layouts.app')

@section('title', 'Guest Appointment Requests')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Guest Appointment Requests</h1>
        <p class="mt-1 text-sm text-slate-600">OTP-verified requests awaiting hospital review.</p>
    </div>

    <form method="GET" class="flex gap-2">
        <input name="search" value="{{ request('search') }}" placeholder="Search guest name or reason" class="w-full rounded-lg border-slate-300">
        <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white">Search</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50"><tr>
                <th class="px-4 py-3 text-left">Guest</th><th class="px-4 py-3 text-left">Doctor</th>
                <th class="px-4 py-3 text-left">Date / Time</th><th class="px-4 py-3 text-left">Identity</th><th></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($requests as $pending)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $pending->submitted_full_name }}</td>
                    <td class="px-4 py-3">{{ $pending->doctorProfile?->staff?->full_name ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $pending->appointment_date->format('Y-m-d') }} {{ $pending->start_time }}–{{ $pending->end_time }}</td>
                    <td class="px-4 py-3">{{ $pending->match_status }}</td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('role.guest-pending-bookings.show', ['roleSlug' => request()->route('roleSlug'), 'pending' => $pending->id]) }}" class="text-blue-700">Review</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No pending guest requests.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $requests->links() }}
</div>
@endsection
