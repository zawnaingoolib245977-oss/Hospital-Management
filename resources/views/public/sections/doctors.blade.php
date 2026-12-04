
<section id="doctors" class="relative overflow-hidden bg-white py-20 sm:py-24 lg:py-28">

    <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">

        <!-- Heading -->
        <div class="mb-14 flex flex-col justify-between gap-6 md:flex-row md:items-end">

            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full bg-[#E5F5F3] px-4 py-2 text-sm font-bold tracking-wide text-[#117D73]">
                    <span class="h-2 w-2 rounded-full bg-[#117D73]"></span>
                    OUR MEDICAL TEAM
                </span>

                <h2 class="mt-5 text-3xl font-extrabold leading-tight tracking-tight text-[#07345F] sm:text-4xl lg:text-[44px]">
                    Meet Our
                    <span class="text-[#117D73]">Professional Doctors</span>
                </h2>

                <p class="mt-5 max-w-xl text-base leading-7 text-slate-600">
                    Our healthcare professionals are committed to supporting
                    your health with attentive and patient-focused care.
                </p>
            </div>

            <a href="{{ route('login') }}"
               class="inline-flex shrink-0 items-center justify-center gap-3 rounded-xl bg-[#117D73] px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-[#117D73]/15 transition hover:-translate-y-1 hover:bg-[#0C6963]">
                Book an Appointment
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                </svg>
            </a>

        </div>

        <!-- Doctor Cards -->
        <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-4">

            @php
                $featuredDoctors = [
                    [
                        'name' => 'Dr. James Wilson',
                        'specialty' => 'Cardiologist',
                        'image' => 'photo-1612349317150-e413f6a5b16d',
                    ],
                    [
                        'name' => 'Dr. Sarah Johnson',
                        'specialty' => 'General Physician',
                        'image' => 'photo-1559839734-2b71ea197ec2',
                    ],
                    [
                        'name' => 'Dr. Michael Chen',
                        'specialty' => 'Neurologist',
                        'image' => 'photo-1622253692010-333f2da6031d',
                    ],
                    [
                        'name' => 'Dr. Emily Carter',
                        'specialty' => 'Pediatrician',
                        'image' => 'photo-1594824476967-48c8b964273f',
                    ],
                ];
            @endphp

            @foreach($featuredDoctors as $doctor)
                <article class="group overflow-hidden rounded-2xl border border-[#E9EEF0] bg-white shadow-sm transition duration-300 hover:-translate-y-2 hover:shadow-xl hover:shadow-[#07345F]/10">

                    <!-- Doctor Image -->
                    <div class="relative h-[280px] overflow-hidden bg-[#E5F5F3]">
                        <img
                            src="https://images.unsplash.com/{{ $doctor['image'] }}?auto=format&fit=crop&w=700&q=85"
                            alt="{{ $doctor['name'] }}"
                            class="h-full w-full object-cover object-top transition duration-500 group-hover:scale-105"
                            loading="lazy"
                        />

                        <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-[#07345F]/40 to-transparent"></div>

                        <span class="absolute bottom-4 left-4 rounded-full bg-white/95 px-4 py-2 text-xs font-bold text-[#117D73] shadow-sm">
                            Medical Professional
                        </span>
                    </div>

                    <!-- Doctor Information -->
                    <div class="p-6">

                        <h3 class="text-lg font-extrabold text-[#07345F]">
                            {{ $doctor['name'] }}
                        </h3>

                        <p class="mt-2 text-sm font-semibold text-[#117D73]">
                            {{ $doctor['specialty'] }}
                        </p>

                        <div class="my-5 border-t border-[#E9EEF0]"></div>

                        <a href="{{ route('login') }}"
                           class="flex items-center justify-between text-sm font-bold text-[#07345F] transition group-hover:text-[#117D73]">
                            Book Appointment
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#E5F5F3] text-[#117D73] transition group-hover:bg-[#117D73] group-hover:text-white">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                                </svg>
                            </span>
                        </a>

                    </div>
                </article>
            @endforeach

        </div>

        <!-- Bottom Message -->
        <div class="mt-12 rounded-2xl bg-[#F0F8F8] px-7 py-8 text-center sm:px-10">

            <h3 class="text-xl font-bold text-[#07345F] sm:text-2xl">
                Your Health Is in Caring Hands
            </h3>

            <p class="mx-auto mt-3 max-w-xl text-sm leading-7 text-slate-600">
                Connect with our healthcare team and take the next step
                toward better health.
            </p>

            <a href="{{ route('login') }}"
               class="mt-6 inline-flex items-center gap-2 rounded-xl bg-[#07345F] px-7 py-3.5 text-sm font-bold text-white transition hover:bg-[#117D73]">
                Get Started
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/>
                </svg>
            </a>

        </div>

    </div>
</section>

