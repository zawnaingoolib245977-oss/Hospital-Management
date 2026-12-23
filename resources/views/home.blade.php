@extends('layouts.public')

@section('title', ($websiteSettings['website_name'] ?? 'ZENVORA').' | '.($websiteSettings['tagline'] ?? 'Intelligent Healthcare. Better Tomorrow'))

@push('styles')
<style>
    body.synora-landing { font-family: 'Inter Tight', system-ui, sans-serif; background: #fff; color: #0e0e0e; -webkit-font-smoothing: antialiased; overflow-x: hidden; }
    html { scroll-padding-top: 96px; }

    .hero-bg {
        background:
            radial-gradient(60% 55% at 12% 30%, rgba(120,170,175,.55) 0%, transparent 65%),
            radial-gradient(50% 50% at 90% 85%, rgba(205,160,160,.55) 0%, transparent 70%),
            linear-gradient(135deg, #cdbfb9 0%, #d9b9b4 55%, #c9a9a7 100%);
    }
    .hero-title { letter-spacing: -0.035em; line-height: .92; }

    @media (max-height: 700px) {
        .hero-section {
            min-height: 0;
        }
        .hero-section > .relative {
            padding-top: 6rem;
            padding-bottom: 1.5rem;
        }
        .hero-section .hero-title {
            font-size: clamp(2.75rem, 9.5vh, 5rem);
        }
        .hero-section .hero-bottom-copy,
        .hero-section .hero-scroll {
            display: none;
        }
    }

    .reveal { opacity: 0; transform: translateY(36px); transition: opacity .9s cubic-bezier(.2,.7,.2,1), transform .9s cubic-bezier(.2,.7,.2,1); will-change: transform, opacity; }
    .reveal.is-visible { opacity: 1; transform: none; }
    .reveal-left  { transform: translateX(-40px); }
    .reveal-right { transform: translateX(40px); }
    .reveal[data-delay="1"] { transition-delay: .1s; }
    .reveal[data-delay="2"] { transition-delay: .2s; }
    .reveal[data-delay="3"] { transition-delay: .3s; }
    .reveal[data-delay="4"] { transition-delay: .4s; }

    .word { display: inline-block; overflow: hidden; vertical-align: bottom; }
    .word > span { display: inline-block; transform: translateY(110%); animation: wordUp 1s cubic-bezier(.2,.8,.2,1) forwards; }
    @keyframes wordUp { to { transform: translateY(0); } }
    .fade-in { opacity: 0; animation: fadeIn 1s ease forwards; }
    @keyframes fadeIn { to { opacity: 1; } }
    .hero-photo { animation: slowZoom 18s ease-in-out infinite alternate; }
    @keyframes slowZoom { from { transform: scale(1); } to { transform: scale(1.06); } }

    .btn-syn { transition: transform .3s ease, box-shadow .3s ease, background .3s ease, color .3s ease; }
    .btn-syn:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -8px rgba(0,0,0,.35); }
    .btn-syn:active { transform: translateY(0); }

    .scroller { display: flex; gap: 1.25rem; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; scrollbar-width: none; }
    .scroller::-webkit-scrollbar { display: none; }
    .scroller > * { scroll-snap-align: start; flex-shrink: 0; }
    .arrow-btn { transition: background .25s ease, color .25s ease, transform .25s ease, opacity .25s; }
    .arrow-btn:hover { background: #0e0e0e; color: #fff; transform: scale(1.06); }
    .arrow-btn:disabled { opacity: .35; pointer-events: none; }

    .service-card { position: relative; overflow: hidden; border-radius: 1rem; }
    .service-card img, .service-card .ph { transition: transform .9s cubic-bezier(.2,.7,.2,1); }
    .service-card:hover img, .service-card:hover .ph { transform: scale(1.07); }
    .service-card::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(7,52,95,.92) 0%, rgba(17,125,115,.35) 35%, transparent 65%); pointer-events: none; transition: opacity .4s; }
    .service-card .info { position: absolute; left: 1.1rem; right: 1.1rem; bottom: 1.1rem; z-index: 2; color: #fff; transition: transform .5s cubic-bezier(.2,.7,.2,1); }
    .service-card:hover .info { transform: translateY(-6px); }

    .syn-chip { transition: transform .35s ease, box-shadow .35s ease, border-color .35s; }
    .syn-chip:hover { transform: translateY(-3px); box-shadow: 0 12px 24px -12px rgba(0,0,0,.25); border-color: #cfcfcf; }
    .syn-chip svg { transition: transform .4s ease; }
    .syn-chip:hover svg { transform: rotate(-8deg) scale(1.15); }

    .gal-item { transition: transform .6s cubic-bezier(.2,.7,.2,1); overflow: hidden; border-radius: 1.5rem; }
    .gal-item:hover { transform: translateY(-6px); }
    .gal-item img, .gal-item .ph { transition: transform 1s ease; }
    .gal-item:hover img, .gal-item:hover .ph { transform: scale(1.08); }

    .faq-panel { display: grid; grid-template-rows: 0fr; transition: grid-template-rows .45s cubic-bezier(.2,.7,.2,1), opacity .45s; opacity: 0; }
    .faq-panel > div { overflow: hidden; }
    .faq-item.open .faq-panel { grid-template-rows: 1fr; opacity: 1; }
    .faq-item .chev { transition: transform .4s ease; }
    .faq-item.open .chev { transform: rotate(180deg); }
    .faq-line { position: relative; }
    .faq-line::after { content:''; position:absolute; left:0; bottom:0; height:1px; width:100%; background:#d9d9d9; }
    .faq-line::before { content:''; position:absolute; left:0; bottom:0; height:1px; width:0; background:#0e0e0e; transition: width .5s ease; z-index:1; }
    .faq-item:hover .faq-line::before, .faq-item.open .faq-line::before { width: 100%; }

    .nav-link-landing { position: relative; }
    .nav-link-landing::after { content:''; position:absolute; left:0; bottom:-4px; width:0; height:1px; background:#0e0e0e; transition: width .3s ease; }
    .nav-link-landing:hover::after, .nav-link-landing.active::after { width:100%; }
    .dept-card { transition: transform .45s cubic-bezier(.2,.7,.2,1), background .35s ease, color .35s ease, box-shadow .35s ease, border-color .35s; }
    .dept-card:hover { transform: translateY(-6px); background: #07345F; color: #fff; border-color: #07345F; box-shadow: 0 24px 40px -22px rgba(7,52,95,.45); }
    .dept-ic { transition: background .4s ease, color .4s ease, transform .4s ease; }
    .dept-card:hover .dept-ic { background: #fff; color: #07345F; transform: rotate(-8deg) scale(1.08); }
    .dept-arrow { opacity: .4; transition: transform .4s ease, opacity .4s ease; }
    .dept-card:hover .dept-arrow { transform: translate(4px,-4px); opacity: 1; }

    .doc-filter { transition: background .3s ease, color .3s ease, border-color .3s ease, transform .3s ease; }
    .doc-filter:hover { transform: translateY(-2px); border-color: #0e0e0e; }
    .doc-filter.active { background: #0e0e0e; color: #fff; border-color: #0e0e0e; }
    .doc-photo > .ph, .doc-photo > img { transition: transform 1s cubic-bezier(.2,.7,.2,1); }
    .doc-card:hover .doc-photo > .ph, .doc-card:hover .doc-photo > img { transform: scale(1.06); }
    .doc-book { opacity: 0; transform: translateY(14px); transition: opacity .45s ease, transform .45s cubic-bezier(.2,.7,.2,1), background .3s; }
    .doc-card:hover .doc-book, .doc-card:focus-within .doc-book { opacity: 1; transform: none; }
    @media (hover: none) { .doc-book { opacity: 1; transform: none; } }
    @keyframes pop { from { opacity: 0; transform: scale(.94) translateY(12px); } to { opacity: 1; transform: none; } }
    .pop { animation: pop .55s cubic-bezier(.2,.7,.2,1) both; }

    .ph { background: linear-gradient(135deg,#cbbfb7,#9fb1c4); width:100%; height:100%; }
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { animation: none !important; transition: none !important; }
        .reveal, .word > span, .fade-in { opacity: 1 !important; transform: none !important; }
    }
</style>
@endpush

@section('content')
    @if (!empty($draftPreview))
        <div class="relative z-20 border-b border-amber-200 bg-amber-50 px-5 py-3 text-center text-sm font-semibold text-amber-900">Draft preview — visible only to Hospital Admin.</div>
    @endif
    @include('public.sections.landing-hero')
    @include('public.sections.landing-departments')
    @include('public.sections.landing-doctors')
    @include('public.sections.landing-services')
    @include('public.sections.landing-about')
    @include('public.sections.landing-features')
    @include('public.sections.landing-faq')
    @include('public.sections.landing-contact')
    @include('public.sections.landing-cta')
@endsection

@push('scripts')
<script>
    const io = new IntersectionObserver((entries) => {
        entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); } });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    document.querySelectorAll('.reveal').forEach(el => io.observe(el));

    document.querySelectorAll('.arrow-btn').forEach(btn => {
        const scroller = document.querySelector(btn.dataset.target);
        const dir = Number(btn.dataset.dir);
        btn.addEventListener('click', () => {
            const card = scroller && scroller.firstElementChild;
            if (!card) return;
            const step = card.getBoundingClientRect().width + 20;
            scroller.scrollBy({ left: dir * step, behavior: 'smooth' });
        });
    });

    document.querySelectorAll('#faq .faq-item').forEach(item => {
        item.querySelector('button').addEventListener('click', () => {
            const wasOpen = item.classList.contains('open');
            document.querySelectorAll('#faq .faq-item').forEach(i => i.classList.remove('open'));
            if (!wasOpen) item.classList.add('open');
        });
    });

    const spyLinks = [...document.querySelectorAll('.nav-link-landing[href*="#"]')].filter(a => a.getAttribute('href').includes('#'));
    const spyMap = new Map();
    spyLinks.forEach(a => {
        const id = a.getAttribute('href').split('#').pop();
        if (!spyMap.has(id)) spyMap.set(id, []);
        spyMap.get(id).push(a);
    });
    const spy = new IntersectionObserver((entries) => {
        entries.forEach(en => {
            if (en.isIntersecting) {
                spyLinks.forEach(l => l.classList.remove('active'));
                const candidates = spyMap.get(en.target.id) || [];
                candidates.forEach(l => l.classList.add('active'));
            }
        });
    }, { rootMargin: '-45% 0px -50% 0px' });
    spyMap.forEach((_, id) => { const s = document.getElementById(id); if (s) spy.observe(s); });

    const docBtns = document.querySelectorAll('.doc-filter');
    const docCards = document.querySelectorAll('.doc-card');
    function filterDoctors(dept) {
        docBtns.forEach(b => b.classList.toggle('active', b.dataset.filter === dept));
        docCards.forEach(c => {
            const show = dept === 'all' || c.dataset.dept === dept;
            c.style.display = show ? '' : 'none';
            if (show) { c.classList.add('is-visible'); c.classList.remove('pop'); void c.offsetWidth; c.classList.add('pop'); }
        });
    }
    docBtns.forEach(b => b.addEventListener('click', () => filterDoctors(b.dataset.filter)));
    document.querySelectorAll('.dept-card').forEach(c => c.addEventListener('click', () => filterDoctors(c.dataset.dept || 'all')));

    document.querySelectorAll('[data-count]').forEach(el => {
        const target = +el.dataset.count, suffix = el.dataset.suffix || '';
        const start = performance.now() + 1000, dur = 1600;
        const tick = (t) => {
            const p = Math.min(Math.max((t - start) / dur, 0), 1);
            el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))) + (p === 1 ? suffix : '');
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });

    const cta = document.querySelector('.cta-parallax');
    if (cta) {
        const section = cta.parentElement;
        window.addEventListener('scroll', () => {
            const r = section.getBoundingClientRect();
            if (r.top < innerHeight && r.bottom > 0) cta.style.transform = `translateY(${-r.top * 0.12}px)`;
        }, { passive: true });
    }
</script>
@endpush
