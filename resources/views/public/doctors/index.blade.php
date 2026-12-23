@extends('layouts.public')

@section('title', 'Doctors')

@section('content')
    <main class="mx-auto max-w-[1400px] px-5 pb-20 pt-32 md:px-10">
        <div class="mb-10 max-w-2xl">
            <p class="text-xs font-medium uppercase tracking-[.16em] text-neutral-500">Our Doctors</p>
            <h1 class="mt-3 text-4xl font-medium tracking-tight md:text-5xl">Meet our specialists</h1>
            <p class="mt-4 text-sm leading-relaxed text-neutral-600">Browse active doctors and book an appointment with the physician you choose.</p>
        </div>

        <div class="grid grid-cols-2 gap-x-3 gap-y-8 md:grid-cols-3 md:gap-x-4 lg:grid-cols-4">
            @forelse ($doctors as $doctor)
                @php
                    $doctorName = $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Doctor');
                    $departmentName = $doctor->staff?->department?->name ?: 'Unassigned';
                    $specialization = $doctor->specialization ?: 'Healthcare Professional';
                    $profileImage = $doctor->staff?->user?->profileImage();
                @endphp
                <article data-doctor-id="{{ $doctor->id }}" class="doc-card group">
                    <div class="doc-photo relative aspect-[3/4] overflow-hidden rounded-2xl bg-neutral-100">
                        @if ($profileImage)
                            <img src="{{ route('public.doctors.image', ['doctor' => $doctor->id]) }}?v={{ sha1($profileImage->url) }}" alt="{{ $doctorName }}" class="absolute inset-0 h-full w-full object-cover">
                        @else
                            <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-[#E5F5F3] to-[#EEF6FF] text-4xl font-light text-[#07345F]">{{ strtoupper(substr($doctorName, 0, 1)) }}</div>
                        @endif
                        <span class="absolute left-3 top-3 rounded-full bg-white/90 px-3 py-1 text-[10px] font-medium backdrop-blur">{{ $departmentName }}</span>
                        <a href="{{ url()->query(\App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()), ['department_id' => $doctor->staff?->department_id, 'doctor_profile_id' => $doctor->id]) }}" data-book class="doc-book absolute bottom-3 left-3 right-3 rounded-full bg-[#0e0e0e] py-3 text-center text-[11px] font-medium uppercase tracking-wide text-white">Book with {{ explode(' ', $doctorName)[0] }}</a>
                    </div>
                    <div class="mt-3 flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-[15px] font-medium">Dr. {{ $doctorName }}</h2>
                            <p class="text-[12px] text-neutral-500">{{ $specialization }}</p>
                            <p class="mt-1 text-[11px] text-[#07345F]"><span class="font-semibold">Department:</span> {{ $departmentName }}</p>
                        </div>
                        <div class="text-right text-[11px] text-neutral-500"><div class="text-[12px] text-[#0e0e0e]">&#9733; 4.9</div>Specialist</div>
                    </div>
                </article>
            @empty
                <p class="col-span-full rounded-2xl border border-neutral-200 p-8 text-center text-sm text-neutral-500">Doctors will be available soon.</p>
            @endforelse
        </div>

        @if ($doctors->hasPages())
            <nav class="mt-10" aria-label="Doctor pages">{{ $doctors->links() }}</nav>
        @endif
    </main>
@endsection
