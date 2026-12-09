@extends('layouts.app')

@section('title', 'Edit Doctor Schedule')
@section('description', 'Update a recurring weekly schedule.')

@section('content')
@php
    $doctorName = $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Unknown Doctor');
@endphp

<div class="mx-auto max-w-4xl space-y-5">
    <a href="{{ route('role.doctors.schedules.index', ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-[#07345F]">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to schedules
    </a>

    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <h1 class="text-lg font-bold text-slate-900">Edit Schedule</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $doctorName }} · {{ $doctor->staff?->department?->name ?: 'No department' }}</p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">Please review the highlighted fields and try again.</div>
    @endif

    <form method="POST" action="{{ route('role.doctors.schedules.update', ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id, 'schedule' => $schedule->id]) }}" class="space-y-5">
        @method('PUT')
        @include('doctor-schedules._form')

        <div class="flex justify-end gap-3">
            <a href="{{ route('role.doctors.schedules.index', ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id]) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Update Schedule</button>
        </div>
    </form>
</div>
@endsection
