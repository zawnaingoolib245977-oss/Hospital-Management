<section
    id="departments"
    class="relative isolate scroll-mt-[77px] overflow-hidden bg-[#F0F8F8] py-8 sm:py-10 lg:py-12"
>
<!-- PREMIUM ABSTRACT MEDICAL WAVE DECORATION -->
<div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 overflow-hidden">
    <div class="absolute -right-40 -top-32 h-[520px] w-[720px] rotate-[-12deg] rounded-[48%_52%_35%_65%/45%_35%_65%_55%] bg-gradient-to-bl from-[#A9E0E3]/45 via-[#DDF2EF]/35 to-transparent"></div>
    <svg class="absolute -right-20 -top-8 h-[420px] w-[650px] opacity-35"
         viewBox="0 0 650 420" fill="none">
        <path d="M650 20C490 30 470 160 340 175C210 190 150 100 0 155" stroke="#117D73" stroke-width="1.5"/>
        <path d="M650 65C500 75 475 205 350 220C220 235 145 145 0 200" stroke="#07345F" stroke-width="1"/>
        <path d="M650 110C510 120 485 250 360 265C230 280 155 190 0 245" stroke="#117D73" stroke-width="1"/>
    </svg>
    <div class="absolute -left-56 top-[25%] h-[560px] w-[520px] rotate-[28deg] rounded-[45%_55%_65%_35%/55%_40%_60%_45%] bg-gradient-to-tr from-[#A9E0E3]/35 via-[#E5F5F3]/30 to-transparent"></div>
    <div class="absolute -bottom-48 -right-40 h-[520px] w-[720px] rotate-[12deg] rounded-[55%_45%_30%_70%/50%_55%_45%_50%] bg-gradient-to-tl from-[#A9E0E3]/45 via-[#DDF2EF]/30 to-transparent"></div>
    <div class="absolute right-[14%] top-[24%] h-3 w-3 rounded-full bg-[#117D73]/25"></div>
    <div class="absolute right-[20%] top-[30%] h-6 w-6 rounded-full border-2 border-[#117D73]/20"></div>
    <div class="absolute bottom-[24%] left-[38%] h-4 w-4 rounded-full border-2 border-[#07345F]/15"></div>
    <div class="absolute bottom-[18%] left-8 h-28 w-28 opacity-20"
         style="background-image: radial-gradient(#117D73 1.3px, transparent 1.3px); background-size: 17px 17px;">
    </div>
</div>

    <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <!-- Section Heading -->
        <div class="mx-auto mb-8 max-w-2xl text-center">
            <span class="inline-flex items-center gap-2 rounded-full bg-[#E0F2EF] px-4 py-2 text-sm font-bold tracking-wide text-[#117D73]">
                <span class="h-2 w-2 rounded-full bg-[#117D73]"></span>
                OUR DEPARTMENTS
            </span>

            <h2 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-[#07345F] sm:text-4xl lg:text-[44px]">
                Specialized Care for
                <span class="text-[#117D73]">Every Health Need</span>
            </h2>

            <p class="mx-auto mt-3 max-w-xl text-base leading-6 text-slate-600">
                Explore our medical departments, where dedicated healthcare
                professionals focus on providing attentive and coordinated care.
            </p>
        </div>

        @php
            $activeDepartments = \App\Models\Department::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name', 'description', 'location', 'phone']);
        @endphp

        <!-- Department Cards -->
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($activeDepartments as $department)
                <article class="group relative overflow-hidden rounded-2xl border border-[#E5EEEE] bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-2 hover:border-[#A9E0E3] hover:shadow-xl hover:shadow-[#07345F]/5">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#E5F5F3] text-[#117D73] transition duration-300 group-hover:bg-[#117D73] group-hover:text-white">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M6 18V9l6-5 6 5v9M9 21v-6h6v6"/>
                        </svg>
                    </div>

                    <h3 class="mt-6 text-xl font-bold text-[#07345F]">{{ $department->name }}</h3>

                    <p class="mt-3 text-sm leading-7 text-slate-500">
                        {{ $department->description ?: 'Quality care and dedicated support from our professional medical team.' }}
                    </p>

                    @if ($department->location || $department->phone)
                        <div class="mt-4 space-y-1.5 text-xs text-slate-500">
                            @if ($department->location)
                                <p class="flex items-center gap-2">
                                    <span class="font-semibold text-[#117D73]">Location:</span>
                                    <span>{{ $department->location }}</span>
                                </p>
                            @endif
                            @if ($department->phone)
                                <p class="flex items-center gap-2">
                                    <span class="font-semibold text-[#117D73]">Phone:</span>
                                    <span>{{ $department->phone }}</span>
                                </p>
                            @endif
                        </div>
                    @endif

                    <a href="#contact" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-[#117D73] transition group-hover:gap-3">
                        Learn More
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                        </svg>
                    </a>

                    <span class="pointer-events-none absolute -bottom-12 -right-12 h-32 w-32 rounded-full bg-[#E5F5F3]/60 transition duration-300 group-hover:scale-150"></span>
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-[#D7ECEA] bg-white px-6 py-10 text-center shadow-sm">
                    <h3 class="text-lg font-semibold text-[#07345F]">Departments will be available soon</h3>
                    <p class="mt-2 text-sm text-slate-500">Please check back later or contact us for assistance.</p>
                </div>
            @endforelse
        </div>

        <!-- Bottom CTA -->
        <div class="mt-12 flex flex-col items-center justify-between gap-5 rounded-2xl bg-[#07345F] px-7 py-8 sm:flex-row sm:px-10">
            <div>
                <h3 class="text-xl font-bold text-white sm:text-2xl">
                    Need help choosing a department?
                </h3>
                <p class="mt-2 text-sm leading-6 text-white/70">
                    Contact our team for assistance with your healthcare needs.
                </p>
            </div>

            <a href="#contact"
               class="inline-flex shrink-0 items-center gap-3 rounded-xl bg-white px-6 py-3.5 text-sm font-bold text-[#07345F] transition hover:bg-[#E5F5F3]">
                Contact Us
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                </svg>
            </a>
        </div>
    </div>
</section>
