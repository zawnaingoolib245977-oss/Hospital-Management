<section id="contact" class="max-w-[1400px] mx-auto px-5 md:px-10 pt-16 md:pt-20 pb-16">
    <div class="grid lg:grid-cols-[1fr_1.15fr] gap-12 lg:gap-16">
        <div class="reveal reveal-left">
            <p class="text-xs uppercase tracking-wide text-neutral-500 mb-3">{{ $websiteContact['eyebrow'] ?? 'Contact' }}</p>
            <h2 class="text-3xl md:text-[40px] font-medium tracking-tight leading-[1.05]">{{ $websiteContact['heading'] ?? "Let's find the right care for you." }}</h2>
            <p class="mt-5 max-w-[440px] text-[14px] text-neutral-600 leading-relaxed">{{ $websiteContact['description'] ?? 'Need help with appointments or hospital services? Reach out to our team and we will assist you.' }}</p>
            <div class="mt-10 grid sm:grid-cols-2 gap-3">
                <div class="syn-chip flex items-start gap-3 border border-neutral-200 rounded-xl p-4 bg-white"><span class="w-9 h-9 shrink-0 rounded-full bg-neutral-100 grid place-items-center"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span><div><div class="text-[11px] uppercase tracking-wide text-neutral-500">Address</div><div class="text-[13px] mt-0.5 leading-snug">{{ $websiteSettings['contact_address'] ?: ($websiteContact['address'] ?? 'GantGaw Street, Yangon, Myanmar (Burma)') }}</div></div></div>
                <div class="syn-chip flex items-start gap-3 border border-neutral-200 rounded-xl p-4 bg-white"><span class="w-9 h-9 shrink-0 rounded-full bg-neutral-100 grid place-items-center"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1-2-2z"/></svg></span><div><div class="text-[11px] uppercase tracking-wide text-neutral-500">Phone</div><a href="tel:{{ $websiteSettings['contact_phone'] ?: ($websiteContact['phone'] ?? '+959797978035') }}" class="text-[13px] mt-0.5 leading-snug hover:underline">{{ $websiteSettings['contact_phone'] ?: ($websiteContact['phone'] ?? '+959797978035') }}</a></div></div>
                <div class="syn-chip flex items-start gap-3 border border-neutral-200 rounded-xl p-4 bg-white"><span class="w-9 h-9 shrink-0 rounded-full bg-neutral-100 grid place-items-center"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span><div><div class="text-[11px] uppercase tracking-wide text-neutral-500">Email</div><a href="mailto:{{ $websiteSettings['contact_email'] ?: ($websiteContact['email'] ?? 'zenvora.hospital@gmail.com') }}" class="text-[13px] mt-0.5 leading-snug hover:underline">{{ $websiteSettings['contact_email'] ?: ($websiteContact['email'] ?? 'zenvora.hospital@gmail.com') }}</a></div></div>
                <div class="syn-chip flex items-start gap-3 border border-neutral-200 rounded-xl p-4 bg-white"><span class="w-9 h-9 shrink-0 rounded-full bg-neutral-100 grid place-items-center"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><div><div class="text-[11px] uppercase tracking-wide text-neutral-500">Hours</div><div class="text-[13px] mt-0.5 leading-snug">{{ count($websiteSettings['opening_hours'] ?? []) ? implode(' · ', $websiteSettings['opening_hours']) : ($websiteContact['hours'] ?? 'Open during hospital hours') }}</div></div></div>
            </div>
        </div>

        <div class="reveal relative h-[300px] overflow-hidden rounded-3xl border border-neutral-200 bg-white shadow-[0_30px_60px_-40px_rgba(0,0,0,.3)] sm:h-[400px] lg:h-[460px]" data-delay="2">
            <iframe
                class="absolute inset-0 h-full w-full border-0"
                src="https://maps.google.com/maps?q=16.92188,96.16378&z=16&output=embed"
                title="Map showing the hospital location on GantGaw Street, Yangon"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
            ></iframe>

            <!-- <a
                href="https://maps.apple/p/u7PSzxI~uNR6BG"
                target="_blank"
                rel="noopener noreferrer"
                class="absolute bottom-4 right-2 rounded-full bg-white px-4 py-3 text-xs font-medium text-neutral-700 shadow-md transition hover:text-[#117D73] sm:bottom-6 sm:right-6"
            >Open in Apple Maps</a> -->
        </div>
    </div>
</section>
