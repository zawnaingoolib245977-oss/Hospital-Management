@extends('layouts.app')

@section('title', 'Create Doctor Schedule')
@section('description', 'Create a recurring weekly schedule.')

@section('content')
@php
    $doctorName = $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Unknown Doctor');
    $selfService = $selfService ?? false;
    $scheduleRoutePrefix = $selfService ? 'role.doctor-schedules' : 'role.doctors.schedules';
    $scheduleRouteParams = $selfService ? ['roleSlug' => request()->route('roleSlug')] : ['roleSlug' => request()->route('roleSlug'), 'doctor' => $doctor->id];
@endphp

<div class="mx-auto max-w-4xl space-y-5">
    <a href="{{ route($scheduleRoutePrefix.'.index', $scheduleRouteParams) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-[#07345F]">
        <x-icon name="arrow-left" class="h-4 w-4" /> Back to schedules
    </a>

    <div class="rounded-2xl border border-slate-200/70 bg-[linear-gradient(110deg,#effaf9_0%,#eef7ff_58%,#f4efff_100%)] px-6 py-5 shadow-sm">
        <h1 class="text-lg font-bold text-slate-900">Create Schedule</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $doctorName }} · {{ $doctor->staff?->department?->name ?: 'No department' }}</p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route($scheduleRoutePrefix.'.store', $scheduleRouteParams) }}" class="space-y-5">
        @include('doctor-schedules._form')

        <div class="flex justify-end gap-3">
            <a href="{{ route($scheduleRoutePrefix.'.index', $scheduleRouteParams) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Create Schedule</button>
        </div>
    </form>
</div>
@endsection
