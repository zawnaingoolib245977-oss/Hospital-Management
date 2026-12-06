<!-- ZENVORA Footer -->
<footer class="bg-[#07345F] text-white">
    <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8 lg:px-12">

        <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">

            <!-- Brand -->
            <div class="lg:col-span-2">
                <a href="{{ route('home') }}" class="inline-block">
                    <span class="text-3xl font-extrabold tracking-wide">
                        ZENVORA<span class="text-[#A9E0E3]">.</span>
                    </span>
                </a>

                <p class="mt-4 max-w-md text-sm leading-7 text-blue-100">
                    Intelligent Healthcare. Better Tomorrow.
                    Delivering organized, accessible, and patient-focused
                    healthcare services through innovation and care.
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-[#A9E0E3]">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21s-8-4.5-8-11a8 8 0 0116 0c0 6.5-8 11-8 11z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10l2 2 4-4"/>
                        </svg>
                    </span>
                    <span class="text-sm text-blue-100">
                        Your Health, Our Commitment.
                    </span>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h3 class="text-lg font-bold">Quick Links</h3>

                <ul class="mt-5 space-y-3 text-sm text-blue-100">
                    <li><a href="{{ route('home') }}" class="transition hover:text-[#A9E0E3]">Home</a></li>
                    <li><a href="{{ route('home') }}#about" class="transition hover:text-[#A9E0E3]">About Us</a></li>
                    <li><a href="{{ route('home') }}#departments" class="transition hover:text-[#A9E0E3]">Departments</a></li>
                    <li><a href="{{ route('home') }}#doctors" class="transition hover:text-[#A9E0E3]">Our Doctors</a></li>
                    <li><a href="{{ route('home') }}#services" class="transition hover:text-[#A9E0E3]">Services</a></li>
                    <li><a href="{{ route('home') }}#contact" class="transition hover:text-[#A9E0E3]">Contact</a></li>
                </ul>
            </div>

            <!-- Account -->
            <div>
                <h3 class="text-lg font-bold">Patient Account</h3>

                <ul class="mt-5 space-y-3 text-sm text-blue-100">
                    <li><a href="{{ route('login') }}" class="transition hover:text-[#A9E0E3]">Login</a></li>
                    <li><a href="{{ route('home') }}#contact" class="transition hover:text-[#A9E0E3]">Get Assistance</a></li>
                </ul>

                <div class="mt-7">
                    <h4 class="font-semibold">Need Help?</h4>
                    <a href="{{ route('home') }}#contact"
                       class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-[#A9E0E3] hover:text-white">
                        Contact Our Team →
                    </a>
                </div>
            </div>

        </div>

        <!-- Bottom Bar -->
        <div class="mt-12 border-t border-white/15 pt-6">
            <div class="flex flex-col gap-3 text-center text-xs text-blue-200 sm:flex-row sm:items-center sm:justify-between sm:text-left">
                <p>
                    © {{ date('Y') }} ZENVORA. All rights reserved.
                </p>

                <p>
                    Intelligent Healthcare. Better Tomorrow.
                </p>
            </div>
        </div>

    </div>
</footer>
