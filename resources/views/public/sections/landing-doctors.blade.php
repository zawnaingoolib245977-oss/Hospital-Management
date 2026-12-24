<section id="doctors" class="max-w-[1400px] mx-auto px-5 md:px-10 pt-16 md:pt-20">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <h2 class="reveal text-3xl md:text-[40px] font-medium tracking-tight leading-[1.05]">Meet the specialists<br />Behind your care</h2>
        <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
            <p class="reveal max-w-[380px] text-[13px] text-neutral-600 leading-snug" data-delay="1">Board-certified physicians who collaborate across departments.</p>
            @if ($doctorTotal > 12)
                <a href="{{ route('public.doctors.index') }}" class="inline-flex shrink-0 items-center gap-2 rounded-full border border-neutral-300 px-5 py-3 text-xs font-medium transition hover:border-[#07345F] hover:bg-[#07345F] hover:text-white">View All Doctors <span aria-hidden="true">→</span></a>
            @endif
        </div>
    </div>

    <div class="reveal mt-8 flex gap-2 overflow-x-auto pb-2" style="scrollbar-width:none">
        <button class="doc-filter active shrink-0 rounded-full border border-neutral-300 px-4 py-2 text-xs" type="button" data-filter="all">All</button>
        @foreach ($doctorDepartmentFilters as $filter)
            <button class="doc-filter shrink-0 rounded-full border border-neutral-300 px-4 py-2 text-xs" type="button" data-filter="{{ $filter }}">{{ $filter }}</button>
        @endforeach
    </div>

    <div id="docGrid" class="mt-6 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-3 md:gap-x-4 gap-y-8">
        @forelse ($landingDoctors as $i => $doctor)
            @php
                $doctorName = $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Doctor');
                $deptName = $doctor->staff?->department?->name ?: 'Unassigned';
                $specialization = $doctor->specialization ?: 'Healthcare Professional';
                $profileImage = $doctor->staff?->user?->profileImage();
                $availability = $doctorAvailability[$doctor->id] ?? ['status' => 'unavailable_today', 'next_date' => null, 'next_start_time' => null];
                $availabilityLabel = match ($availability['status']) {
                    'available_today' => 'Available Today',
                    'fully_booked_today' => 'Fully Booked Today',
                    'next_available' => 'Next Available',
                    default => 'Unavailable Today',
                };
                $availabilityClasses = match ($availability['status']) {
                    'available_today' => 'bg-emerald-50 text-emerald-800',
                    'fully_booked_today' => 'bg-amber-50 text-amber-800',
                    'next_available' => 'bg-sky-50 text-sky-800',
                    default => 'bg-slate-100 text-slate-700',
                };
                $nextAvailableLabel = $availability['next_date'] && $availability['next_start_time']
                    ? \Illuminate\Support\Carbon::parse($availability['next_date'])->format('M j').' · '.\Illuminate\Support\Carbon::parse($availability['next_start_time'])->format('g:i A')
                    : null;
            @endphp
            <article class="doc-card reveal" data-landing-doctor data-dept="{{ $deptName }}" data-department-id="{{ $doctor->staff?->department_id }}" data-doctor-id="{{ $doctor->id }}" data-delay="{{ ($i % 4) + 1 }}">
                <div class="doc-photo relative aspect-[3/4] rounded-2xl overflow-hidden bg-neutral-100">
                    @if ($profileImage)
                        <img src="{{ route('public.doctors.image', ['doctor' => $doctor->id]) }}?v={{ sha1($profileImage->url) }}" alt="{{ $doctorName }}" class="absolute inset-0 h-full w-full object-cover">
                    @else
                        <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-[#E5F5F3] to-[#EEF6FF] text-4xl font-light text-[#07345F]">{{ strtoupper(substr($doctorName, 0, 1)) }}</div>
                    @endif
                    <span class="absolute top-3 left-3 rounded-full bg-white/90 backdrop-blur px-3 py-1 text-[10px] font-medium">{{ $deptName }}</span>
                    <span class="absolute right-3 top-3 rounded-full px-3 py-1 text-[10px] font-medium {{ $availabilityClasses }}">{{ $availabilityLabel }}</span>
                    <a href="{{ url()->query(\App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()), ['department_id' => $doctor->staff?->department_id, 'doctor_profile_id' => $doctor->id]) }}" data-book class="doc-book absolute left-3 right-3 bottom-3 bg-[#0e0e0e] text-white text-[11px] uppercase tracking-wide font-medium rounded-full py-3 text-center">Book Appointment</a>
                </div>
                <div class="mt-3 flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-[15px] font-medium">Dr. {{ $doctorName }}</h3>
                        <p class="text-[12px] text-neutral-500">{{ $specialization }}</p>
                        @if ($doctor->qualification)
                            <p class="mt-2 text-[11px] text-neutral-700"><span class="font-semibold">Qualification:</span> {{ $doctor->qualification }}</p>
                        @endif
                        @if (is_numeric($doctor->consultation_fee) && (float) $doctor->consultation_fee > 0)
                            <p class="mt-1 text-[11px] text-neutral-700"><span class="font-semibold">Consultation Fee:</span> <x-currency-amount :amount="$doctor->consultation_fee" /></p>
                        @endif
                        @if ($nextAvailableLabel)
                            <p class="mt-1 text-[11px] text-neutral-700"><span class="font-semibold">Next Available Appointment:</span> {{ $nextAvailableLabel }}</p>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-neutral-200 bg-white px-6 py-10 text-center text-sm text-neutral-500">Doctors will be available soon.</div>
        @endforelse
    </div>
</section>
