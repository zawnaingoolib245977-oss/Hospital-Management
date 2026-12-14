<!-- Services Section -->
<section
    id="services"
    class="relative overflow-hidden bg-[#F0F8F8] px-5 py-20 sm:px-8 lg:px-12">

    <div class="mx-auto max-w-7xl">

        <!-- Section Heading -->
        <div class="mx-auto mb-14 max-w-2xl text-center">
            <span class="mb-4 inline-flex items-center rounded-full bg-[#117D73]/10 px-4 py-2 text-xs font-bold uppercase tracking-[0.2em] text-[#117D73]">
                Our Services
            </span>

            <h2 class="text-3xl font-bold tracking-tight text-[#07345F] sm:text-4xl lg:text-5xl">
                Healthcare Services Designed Around You
            </h2>

            <p class="mt-5 text-base leading-7 text-slate-600 sm:text-lg">
                From medical consultations to ongoing care, ZENVORA
                helps make your healthcare experience more convenient
                and connected.
            </p>
        </div>

        <!-- Services Grid -->
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

            <!-- Service 1 -->
            <div class="group rounded-2xl border border-[#E1EEEE] bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73] transition group-hover:bg-[#117D73] group-hover:text-white">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14v4m-2-2h4"/>
                    </svg>
                </div>

                <h3 class="text-xl font-bold text-[#07345F]">
                    Medical Consultation
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Connect with healthcare professionals to discuss
                    symptoms, receive medical advice, and plan your care.
                </p>

                <a href="#contact" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#117D73] transition hover:gap-3">
                    Learn More
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <!-- Service 2 -->
            <div class="group rounded-2xl border border-[#E1EEEE] bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73] transition group-hover:bg-[#117D73] group-hover:text-white">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 2v4m8-4v4M4 9h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 14h3m-3 3h8"/>
                    </svg>
                </div>

                <h3 class="text-xl font-bold text-[#07345F]">
                    Appointment Booking
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Schedule appointments with available doctors and
                    manage your visits through a convenient process.
                </p>

                <a href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#117D73] transition hover:gap-3">
                    Book Appointment
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <!-- Service 3 -->
            <div class="group rounded-2xl border border-[#E1EEEE] bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73] transition group-hover:bg-[#117D73] group-hover:text-white">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 3v5h5M9 13h6m-6 4h6"/>
                    </svg>
                </div>

                <h3 class="text-xl font-bold text-[#07345F]">
                    Medical Records
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Keep patient medical information organized to support
                    continuity of care and better clinical decisions.
                </p>

                <a href="#contact" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#117D73] transition hover:gap-3">
                    Learn More
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <!-- Service 4 -->
            <div class="group rounded-2xl border border-[#E1EEEE] bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73] transition group-hover:bg-[#117D73] group-hover:text-white">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 3h4m-3 0v6.5a2 2 0 01-.6 1.4L5.5 16a3 3 0 002.1 5h8.8a3 3 0 002.1-5l-4.9-5.1a2 2 0 01-.6-1.4V3"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 16h8"/>
                    </svg>
                </div>

                <h3 class="text-xl font-bold text-[#07345F]">
                    Pharmacy Services
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Support medication management with organized
                    medicine inventory and prescription dispensing.
                </p>

                <a href="#contact" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#117D73] transition hover:gap-3">
                    Learn More
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <!-- Service 5 -->
            <div class="group rounded-2xl border border-[#E1EEEE] bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73] transition group-hover:bg-[#117D73] group-hover:text-white">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s8-4 8-11V5l-8-3-8 3v5c0 7 8 11 8 11z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4"/>
                    </svg>
                </div>

                <h3 class="text-xl font-bold text-[#07345F]">
                    Health Checkups
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Encourage preventive healthcare through routine
                    health assessments and professional guidance.
                </p>

                <a href="#contact" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#117D73] transition hover:gap-3">
                    Learn More
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <!-- Service 6 -->
            <div class="group rounded-2xl border border-[#E1EEEE] bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
                <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73] transition group-hover:bg-[#117D73] group-hover:text-white">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s-8-4.5-8-11a4.5 4.5 0 018-2.8A4.5 4.5 0 0120 10c0 6.5-8 11-8 11z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-3-3v6"/>
                    </svg>
                </div>

                <h3 class="text-xl font-bold text-[#07345F]">
                    Patient Support
                </h3>

                <p class="mt-3 text-sm leading-7 text-slate-600">
                    Help patients navigate their healthcare journey
                    with clear information and coordinated assistance.
                </p>

                <a href="#contact" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#117D73] transition hover:gap-3">
                    Contact Us
                    <span aria-hidden="true">→</span>
                </a>
            </div>

        </div>

        <!-- Bottom CTA -->
        <div class="mt-14 overflow-hidden rounded-3xl bg-[#07345F] px-7 py-10 sm:px-10 lg:flex lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <h3 class="text-2xl font-bold text-white sm:text-3xl">
                    Your Health Deserves the Right Care
                </h3>

                <p class="mt-3 leading-7 text-blue-100">
                    Take the next step toward a more organized and
                    convenient healthcare experience with ZENVORA.
                </p>
            </div>

            <a
                href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}"
                class="mt-7 inline-flex shrink-0 items-center justify-center rounded-xl bg-[#A9E0E3] px-7 py-3.5 text-sm font-bold text-[#07345F] transition hover:bg-white lg:mt-0">
                Get Started
                <span class="ml-2" aria-hidden="true">→</span>
            </a>
        </div>

    </div>
</section>