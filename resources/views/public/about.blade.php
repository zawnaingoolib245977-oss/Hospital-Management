@extends('layouts.public')

@section('title', 'About Us')

@section('content')

@if (!empty($draftPreview))
    <div class="border-b border-amber-200 bg-amber-50 px-5 py-3 text-center text-sm font-semibold text-amber-900">Draft preview — visible only to Hospital Admin.</div>
@endif

{{-- =========================================================
    ABOUT HERO
========================================================== --}}
<section class="relative isolate overflow-hidden bg-[#07345F]">

    <div class="absolute inset-0">
        <img
            src="{{ asset('storage/hero/zenvora-hero-background.png') }}"
            alt="ZENVORA healthcare"
            class="h-full w-full object-cover opacity-20"
        >
        <div class="absolute inset-0 bg-gradient-to-r from-[#07345F] via-[#07345F]/95 to-[#07345F]/65"></div>
    </div>

    <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 py-20 sm:px-8 sm:py-24 lg:grid-cols-2 lg:gap-16 lg:px-10 lg:py-28">

        <div>
            <span class="inline-flex items-center gap-2 rounded-full border border-[#A9E0E3]/30 bg-white/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-[#A9E0E3]">
                {{ $websiteAbout['hero_eyebrow'] ?? 'About ZENVORA' }}
            </span>

            <h1 class="mt-6 max-w-2xl text-4xl font-bold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
                {{ $websiteAbout['hero_heading'] ?? 'Healthcare Built Around You.' }}
            </h1>

            <p class="mt-6 max-w-xl text-base leading-8 text-white/75 sm:text-lg">
                {{ $websiteAbout['hero_description'] ?? 'At ZENVORA, we believe that better healthcare begins with understanding people. Our commitment is to provide thoughtful, coordinated, and patient-centered healthcare experiences.' }}
            </p>

            <div class="mt-9 flex flex-wrap gap-4">
                <a
                    href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-[#117D73] px-7 py-3.5 text-sm font-semibold text-white shadow-lg transition hover:-translate-y-0.5 hover:bg-[#0D9488]"
                >
                    {{ $websiteAbout['hero_button'] ?? 'Book an Appointment' }}

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                    </svg>
                </a>

                <a
                    href="#who-we-are"
                    class="inline-flex items-center justify-center rounded-full border border-white/40 px-7 py-3.5 text-sm font-semibold text-white transition hover:border-[#A9E0E3] hover:bg-white/10"
                >
                    {{ $websiteAbout['hero_secondary_button'] ?? 'Discover Our Story' }}
                </a>
            </div>
        </div>

        {{-- Hero Information Card --}}
        <div class="relative mx-auto w-full max-w-lg">
            <div class="absolute -right-5 -top-5 h-32 w-32 rounded-full bg-[#117D73]/30 blur-3xl"></div>
            <div class="absolute -bottom-5 -left-5 h-32 w-32 rounded-full bg-[#A9E0E3]/20 blur-3xl"></div>

            <div class="relative rounded-[2rem] border border-white/15 bg-white/10 p-6 shadow-2xl backdrop-blur-md sm:p-9">

                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#A9E0E3]/15 text-[#A9E0E3]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s8-4 8-11V5l-8-3-8 3v5c0 7 8 11 8 11Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
                    </svg>
                </div>

                <p class="mt-7 text-sm font-semibold uppercase tracking-[0.18em] text-[#A9E0E3]">
                    {{ $websiteAbout['commitment_eyebrow'] ?? 'Our Commitment' }}
                </p>

                <h2 class="mt-3 text-2xl font-bold leading-snug text-white sm:text-3xl">
                    {{ $websiteAbout['commitment_heading'] ?? 'Intelligent Healthcare, Better Tomorrow.' }}
                </h2>

                <p class="mt-5 text-sm leading-7 text-white/70">
                    {{ $websiteAbout['commitment_description'] ?? 'Bringing people, healthcare professionals, and essential hospital services together through a more connected healthcare experience.' }}
                </p>

                <div class="mt-8 border-t border-white/15 pt-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#117D73]/30 text-[#A9E0E3]">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-8-4.5-8-11a8 8 0 1 1 16 0c0 6.5-8 11-8 11Z"/>
                                <circle cx="12" cy="10" r="2.5"/>
                            </svg>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-white">
                                Patient-Centered Care
                            </p>
                            <p class="mt-1 text-xs text-white/60">
                                Every patient matters.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>


{{-- =========================================================
    WHO WE ARE
========================================================== --}}
<section id="who-we-are" class="scroll-mt-24 bg-white py-20 sm:py-24 lg:py-28">

    <div class="mx-auto grid max-w-7xl items-center gap-14 px-5 sm:px-8 lg:grid-cols-2 lg:gap-20 lg:px-10">

        {{-- Visual Side --}}
        <div class="relative mx-auto w-full max-w-xl">

            <div class="relative overflow-hidden rounded-[2rem] bg-[#EAF5F5] p-7 sm:p-10">

                <div class="absolute -right-10 -top-10 h-48 w-48 rounded-full bg-[#A9E0E3]/40"></div>
                <div class="absolute -bottom-12 -left-10 h-48 w-48 rounded-full bg-[#117D73]/10"></div>

                <div class="relative flex min-h-[340px] flex-col justify-between sm:min-h-[390px]">

                    <div class="flex items-center justify-between">
                        <span class="rounded-full bg-white px-4 py-2 text-xs font-semibold uppercase tracking-wider text-[#117D73] shadow-sm">
                            Our Identity
                        </span>

                        <svg xmlns="http://www.w3.org/2000/svg" class="h-9 w-9 text-[#117D73]/70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s8-4 8-11V5l-8-3-8 3v5c0 7 8 11 8 11Z"/>
                        </svg>
                    </div>

                    <div class="py-10 text-center">
                        <div class="mx-auto flex h-28 w-28 items-center justify-center rounded-[2rem] bg-[#07345F] shadow-xl shadow-[#07345F]/20 sm:h-36 sm:w-36">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 text-white sm:h-20 sm:w-20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s8-4 8-11V5l-8-3-8 3v5c0 7 8 11 8 11Z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v8m-4-4h8"/>
                            </svg>
                        </div>

                        <h3 class="mt-7 text-3xl font-bold tracking-wide text-[#07345F]">
                            ZENVORA
                        </h3>

                        <p class="mt-2 text-sm font-medium tracking-wide text-[#117D73]">
                            Intelligent Healthcare
                        </p>
                    </div>

                    <div class="flex items-center justify-center gap-3 text-sm font-medium text-[#07345F]/70">
                        <span class="h-px w-10 bg-[#117D73]/40"></span>
                        Care • Trust • Excellence
                        <span class="h-px w-10 bg-[#117D73]/40"></span>
                    </div>

                </div>
            </div>

            <div class="absolute -bottom-6 right-5 rounded-2xl bg-white px-5 py-4 shadow-xl shadow-slate-200/70 sm:right-8">
                <p class="text-sm font-bold text-[#07345F]">
                    Better Care
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    A better healthcare experience
                </p>
            </div>

        </div>

        {{-- Content Side --}}
        <div>
            <span class="text-xs font-bold uppercase tracking-[0.2em] text-[#117D73]">
                Who We Are
            </span>

            <h2 class="mt-4 text-3xl font-bold leading-tight text-[#07345F] sm:text-4xl lg:text-[2.7rem]">
                {{ $websiteAbout['who_heading'] ?? 'A Healthcare Experience That Puts People First' }}
            </h2>

            <p class="mt-6 text-base leading-8 text-slate-600">
                {{ $websiteAbout['who_paragraph_one'] ?? 'ZENVORA is designed around the idea that healthcare should be accessible, coordinated, and centered on the needs of every individual.' }}
            </p>

            <p class="mt-4 text-base leading-8 text-slate-600">
                We bring together essential hospital operations and healthcare
                services within an integrated environment. From patient
                registration and appointments to medical records and
                departmental coordination, our goal is to support a smoother
                healthcare journey.
            </p>

            <p class="mt-4 text-base leading-8 text-slate-600">
                With a focus on trust, compassion, and continuous improvement,
                ZENVORA aims to create a healthcare environment where patients
                feel valued and healthcare professionals can work more
                effectively.
            </p>

            <div class="mt-8 grid grid-cols-2 gap-4">
                <div class="rounded-2xl border border-[#DCECEC] bg-[#F4FAFA] p-5">
                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73]">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 0 0-5-3.87M9 20H2v-2a4 4 0 0 1 7.75-1.4M15 20v-2a4 4 0 0 0-6-3.46M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-4a3 3 0 1 0-6 0"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-[#07345F]">
                        People First
                    </h3>
                    <p class="mt-2 text-xs leading-6 text-slate-500">
                        Understanding and respecting every patient's needs.
                    </p>
                </div>

                <div class="rounded-2xl border border-[#DCECEC] bg-[#F4FAFA] p-5">
                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-[#117D73]/10 text-[#117D73]">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-[#07345F]">
                        Connected Care
                    </h3>
                    <p class="mt-2 text-xs leading-6 text-slate-500">
                        Supporting coordinated hospital services.
                    </p>
                </div>
            </div>

        </div>

    </div>
</section>


{{-- =========================================================
    MISSION & VISION
========================================================== --}}
<section class="bg-[#F0F8F8] py-20 sm:py-24 lg:py-28">

    <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">

        <div class="mx-auto max-w-2xl text-center">
            <span class="text-xs font-bold uppercase tracking-[0.2em] text-[#117D73]">
                Our Purpose
            </span>

            <h2 class="mt-4 text-3xl font-bold text-[#07345F] sm:text-4xl">
                What Guides Us Forward
            </h2>

            <p class="mt-5 text-base leading-7 text-slate-600">
                Our mission and vision shape the way we think about healthcare
                and the experience we strive to create.
            </p>
        </div>

        <div class="mt-14 grid gap-7 md:grid-cols-2">

            {{-- Mission --}}
            <div class="group rounded-[1.75rem] bg-white p-8 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-[#07345F]/5 sm:p-10">

                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#07345F] text-white transition group-hover:bg-[#117D73]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36-6.36-1.42 1.42M7.05 16.95l-1.42 1.42m12.73 0-1.42-1.42M7.05 7.05 5.63 5.63"/>
                        <circle cx="12" cy="12" r="5"/>
                    </svg>
                </div>

                <p class="mt-7 text-xs font-bold uppercase tracking-[0.2em] text-[#117D73]">
                    Our Mission
                </p>

                <h3 class="mt-3 text-2xl font-bold text-[#07345F]">
                    {{ $websiteAbout['mission_heading'] ?? 'Making Better Healthcare Possible' }}
                </h3>

                <p class="mt-5 text-sm leading-8 text-slate-600">
                    {{ $websiteAbout['mission_description'] ?? 'Our mission is to support quality, patient-centered healthcare by encouraging compassionate service, effective coordination, and the responsible use of technology in hospital management.' }}
                </p>

            </div>

            {{-- Vision --}}
            <div class="group rounded-[1.75rem] bg-[#07345F] p-8 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-[#07345F]/10 sm:p-10">

                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/10 text-[#A9E0E3] transition group-hover:bg-[#117D73] group-hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </div>

                <p class="mt-7 text-xs font-bold uppercase tracking-[0.2em] text-[#A9E0E3]">
                    Our Vision
                </p>

                <h3 class="mt-3 text-2xl font-bold text-white">
                    {{ $websiteAbout['vision_heading'] ?? 'A Smarter, Healthier Tomorrow' }}
                </h3>

                <p class="mt-5 text-sm leading-8 text-white/70">
                    Our vision is to contribute to a future where healthcare
                    is more connected, efficient, and accessible, creating
                    better experiences for patients and healthcare
                    professionals alike.
                </p>

            </div>

        </div>
    </div>
</section>


{{-- =========================================================
    CORE VALUES
========================================================== --}}
<section class="bg-white py-20 sm:py-24 lg:py-28">

    <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">

        <div class="mx-auto max-w-2xl text-center">
            <span class="text-xs font-bold uppercase tracking-[0.2em] text-[#117D73]">
                Our Core Values
            </span>

            <h2 class="mt-4 text-3xl font-bold text-[#07345F] sm:text-4xl">
                The Values Behind Our Care
            </h2>

            <p class="mt-5 text-base leading-7 text-slate-600">
                The principles that guide our approach to people, service,
                and continuous improvement.
            </p>
        </div>

        <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

            {{-- Compassion --}}
            <div class="rounded-2xl border border-slate-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#A9E0E3] hover:shadow-lg">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#E8F5F4] text-[#117D73]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21l7.78-7.55 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/>
                    </svg>
                </div>
                <h3 class="mt-6 text-lg font-bold text-[#07345F]">Compassion</h3>
                <p class="mt-3 text-sm leading-7 text-slate-500">
                    Treating every individual with kindness, empathy,
                    dignity, and understanding.
                </p>
            </div>

            {{-- Excellence --}}
            <div class="rounded-2xl border border-slate-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#A9E0E3] hover:shadow-lg">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#E8F5F4] text-[#117D73]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 2.8 5.67 6.2.9-4.5 4.39 1.06 6.2L12 17.23l-5.56 2.93 1.06-6.2L3 9.57l6.2-.9L12 3Z"/>
                    </svg>
                </div>
                <h3 class="mt-6 text-lg font-bold text-[#07345F]">Excellence</h3>
                <p class="mt-3 text-sm leading-7 text-slate-500">
                    Striving for high standards and continuous improvement
                    in everything we do.
                </p>
            </div>

            {{-- Integrity --}}
            <div class="rounded-2xl border border-slate-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#A9E0E3] hover:shadow-lg">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#E8F5F4] text-[#117D73]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s8-4 8-11V5l-8-3-8 3v5c0 7 8 11 8 11Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
                    </svg>
                </div>
                <h3 class="mt-6 text-lg font-bold text-[#07345F]">Integrity</h3>
                <p class="mt-3 text-sm leading-7 text-slate-500">
                    Building trust through honesty, accountability,
                    and responsible service.
                </p>
            </div>

            {{-- Innovation --}}
            <div class="rounded-2xl border border-slate-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#A9E0E3] hover:shadow-lg">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#E8F5F4] text-[#117D73]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 18h6m-5 4h4m-2-20a7 7 0 0 0-4 12.75c.7.48 1 1.2 1 2.25h6c0-1.05.3-1.77 1-2.25A7 7 0 0 0 12 2Z"/>
                    </svg>
                </div>
                <h3 class="mt-6 text-lg font-bold text-[#07345F]">Innovation</h3>
                <p class="mt-3 text-sm leading-7 text-slate-500">
                    Embracing thoughtful technology and new ideas
                    to improve healthcare experiences.
                </p>
            </div>

            {{-- Patient Centered --}}
            <div class="rounded-2xl border border-slate-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#A9E0E3] hover:shadow-lg">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#E8F5F4] text-[#117D73]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <circle cx="12" cy="8" r="4"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 21v-2a7 7 0 0 1 14 0v2M12 10v4m-2-2h4"/>
                    </svg>
                </div>
                <h3 class="mt-6 text-lg font-bold text-[#07345F]">Patient-Centered Care</h3>
                <p class="mt-3 text-sm leading-7 text-slate-500">
                    Keeping patients' needs, comfort, and well-being
                    at the heart of our approach.
                </p>
            </div>

            {{-- Collaboration --}}
            <div class="rounded-2xl border border-slate-100 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#A9E0E3] hover:shadow-lg">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#E8F5F4] text-[#117D73]">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-4a3 3 0 1 0 0 6"/>
                    </svg>
                </div>
                <h3 class="mt-6 text-lg font-bold text-[#07345F]">Collaboration</h3>
                <p class="mt-3 text-sm leading-7 text-slate-500">
                    Encouraging teamwork and communication
                    across healthcare services.
                </p>
            </div>

        </div>
    </div>
</section>


{{-- =========================================================
    WHY CHOOSE ZENVORA
========================================================== --}}
<section class="bg-[#F0F8F8] py-20 sm:py-24 lg:py-28">

    <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">

        <div class="grid items-center gap-14 lg:grid-cols-2 lg:gap-20">

            <div>
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-[#117D73]">
                    Why Choose ZENVORA
                </span>

                <h2 class="mt-4 text-3xl font-bold leading-tight text-[#07345F] sm:text-4xl">
                    A More Connected Approach to Healthcare
                </h2>

                <p class="mt-6 text-base leading-8 text-slate-600">
                    Healthcare involves more than individual services.
                    It requires communication, coordination, and a shared
                    commitment to patient well-being.
                </p>

                <p class="mt-4 text-base leading-8 text-slate-600">
                    ZENVORA is built to support a connected hospital
                    environment through integrated management and
                    patient-focused services.
                </p>

                <a
                    href="{{ route('home') }}#departments"
                    class="mt-8 inline-flex items-center gap-2 text-sm font-bold text-[#117D73] transition hover:gap-3"
                >
                    Explore Our Departments

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                    </svg>
                </a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">

                <div class="rounded-2xl bg-white p-6 shadow-sm">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#07345F] text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m-9-9h18"/>
                            <circle cx="12" cy="12" r="9"/>
                        </svg>
                    </div>
                    <h3 class="mt-5 font-bold text-[#07345F]">
                        Integrated Services
                    </h3>
                    <p class="mt-2 text-sm leading-7 text-slate-500">
                        Supporting essential hospital operations
                        within a connected environment.
                    </p>
                </div>

                <div class="rounded-2xl bg-white p-6 shadow-sm sm:mt-10">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#117D73] text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-4a3 3 0 1 0 0 6"/>
                        </svg>
                    </div>
                    <h3 class="mt-5 font-bold text-[#07345F]">
                        Coordinated Care
                    </h3>
                    <p class="mt-2 text-sm leading-7 text-slate-500">
                        Encouraging communication between
                        healthcare teams and departments.
                    </p>
                </div>

                <div class="rounded-2xl bg-white p-6 shadow-sm">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#117D73] text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h6M7 16h4"/>
                        </svg>
                    </div>
                    <h3 class="mt-5 font-bold text-[#07345F]">
                        Organized Management
                    </h3>
                    <p class="mt-2 text-sm leading-7 text-slate-500">
                        Supporting organized patient information
                        and hospital workflows.
                    </p>
                </div>

                <div class="rounded-2xl bg-white p-6 shadow-sm sm:mt-10">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#07345F] text-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 11V7m0 8h.01M5.64 5.64a9 9 0 1 0 12.72 0 9 9 0 0 0-12.72 0Z"/>
                        </svg>
                    </div>
                    <h3 class="mt-5 font-bold text-[#07345F]">
                        Responsible Technology
                    </h3>
                    <p class="mt-2 text-sm leading-7 text-slate-500">
                        Using technology to support better
                        healthcare experiences.
                    </p>
                </div>

            </div>
        </div>
    </div>
</section>


{{-- =========================================================
    FINAL CALL TO ACTION
========================================================== --}}
<section class="relative isolate overflow-hidden bg-[#07345F] py-20 sm:py-24">

    <div class="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-[#117D73]/25 blur-3xl"></div>
    <div class="absolute -bottom-28 -left-20 h-72 w-72 rounded-full bg-[#A9E0E3]/10 blur-3xl"></div>

    <div class="relative mx-auto max-w-4xl px-5 text-center sm:px-8">

        <span class="text-xs font-bold uppercase tracking-[0.2em] text-[#A9E0E3]">
            Your Healthcare Journey Starts Here
        </span>

        <h2 class="mt-5 text-3xl font-bold leading-tight text-white sm:text-4xl lg:text-5xl">
            Your Health Matters.
            <span class="text-[#A9E0E3]">Let Us Care.</span>
        </h2>

        <p class="mx-auto mt-6 max-w-2xl text-base leading-8 text-white/70">
            Discover a more connected healthcare experience with ZENVORA.
            We are committed to putting people and their well-being first.
        </p>

        <div class="mt-9 flex flex-wrap justify-center gap-4">

            <a
                href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}"
                class="inline-flex items-center justify-center gap-2 rounded-full bg-[#117D73] px-8 py-3.5 text-sm font-semibold text-white shadow-lg transition hover:-translate-y-0.5 hover:bg-[#0D9488]"
            >
                Book an Appointment

                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                </svg>
            </a>

            <a
                href="{{ route('home') }}"
                class="inline-flex items-center justify-center rounded-full border border-white/30 px-8 py-3.5 text-sm font-semibold text-white transition hover:bg-white/10"
            >
                Back to Home
            </a>

        </div>

    </div>
</section>

@endsection
