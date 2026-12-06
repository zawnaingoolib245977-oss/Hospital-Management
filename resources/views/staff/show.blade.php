@extends('layouts.app')

@section('title', 'Staff Details')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Staff Details</h1>
            <p class="mt-1 text-sm text-slate-500">View staff member information.</p>
        </div>
        <a href="{{ route('role.staff.index', ['roleSlug' => request()->route('roleSlug')]) }}" class="btn-secondary">Back to Staff</a>
    </div>

    @php
        $name = $staff->user?->name ?: $staff->employee_code;
        $position = $staff->user?->roles->first()?->name ?: 'Staff Member';
    @endphp

    <div class="surface-card p-6">
        <div class="flex flex-wrap items-center gap-4 border-b border-slate-100 pb-5">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[linear-gradient(135deg,#dff5f3,#dbeafe)] text-lg font-bold text-[#117D73]">{{ strtoupper(substr($name, 0, 1)) }}</span>
            <div>
                <h2 class="text-lg font-bold text-slate-900">{{ $name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $position }} · {{ $staff->employee_code }}</p>
            </div>
        </div>

        <dl class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Department</dt><dd class="mt-2 text-sm text-slate-700">{{ $staff->department?->name ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Email</dt><dd class="mt-2 text-sm text-slate-700">{{ $staff->user?->email ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Phone</dt><dd class="mt-2 text-sm text-slate-700">{{ $staff->phone ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Hire Date</dt><dd class="mt-2 text-sm text-slate-700">{{ $staff->hire_date?->format('M d, Y') ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Date of Birth</dt><dd class="mt-2 text-sm text-slate-700">{{ $staff->date_of_birth?->format('M d, Y') ?: '—' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Status</dt><dd class="mt-2 text-sm text-slate-700">{{ $staff->employmentStatusOption?->label ?: $staff->employmentStatusOption?->key ?: 'Unknown' }}</dd></div>
        </dl>
    </div>
</div>
@endsection
