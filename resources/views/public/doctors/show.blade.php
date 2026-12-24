@extends('layouts.public')

@section('title', 'Doctor Profile')

@section('content')
    @php
        $doctorName = $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Doctor');
        $departmentName = $doctor->staff?->department?->name ?: null;
        $profileImage = $doctor->staff?->user?->profileImage();
        $bookingUrl = url()->query(\App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()), [
            'department_id' => $doctor->staff?->department_id,
            'doctor_profile_id' => $doctor->id,
        ]);
    @endphp

    <main class="mx-auto max-w-5xl px-5 pb-20 pt-32 md:px-10">
        <a href="{{ route('public.doctors.index') }}" class="text-sm font-medium text-[#07345F] hover:underline">← All Doctors</a>
        <article class="mt-6 grid gap-8 rounded-3xl border border-neutral-200 bg-white p-5 shadow-sm sm:grid-cols-[minmax(0,280px)_1fr] sm:p-8">
            <div class="relative aspect-[3/4] overflow-hidden rounded-2xl bg-neutral-100">
                @if ($profileImage)
                    <img src="{{ route('public.doctors.image', ['doctor' => $doctor->id]) }}?v={{ sha1($profileImage->url) }}" alt="{{ $doctorName }}" class="absolute inset-0 h-full w-full object-cover">
                @else
                    <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-[#E5F5F3] to-[#EEF6FF] text-5xl font-light text-[#07345F]">{{ strtoupper(substr($doctorName, 0, 1)) }}</div>
                @endif
                @if ($departmentName)
                    <span class="absolute left-3 top-3 rounded-full bg-white/90 px-3 py-1 text-[10px] font-medium backdrop-blur">{{ $departmentName }}</span>
                @endif
            </div>
            <div class="self-center">
                <p class="text-xs font-medium uppercase tracking-[.16em] text-neutral-500">Doctor Profile</p>
                <h1 class="mt-2 text-3xl font-medium tracking-tight">Dr. {{ $doctorName }}</h1>
                @if ($doctor->specialization)
                    <p class="mt-2 text-sm text-neutral-600">{{ $doctor->specialization }}</p>
                @endif
                <dl class="mt-7 grid gap-5 sm:grid-cols-2">
                    @if ($doctor->qualification)
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Qualification</dt><dd class="mt-1 text-sm text-neutral-800">{{ $doctor->qualification }}</dd></div>
                    @endif
                    @if (is_numeric($doctor->consultation_fee) && (float) $doctor->consultation_fee > 0)
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Consultation Fee</dt><dd class="mt-1 text-sm text-neutral-800"><x-currency-amount :amount="$doctor->consultation_fee" /></dd></div>
                    @endif
                    @if ($departmentName)
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Department</dt><dd class="mt-1 text-sm text-neutral-800">{{ $departmentName }}</dd></div>
                    @endif
                </dl>
                <a href="{{ $bookingUrl }}" class="mt-8 inline-flex rounded-full bg-[#0e0e0e] px-6 py-3 text-xs font-medium uppercase tracking-wide text-white transition hover:bg-[#07345F]">Book Appointment</a>
            </div>
        </article>
    </main>
@endsection
