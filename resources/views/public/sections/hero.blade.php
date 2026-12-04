
<section
    id="home"
    class="relative isolate flex w-full items-center overflow-hidden bg-[#F0F7FA] lg:overflow-hidden"
    style="height: calc(100svh - 76px); min-height: 560px;"
>

    <!-- Full Background Image -->
    <div
        class="absolute inset-0 -z-30 bg-cover bg-center bg-no-repeat"
        style="background-image: url('{{ asset('storage/hero/zenvora-hero-background.png') }}');">
    </div>

    <!-- Background Overlay -->
    <div class="absolute inset-0 -z-20 bg-white/75"></div>

    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#F0F7FA] via-[#F0F7FA]/95 via-45% to-[#F0F7FA]/30 lg:to-transparent"></div>

    <!-- Soft Background Decorations -->
    <div class="pointer-events-none absolute -right-36 -top-36 -z-10 h-[600px] w-[600px] rounded-full bg-[#A9E0E3]/35 blur-3xl"></div>

    <div class="pointer-events-none absolute -bottom-44 -left-36 -z-10 h-[500px] w-[500px] rounded-full bg-[#117D73]/10 blur-3xl"></div>

    <!-- Decorative Shapes -->
    <div class="pointer-events-none absolute right-[8%] top-20 -z-10 hidden h-28 w-28 rounded-full border-[14px] border-[#A9E0E3]/50 lg:block"></div>

    <div class="pointer-events-none absolute bottom-20 right-[38%] -z-10 hidden h-16 w-16 rounded-full bg-[#117D73]/15 blur-xl lg:block"></div>

    <!-- Main Content -->
    <div class="relative mx-auto flex w-full max-w-[1600px] items-center px-5 py-12 sm:px-8 sm:py-14 lg:px-12 lg:py-10">

        <!-- Left Content -->
        <div class="relative z-10 max-w-2xl">

            <!-- Main Heading -->
            <h1 class="text-4xl font-extrabold leading-[1.16] tracking-tight text-[#07345F] sm:text-5xl lg:text-[58px] xl:text-[66px]">
                Caring for You,
                <span class="mt-2 block text-[#117D73]">
                    Every Step of the Way.
                </span>
            </h1>

            <!-- Description -->
            <p class="mt-6 max-w-xl text-base leading-8 text-slate-600 sm:text-lg">
                Your health deserves thoughtful care and attention.
                Discover a better healthcare experience with dedicated
                medical professionals and patient-centered services.
            </p>

            <!-- Action Buttons -->
            <div class="mt-8 flex flex-col gap-4 sm:flex-row">

                <a href="{{ route('login') }}"
                   class="group inline-flex items-center justify-center gap-3 rounded-xl bg-[#117D73] px-7 py-4 text-sm font-bold text-white shadow-lg shadow-[#07345F]/15 transition duration-300 hover:-translate-y-1 hover:bg-[#0C6963] hover:shadow-xl">
                    Book Appointment

                    <svg class="h-5 w-5 transition-transform duration-300 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                    </svg>
                </a>

                <a href="#services"
                   class="group inline-flex items-center justify-center gap-3 rounded-xl border border-[#07345F]/15 bg-white/90 px-7 py-4 text-sm font-bold text-[#07345F] shadow-sm backdrop-blur transition duration-300 hover:-translate-y-1 hover:border-[#117D73] hover:text-[#117D73]">
                    Explore Our Services

                    <svg class="h-5 w-5 transition-transform duration-300 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>

            </div>

            <!-- Trust Information -->
                <div class="mt-14 flex flex-wrap items-center gap-x-10 gap-y-6 border-t border-[#07345F]/10 pt-8">
                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-[#A9E0E3]/40 bg-white/90 text-[#117D73] shadow-sm">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s8-4 8-11V5l-8-3-8 3v5c0 7 8 11 8 11z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 12 2 2 4-4"/>
                        </svg>
                    </div>

                    <div>
                        <p class="text-sm font-bold text-[#07345F]">Patient First</p>
                        <p class="mt-1 text-xs text-slate-500">Care that puts you first</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-[#A9E0E3]/40 bg-white/90 text-[#117D73] shadow-sm">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 10a7 7 0 1 0-14 0c0 5 7 11 7 11s7-6 7-11z"/>
                        </svg>
                    </div>

                    <div>
                        <p class="text-sm font-bold text-[#07345F]">Expert Doctors</p>
                        <p class="mt-1 text-xs text-slate-500">Dedicated medical care</p>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Bottom Decorative Line -->
    <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-[#117D73] via-[#A9E0E3] to-transparent"></div>

</section>
