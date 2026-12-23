<section id="about" class="max-w-[1400px] mx-auto px-5 md:px-10 pt-16 md:pt-20">
    <div class="grid lg:grid-cols-2 gap-14 lg:gap-24 items-center">
        <div class="reveal reveal-left relative pb-8 sm:pr-8">
            <div class="gal-item relative aspect-[4/5] bg-[#E5F5F3]">
                <img src="{{ asset('image/Gemini_Generated_Image_5eqnr55eqnr55eqn.jpeg') }}" alt="ZENVORA healthcare team" class="absolute inset-0 h-full w-full object-cover">
            </div>
            <div class="gal-item hidden sm:block absolute bottom-0 right-0 w-[42%] aspect-square border-8 border-white shadow-xl bg-[#EEF6FF]">
                <img src="{{ asset('image/Gemini_Generated_Image_dhceh3dhceh3dhce.jpeg') }}" alt="ZENVORA patient care" class="absolute inset-0 h-full w-full object-cover">
            </div>
            <div class="absolute top-6 left-6 bg-white/90 backdrop-blur rounded-2xl px-5 py-4"><div class="text-3xl font-light tracking-tight">Connected</div><div class="text-[11px] text-neutral-600">Care across departments</div></div>
        </div>
        <div class="reveal reveal-right">
            <p class="text-xs uppercase tracking-wide text-neutral-500 mb-3">{{ $websiteHome['about_eyebrow'] ?? 'About ZENVORA' }}</p>
            <h2 class="text-3xl md:text-[40px] font-medium tracking-tight leading-[1.05]">{{ $websiteHome['about_heading'] ?? 'Care that feels personal, powered by teamwork.' }}</h2>
            <p class="mt-5 text-[14px] text-neutral-600 leading-relaxed max-w-[520px]">{{ $websiteHome['about_description'] ?? 'ZENVORA is built around a simple idea: patients should not have to navigate healthcare alone. Our staff, doctors, and departments work with shared information to support better care.' }}</p>
            <ul class="mt-8 space-y-4 text-[14px]">
                <li class="flex gap-3"><span class="mt-0.5 w-5 h-5 shrink-0 rounded-full bg-[#0e0e0e] text-white grid place-items-center"><svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></svg></span>Coordinated support across medical services</li>
                <li class="flex gap-3"><span class="mt-0.5 w-5 h-5 shrink-0 rounded-full bg-[#0e0e0e] text-white grid place-items-center"><svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></svg></span>Organized records and patient information</li>
                <li class="flex gap-3"><span class="mt-0.5 w-5 h-5 shrink-0 rounded-full bg-[#0e0e0e] text-white grid place-items-center"><svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></svg></span>A smoother experience for patients and staff</li>
            </ul>
            <div class="mt-10 grid grid-cols-3 gap-6 border-t border-neutral-200 pt-8">
                <div><div class="text-3xl font-light tracking-tight">24/7</div><div class="text-[11px] text-neutral-500 mt-1">Care support</div></div>
                <div><div class="text-3xl font-light tracking-tight">Trusted</div><div class="text-[11px] text-neutral-500 mt-1">Patient focus</div></div>
                <div><div class="text-3xl font-light tracking-tight">One</div><div class="text-[11px] text-neutral-500 mt-1">Connected system</div></div>
            </div>
            <a href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}" data-book class="btn-syn mt-10 inline-flex bg-[#0e0e0e] text-white text-[11px] font-medium uppercase tracking-wide rounded-full px-6 py-3.5">Book a visit</a>
        </div>
    </div>
</section>
