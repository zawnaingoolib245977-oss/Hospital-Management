<section id="home" class="hero-section relative h-[100svh] min-h-0 max-h-none overflow-hidden bg-[#cdbfb9]">
    <img src="{{ asset('image/HeroBackground2.jpeg') }}" alt="ZENVORA healthcare"
        class="hero-photo absolute inset-0 h-full w-full object-cover object-center" />
    <div class="absolute inset-0 bg-gradient-to-r from-[#cdbfb9]/75 via-[#cdbfb9]/20 to-transparent md:from-transparent"></div>

    <div class="relative z-10 max-w-[1400px] mx-auto h-full px-5 md:px-10 flex flex-col justify-center pt-28 pb-10">
        <p class="fade-in text-white/90 text-xs md:text-sm uppercase tracking-wide mb-3" style="animation-delay:.2s">{{ $websiteHome['hero_eyebrow'] ?? 'Intelligent Healthcare' }}</p>

        <h1 class="hero-title text-white font-medium uppercase text-[56px] sm:text-[84px] lg:text-[112px] xl:text-[124px] max-w-[760px]">
            <span class="word"><span style="animation-delay:.25s">{{ $websiteHome['hero_line_one'] ?? 'Healthcare' }}</span></span><br />
            <span class="word"><span style="animation-delay:.4s">
                    <span class="inline-block align-middle w-[0.85em] h-[0.5em] rounded-md overflow-hidden bg-gradient-to-br from-rose-200 to-amber-100 mr-2 -translate-y-1">
                        <img src="{{ asset('image/download-static.png') }}" alt="" class="w-full h-full object-cover" />
                    </span>{{ $websiteHome['hero_line_two'] ?? 'Designed' }}
                </span></span><br />
            <span class="word"><span style="animation-delay:.55s">{{ $websiteHome['hero_line_three'] ?? 'Around you' }}</span></span>
        </h1>

        <div class="fade-in mt-8 flex flex-wrap gap-3" style="animation-delay:.9s">
            <a href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}" data-book class="btn-syn inline-flex items-center gap-2 bg-[#0e0e0e] text-white text-[11px] font-medium uppercase tracking-wide rounded-full px-6 py-3.5">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <rect x="3" y="5" width="18" height="16" rx="2" />
                    <path d="M3 10h18M8 3v4M16 3v4" />
                </svg>
                {{ $websiteHome['hero_primary_button'] ?? 'Book an Appointment' }}
            </a>
            <a href="#doctors" class="btn-syn inline-flex items-center gap-2 bg-white text-[#0e0e0e] text-[11px] font-medium uppercase tracking-wide rounded-full px-6 py-3.5">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                {{ $websiteHome['hero_secondary_button'] ?? 'Find a Doctor' }}
            </a>
        </div>

        @php
        $doctorCount = \App\Models\DoctorProfile::query()->whereHas('staff.employmentStatusOption', fn ($q) => $q->where('key', 'active'))->count();
        $departmentCount = \App\Models\Department::query()->active()->count();
        @endphp
        <div class="hidden md:flex absolute right-10 top-[26%] flex-col items-end gap-8 text-white text-right">
            <div class="fade-in" style="animation-delay:1s">
                <div class="text-5xl font-light tracking-tight"><span data-count="24" data-suffix="/7">24/7</span></div>
                <div class="text-[11px] opacity-80">Care-focused support</div>
            </div>
            <div class="fade-in" style="animation-delay:1.15s">
                <div class="text-5xl font-light tracking-tight"><span data-count="{{ max($doctorCount, 1) }}" data-suffix="+">{{ max($doctorCount, 1) }}+</span></div>
                <div class="text-[11px] opacity-80">Medical professionals</div>
            </div>
            <div class="fade-in" style="animation-delay:1.3s">
                <div class="text-5xl font-light tracking-tight"><span data-count="{{ max($departmentCount, 1) }}" data-suffix="">{{ max($departmentCount, 1) }}</span></div>
                <div class="text-[11px] opacity-80">Medical departments</div>
            </div>
            <div class="fade-in" style="animation-delay:1.45s">
                <div class="text-5xl font-light tracking-tight">Trusted</div>
                <div class="text-[11px] opacity-80">Patient-centered service</div>
            </div>
        </div>

        <!-- <p class="hero-bottom-copy fade-in absolute left-5 md:left-10 bottom-10 max-w-[420px] text-white text-[13px] leading-snug" style="animation-delay:1.1s">
            From routine checkups to specialized treatment, ZENVORA brings healthcare services together in one connected experience.
        </p> -->

        <a href="#departments" class="hero-scroll fade-in absolute right-5 md:right-10 bottom-10 w-24 h-11 rounded-full border border-white/70 grid place-items-center text-white hover:bg-white/20 transition" style="animation-delay:1.3s" aria-label="Scroll down">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" class="animate-bounce">
                <path d="M12 5v14m0 0-5-5m5 5 5-5" />
            </svg>
        </a>
    </div>
</section>
