<section id="doctors" class="relative isolate scroll-mt-[77px] overflow-hidden bg-[#F7FBFA] pt-16 pb-20 sm:pt-18 sm:pb-24 lg:pt-20 lg:pb-28">

    <!-- Background Decorations -->
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">

        <!-- Top Right Teal Glow -->
        <div class="absolute -right-40 -top-32 h-[480px] w-[480px] rounded-full bg-[#A9E0E3]/25 blur-[100px]"></div>

        <!-- Bottom Left Blue Glow -->
        <div class="absolute -bottom-40 -left-40 h-[450px] w-[450px] rounded-full bg-[#B9D9F0]/30 blur-[110px]"></div>

        <!-- Upper Left Soft Glow -->
        <div class="absolute left-[20%] top-[25%] h-64 w-64 rounded-full bg-[#D8F1EC]/40 blur-[90px]"></div>

        <!-- Decorative Outline Circles -->
        <div class="absolute right-[8%] top-[12%] h-40 w-40 rounded-full border border-[#117D73]/[0.08]"></div>

        <div class="absolute right-[11%] top-[16%] h-24 w-24 rounded-full border border-[#117D73]/[0.08]"></div>

        <div class="absolute bottom-[18%] left-[5%] h-32 w-32 rounded-full border border-[#07345F]/[0.06]"></div>

    </div>


    <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">

        <!-- Heading -->
        <div class="mb-14 flex flex-col justify-between gap-6 md:flex-row md:items-end">

            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full bg-[#E5F5F3] px-4 py-2 text-sm font-bold tracking-wide text-[#117D73]">
                    <span class="h-2 w-2 rounded-full bg-[#117D73]"></span>
                    OUR MEDICAL TEAM
                </span>

                <h2 class="mt-5 text-3xl font-extrabold leading-tight tracking-tight text-[#07345F] sm:text-4xl lg:text-[44px]">
                    Meet Our
                    <span class="text-[#117D73]">Professional Doctors</span>
                </h2>

                <p class="mt-5 max-w-xl text-base leading-7 text-slate-600">
                    Our healthcare professionals are committed to supporting
                    your health with attentive and patient-focused care.
                </p>
            </div>

        </div>

        
<!-- Doctor Cards -->
<div class="relative">

    
@php
    $featuredDoctors = \App\Models\DoctorProfile::query()
        ->with(['staff.user', 'staff.department', 'staff.employmentStatusOption'])
        ->whereHas('staff.employmentStatusOption', fn ($query) => $query
            ->where('key', 'active'))
        ->latest('id')
        ->get();
@endphp


    <div class="flex snap-x snap-mandatory gap-7 overflow-x-auto scroll-smooth pb-6">

        @foreach($featuredDoctors as $doctor)
            @php
                $doctorName = $doctor->staff?->user?->name
                    ?: ($doctor->staff?->full_name ?: 'Doctor');
            @endphp
            <article class="group w-[85%] min-w-[85%] shrink-0 snap-start overflow-hidden rounded-3xl border border-[#E5EEEC] bg-white shadow-[0_5px_25px_rgba(7,52,95,0.04)] transition-all duration-500 hover:-translate-y-2 hover:border-[#B9DED6] hover:shadow-[0_20px_45px_rgba(7,52,95,0.11)] sm:w-[calc((100%-28px)/2)] sm:min-w-[calc((100%-28px)/2)] lg:w-[calc((100%-84px)/4)] lg:min-w-[calc((100%-84px)/4)]">

                <!-- Doctor Image -->
                <div class="relative flex h-[290px] w-full items-center justify-center overflow-hidden bg-[linear-gradient(135deg,#E5F5F3,#EEF6FF)] sm:h-[310px]">
                    <span class="flex h-32 w-32 items-center justify-center rounded-full bg-white text-4xl font-bold text-[#117D73] shadow-lg">
                        {{ strtoupper(substr($doctorName, 0, 1)) }}
                    </span>
                </div>

                <!-- Doctor Information -->
                <div class="p-6">

                    <div class="min-h-[68px]">
                        <h3 class="text-lg font-extrabold tracking-tight text-[#07345F] transition-colors duration-300 group-hover:text-[#117D73]">
                            {{ $doctorName }}
                        </h3>

                        <p class="mt-2 text-sm font-semibold text-[#117D73]">
                            {{ $doctor->specialization ?: 'Healthcare Professional' }}
                        </p>
                    </div>

                    <div class="my-5 h-px bg-[#E9F0EF]"></div>

                    <!-- Appointment Link -->
                    <a href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}"
                       class="group/link flex items-center justify-between gap-3 text-sm font-bold text-[#07345F] transition-colors duration-300 hover:text-[#117D73]">

                        <span>Book Appointment</span>

                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#E5F5F3] text-[#117D73] transition-all duration-300 group-hover/link:bg-[#117D73] group-hover/link:text-white">

                            <svg class="h-4 w-4 transition-transform duration-300 group-hover/link:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                            </svg>

                        </span>

                    </a>

                </div>

            </article>
        @endforeach

    </div>

</div>


        <!-- Bottom Message -->
        <div class="mt-12 rounded-2xl bg-[#F0F8F8] px-7 py-8 text-center sm:px-10">

            <h3 class="text-xl font-bold text-[#07345F] sm:text-2xl">
                Your Health Is in Caring Hands
            </h3>

            <p class="mx-auto mt-3 max-w-xl text-sm leading-7 text-slate-600">
                Connect with our healthcare team and take the next step
                toward better health.
            </p>

            <a href="{{ route('login') }}"
               class="mt-6 inline-flex items-center gap-2 rounded-xl bg-[#07345F] px-7 py-3.5 text-sm font-bold text-white transition hover:bg-[#117D73]">
                Get Started
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                </svg>
            </a>

        </div>

    </div>
</section>

