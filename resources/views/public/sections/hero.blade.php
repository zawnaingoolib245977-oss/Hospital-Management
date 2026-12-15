<section
    id="home"
    class="relative isolate scroll-mt-[60px] flex min-h-[calc(100svh_-_60px)] w-full items-center overflow-hidden bg-[#F0F7FA]"
>
    <!-- Desktop Background - Original Colors -->
    <div
        aria-hidden="true"
        class="absolute inset-0 -z-30 hidden bg-cover bg-[center_40%] bg-no-repeat sm:block"        
        style="background-image: url('{{ asset('storage/hero/zenvora-hero-background.png') }}');"
    ></div>

    <!-- Mobile Background - Original Colors -->
    <div
        aria-hidden="true"
        class="absolute inset-0 -z-30 bg-cover bg-center bg-no-repeat sm:hidden"
        style="background-image: url('{{ asset('storage/hero/zenvora-hero-mobile.png') }}');"
    ></div>

    <!-- Main Content -->
    <div
        class="relative mx-auto w-full max-w-7xl px-5 py-10 sm:px-8 sm:py-12 lg:px-12 lg:py-10"
    >
        <div class="max-w-xl">

            <!-- Eyebrow Tag -->
            <span
                class="inline-flex items-center gap-2 rounded-full border border-[#117D73]/25 bg-white/80 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.08em] text-[#117D73] backdrop-blur-sm"
            >
                <span class="h-1.5 w-1.5 rounded-full bg-[#117D73]"></span>
                Intelligent Healthcare
            </span>

            <!-- Main Heading (Reduced Size) -->
            <h1
                class="mt-3 text-[34px] font-extrabold leading-[1.14] tracking-[-0.03em] text-[#07345F] sm:text-[42px] lg:text-[46px] xl:text-[48px]"
            >
                Smarter Healthcare,
                <span class="mt-1 block text-[#117D73]">
                    Built Around You.
                </span>
            </h1>

            <!-- Description (Tighter & Scannable) -->
            <p
                class="mt-4 max-w-lg text-[14px] leading-[1.65] text-[#1E3A4C] sm:text-[15.5px] sm:leading-[1.7]"
            >
                Book verified specialists in minutes, manage your care online,
                and get attentive medical support from doctors who put your
                well-being first.
            </p>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:gap-3.5">

                <!-- Primary Button -->
                <a
                    href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}"
                    class="group inline-flex min-h-[46px] items-center justify-center gap-2.5 rounded-xl bg-[#07345F] px-6 py-2.5 text-[13.5px] font-bold text-white shadow-lg shadow-[#07345F]/20 transition-all duration-300 hover:-translate-y-0.5 hover:bg-[#052B4F] hover:shadow-xl hover:shadow-[#07345F]/25 focus:outline-none focus:ring-4 focus:ring-[#07345F]/25"
                >
                    Book Appointment

                    <svg
                        class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 8l4 4m0 0l-4 4m4-4H3"
                        />
                    </svg>
                </a>

                <!-- Secondary Button -->
                <a
                    href="#services"
                    class="group inline-flex min-h-[46px] items-center justify-center gap-2.5 rounded-xl border border-[#07345F]/20 bg-white/90 px-6 py-2.5 text-[13.5px] font-bold text-[#07345F] shadow-sm backdrop-blur-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-[#117D73] hover:bg-[#F0F7FA] hover:text-[#0B625B] focus:outline-none focus:ring-4 focus:ring-[#117D73]/20"
                >
                    Explore Services

                    <svg
                        class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 8l4 4m0 0l-4 4m4-4H3"
                        />
                    </svg>
                </a>

            </div>

        </div>
    </div>

    <!-- Bottom Accent Line - Solid Teal -->
    <div
        aria-hidden="true"
        class="absolute bottom-0 left-0 h-1 w-full bg-[#117D73]"
    ></div>

</section>
