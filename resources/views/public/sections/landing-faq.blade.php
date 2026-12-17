<!-- FAQ -->
<section class="max-w-[1400px] mx-auto px-5 md:px-10 pt-16 pb-16">
    <div class="grid md:grid-cols-[1fr_1.4fr] gap-10">
        <h2 class="reveal text-3xl md:text-[34px] font-medium tracking-tight">FAQ</h2>

        <div id="faq" class="reveal" data-delay="1">
            @php
                $faqs = [
                    ['How do I schedule an appointment?', 'Book online through ZENVORA in a few clicks. You can choose a department, select a doctor, and confirm an available time.'],
                    ['Do you accept insurance?', 'Insurance support depends on the hospital policy and provider. Our team can assist you with the information you need before your visit.'],
                    ['Can I choose my doctor?', 'Yes. Browse our doctors by department and book directly with the physician you prefer, based on availability.'],
                    ['Are walk-ins accepted?', 'Walk-ins may be accepted depending on department availability. Booking ahead helps reduce waiting time.'],
                    ['Do specialists coordinate with each other?', 'Yes. ZENVORA is designed to support connected care so departments and staff can work from shared patient information.'],
                ];
            @endphp
            @foreach ($faqs as [$q, $a])
                <div class="faq-item">
                    <button type="button" class="faq-line w-full flex items-center justify-between py-4 text-left text-[13px] font-medium">
                        {{ $q }}
                        <svg class="chev" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="faq-panel"><div><p class="py-4 text-[13px] text-neutral-600 leading-relaxed">{{ $a }}</p></div></div>
                </div>
            @endforeach
        </div>
    </div>
</section>
