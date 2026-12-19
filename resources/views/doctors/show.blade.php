@extends('layouts.app')

@section('title', 'Doctor Details')
@section('description', 'View doctor professional and department information.')

@section('content')
@php($doctor = $doctor ?? ($data ?? null))
@php($user = $doctor->staff?->user)
@php($address = $doctor->staff?->residentialAddress)
@php($doctorName = $user?->name ?: ($doctor->staff?->full_name ?: ($doctor->staff?->name ?: '—')))
<div class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading title="Doctor Details" description="View doctor professional and department information." :back-url="route('role.doctors.index', ['roleSlug' => request()->route('roleSlug')])" back-label="Back to Doctors" />

    <x-crud.panel>
        <div class="grid gap-6 sm:grid-cols-2">
            <div><p class="text-xs font-semibold uppercase text-slate-400">Doctor Name</p><p class="mt-2 font-semibold text-slate-800">{{ $doctorName }}</p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">License Number</p><p class="mt-2 font-semibold text-slate-800">{{ $doctor->license_number }}</p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">Department</p><p class="mt-2 text-sm text-slate-700">{{ $doctor->staff?->department?->name ?: '—' }}</p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">Specialization</p><p class="mt-2 text-sm text-slate-700">{{ $doctor->specialization ?: '—' }}</p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">Consultation Fee</p><p class="mt-2 text-sm text-slate-700"><x-currency-amount :amount="$doctor->consultation_fee" /></p></div>
            <div class="sm:col-span-2"><p class="text-xs font-semibold uppercase text-slate-400">Address</p><p class="mt-2 text-sm text-slate-700">{{ $address ? collect([$address->address_line_1, $address->address_line_2, $address->ward?->name, $address->township?->name, $address->district?->name, $address->state?->name, $address->country?->name])->filter()->implode(', ') : 'Not provided' }}</p></div>
            <div><p class="text-xs font-semibold uppercase text-slate-400">Contact</p><p class="mt-2 text-sm text-slate-700">{{ $doctor->staff?->phone ?: $user?->email ?: '—' }}</p></div>
            <div class="sm:col-span-2"><p class="text-xs font-semibold uppercase text-slate-400">Qualification</p><p class="mt-2 text-sm leading-6 text-slate-700">{{ $doctor->qualification ?: '—' }}</p></div>
        </div>
    </x-crud.panel>
</div>
@endsection
