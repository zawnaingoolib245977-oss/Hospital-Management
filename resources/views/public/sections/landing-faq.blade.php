<!-- FAQ -->
<section class="max-w-[1400px] mx-auto px-5 md:px-10 pt-16 pb-16">
    <div class="grid md:grid-cols-[1fr_1.4fr] gap-10">
        <h2 class="reveal text-3xl md:text-[34px] font-medium tracking-tight">FAQ</h2>

        <div id="faq" class="reveal" data-delay="1">
            @php
                $faqs = collect($websiteHome['faqs'] ?? [])->map(fn ($faq) => [$faq['question'] ?? '', $faq['answer'] ?? ''])->all();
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
