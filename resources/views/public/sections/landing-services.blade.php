<section id="services" class="max-w-[1400px] mx-auto px-5 md:px-10 pt-20 md:pt-28">
    <div class="flex items-start justify-between gap-6">
        <div>
            <h2 class="text-3xl md:text-[40px] font-medium tracking-tight leading-[1.05]">Everything you need for<br />Better health—in one place.</h2>
            <p class="mt-5 max-w-[470px] text-[13px] text-neutral-600 leading-snug">ZENVORA connects departments, specialists, and patient services in one coordinated experience.</p>
        </div>
        <div class="flex gap-3">
            <button type="button" class="arrow-btn w-[54px] h-[90px] rounded-full border border-neutral-300 grid place-items-center" data-target="#svcScroller" data-dir="-1" aria-label="Previous">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="m15 5-7 7 7 7"/></svg>
            </button>
            <button type="button" class="arrow-btn w-[54px] h-[90px] rounded-full border border-neutral-300 grid place-items-center" data-target="#svcScroller" data-dir="1" aria-label="Next">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="m9 5 7 7-7 7"/></svg>
            </button>
        </div>
    </div>

    @php
        $services = [
            ['Comprehensive Care', 'Preventive medicine through advanced specialist consultations.'],
            ['Collaborative Doctors', 'Specialists work together to build complete treatment plans.'],
            ['Modern Diagnostics', 'Laboratory testing and digital imaging with clear reporting.'],
            ['Convenient Scheduling', 'Book online and manage appointments from one place.'],
            ['Family Wellness', 'Care for every age, from pediatrics to senior health.'],
        ];
        $serviceImages = [
            'Gemini_Generated_Image_20ble520ble520bl.jpeg',
            'Gemini_Generated_Image_b8dsswb8dsswb8ds.jpeg',
            'Gemini_Generated_Image_fqk5o9fqk5o9fqk5.jpeg',
            'Gemini_Generated_Image_io68ssio68ssio68.jpeg',
            'Gemini_Generated_Image_s60wh9s60wh9s60w.jpeg',
        ];
    @endphp

    <div id="svcScroller" class="scroller mt-12">
        @foreach ($services as $i => [$title, $desc])
            <article class="service-card w-[78%] sm:w-[46%] md:w-[31%] lg:w-[23.4%] aspect-[3/4]">
                <img src="{{ asset('image/'.$serviceImages[$i]) }}" alt="{{ $title }}" class="absolute inset-0 h-full w-full object-cover">
                <div class="info"><h3 class="text-lg font-medium">{{ $title }}</h3><p class="text-[12px] opacity-90 leading-snug mt-1">{{ $desc }}</p></div>
            </article>
        @endforeach
    </div>
</section>
