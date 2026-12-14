<section
    id="home"
    class="relative isolate scroll-mt-[77px] flex min-h-[620px] w-full items-center overflow-hidden bg-[#F0F7FA] sm:min-h-[660px] lg:min-h-[calc(100svh-76px)]"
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
        class="relative mx-auto w-full max-w-[1600px] px-5 py-16 sm:px-8 sm:py-20 lg:px-12 lg:py-16"
    >
        <div class="max-w-2xl">

            <!-- Main Heading -->
            <h1
                class="text-[42px] font-extrabold leading-[1.12] tracking-[-0.04em] text-[#07345F] sm:text-[52px] sm:leading-[1.12] lg:text-[58px] xl:text-[64px]"
            >
                Caring for You,

                <span class="mt-2 block text-[#117D73]">
                    Every Step of the Way.
                </span>
            </h1>

            <!-- Description -->
            <p
                class="mt-6 max-w-xl text-[15px] leading-[1.9] text-[#111924] sm:text-lg sm:leading-8"
            >
                Your health deserves thoughtful care and attention.
                Experience compassionate healthcare delivered by dedicated
                medical professionals who put your well-being first.
            </p>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-col gap-3 sm:mt-7 sm:flex-row sm:gap-4">

                <!-- Primary Button -->
                <a
                    href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}"
                    class="group inline-flex min-h-[52px] items-center justify-center gap-3 rounded-xl bg-[#07345F] px-7 py-3 text-sm font-bold text-white shadow-lg shadow-[#07345F]/25 transition-all duration-300 hover:-translate-y-1 hover:bg-[#052B4F] hover:shadow-xl hover:shadow-[#07345F]/30 focus:outline-none focus:ring-4 focus:ring-[#07345F]/25"
                >
                    Book Appointment

                    <svg
                        class="h-5 w-5 transition-transform duration-300 group-hover:translate-x-1"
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
                    class="group inline-flex min-h-[52px] items-center justify-center gap-3 rounded-xl border border-[#07345F]/25 bg-white/90 px-7 py-3 text-sm font-bold text-[#07345F] shadow-md shadow-[#07345F]/5 backdrop-blur-sm transition-all duration-300 hover:-translate-y-1 hover:border-[#117D73] hover:bg-[#F0F7FA] hover:text-[#0B625B] hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-[#117D73]/20"
                >
                    Explore Our Services

                    <svg
                        class="h-5 w-5 transition-transform duration-300 group-hover:translate-x-1"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 5l7 7-7 7"
                        />
                    </svg>
                </a>

            </div>

            <!-- Trust Information Cards -->
            <div
                class="mt-7 grid max-w-xl grid-cols-1 gap-3 sm:mt-8 sm:grid-cols-2"
            >

                <!-- Patient First Card -->
                <div
                    class="group flex min-h-[52px] items-center gap-3 rounded-xl border border-[#D5E5E8] bg-white px-3 py-2.5 shadow-md shadow-[#07345F]/10 transition-all duration-300 hover:-translate-y-1 hover:border-[#117D73]/40 hover:shadow-lg"
                >
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#117D73] text-white shadow-sm transition-transform duration-300 group-hover:scale-105"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M12 21s8-4 8-11V5l-8-3-8 3v5c0 7 8 11 8 11z"
                            />
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="m9 12 2 2 4-4"
                            />
                        </svg>
                    </div>

                    <div>
                        <p class="text-[12px] font-extrabold text-[#07345F]">
                            Patient First
                        </p>

                        <p class="mt-0.5 text-[10px] leading-4 text-[#475569]">
                            Care that puts you first
                        </p>
                    </div>
                </div>

                <!-- Expert Doctors Card -->
                <div
                    class="group flex min-h-[52px] items-center gap-3 rounded-xl border border-[#D5E5E8] bg-white px-3 py-2.5 shadow-md shadow-[#07345F]/10 transition-all duration-300 hover:-translate-y-1 hover:border-[#117D73]/40 hover:shadow-lg"
                >
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#07345F] text-white shadow-sm transition-transform duration-300 group-hover:scale-105"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M12 14a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"
                            />
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M19 10a7 7 0 1 0-14 0c0 5 7 11 7 11s7-6 7-11z"
                            />
                        </svg>
                    </div>

                    <div>
                        <p class="text-[12px] font-extrabold text-[#07345F]">
                            Expert Doctors
                        </p>

                        <p class="mt-0.5 text-[10px] leading-4 text-[#475569]">
                            Dedicated medical care
                        </p>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <!-- Bottom Accent Line - Solid Teal -->
    <div
        aria-hidden="true"
        class="absolute bottom-0 left-0 h-1 w-full bg-[#117D73]"
    ></div>

</section>
