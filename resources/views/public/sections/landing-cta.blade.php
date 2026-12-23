<!-- CTA -->
<section class="relative mt-5 min-h-[420px] overflow-hidden bg-[#07345F] md:mt-5 md:min-h-[500px]">
    <img src="{{ asset('image/ctabackground.jpeg') }}" 
    alt="" class="cta-parallax absolute inset-0 w-full h-[120%] object-cover object-center opacity-45" onerror="this.style.display='none'" />
    <div class="absolute inset-0 bg-gradient-to-r from-[#07345F]/85 via-[#07345F]/55 to-[#07345F]/20"></div>
    <div class="absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-black/45 to-transparent"></div>

    <div class="relative z-10 max-w-[1400px] mx-auto min-h-[420px] md:min-h-[500px] px-5 md:px-10 py-16 flex flex-col justify-center">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-8">
            <div>
                <h2 class="reveal reveal-left text-white font-medium uppercase tracking-[-0.03em] leading-[.92] text-[40px] sm:text-[56px] lg:text-[72px] max-w-[760px]">{{ $websiteHome['cta_heading'] ?? 'Your health deserves exceptional care.' }}</h2>
                <p class="reveal mt-5 text-white/90 text-[13px] leading-snug max-w-[420px]" data-delay="2">{{ $websiteHome['cta_description'] ?? "Whether you're scheduling a routine checkup or seeking specialist treatment, ZENVORA makes quality healthcare simpler and more connected." }}</p>
            </div>
            <div class="reveal flex flex-wrap gap-3" data-delay="3">
                <a href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}" data-book class="btn-syn inline-flex items-center gap-2 bg-white text-[#07345F] text-[11px] font-medium uppercase tracking-wide rounded-full px-6 py-3.5">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                    {{ $websiteHome['cta_primary_button'] ?? 'Book Appointment' }}
                </a>
                <a href="#departments" class="btn-syn inline-flex items-center gap-2 border border-white/70 text-white text-[11px] font-medium uppercase tracking-wide rounded-full px-6 py-3.5 backdrop-blur-sm hover:bg-white hover:text-[#07345F]">
                    {{ $websiteHome['cta_secondary_button'] ?? 'Find a Department' }}
                </a>
            </div>
        </div>
    </div>
</section>
