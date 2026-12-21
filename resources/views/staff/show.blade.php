@extends('layouts.app')

@section('title', 'Staff Details')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Staff Details</h1>
            <p class="mt-1 text-sm text-slate-500">View staff member information.</p>
        </div>
        <a href="{{ route('role.staff.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary inline-flex items-center gap-2">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Staff
        </a>
    </div>

    @php
        $name = $staff->full_name ?: ($staff->user?->name ?: $staff->employee_code ?: 'Staff Member');
        $position = $staff->role?->name ?: $staff->position;
        $address = $staff->residentialAddress;
        $addressText = $address
            ? collect([
                $address->address_line_1,
                $address->address_line_2,
                $address->ward?->name,
                $address->township?->name,
                $address->district?->name,
                $address->state?->name,
                $address->country?->name,
            ])->filter()->implode(', ')
            : null;
    @endphp

    <div class="surface-card p-6">
        <div class="flex flex-wrap items-center gap-4 border-b border-slate-100 pb-5">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[linear-gradient(135deg,#dff5f3,#dbeafe)] text-lg font-bold text-[#117D73]">{{ strtoupper(substr((string) $name, 0, 1)) }}</span>
            <div class="min-w-0">
                <h2 class="text-lg font-bold text-slate-900">{{ $name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $position }} · {{ $staff->employee_code }}</p>
            </div>
        </div>

        <dl class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase text-slate-400">Full Name</dt>
                <dd class="mt-2 text-sm text-slate-700">{{ $staff->full_name ?: ($staff->user?->name ?: '—') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase text-slate-400">Staff Code</dt>
                <dd class="mt-2 text-sm text-slate-700">{{ $staff->employee_code ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase text-slate-400">Staff Role / Staff Type</dt>
                <dd class="mt-2 text-sm text-slate-700">{{ $position ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase text-slate-400">Department</dt>
                <dd class="mt-2 text-sm text-slate-700">{{ $staff->department?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase text-slate-400">Phone Number</dt>
                <dd class="mt-2 text-sm text-slate-700">{{ $staff->phone ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase text-slate-400">Employment Status</dt>
                <dd class="mt-2 text-sm text-slate-700">{{ $staff->employmentStatusOption?->label ?: ($staff->employmentStatusOption?->key ? \Illuminate\Support\Str::headline($staff->employmentStatusOption->key) : '—') }}</dd>
            </div>
            <div class="sm:col-span-2 xl:col-span-3">
                <dt class="text-xs font-semibold uppercase text-slate-400">Address</dt>
                <dd class="mt-2 text-sm text-slate-700">{{ $addressText ?: '—' }}</dd>
            </div>
            <div class="sm:col-span-2 xl:col-span-3">
                <dt class="text-xs font-semibold uppercase text-slate-400">Linked User Account</dt>
                <dd class="mt-2 text-sm text-slate-700">
                    @if ($staff->user)
                        {{ $staff->user->name }} ({{ $staff->user->email }})
                    @else
                        Not linked to a user account.
                    @endif
                </dd>
            </div>
        </dl>
    </div>
</div>
@endsection
