<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'ZENVORA') | {{ config('app.name', 'ZENVORA') }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-white font-sans text-slate-800 antialiased">

    {{-- Navigation --}}
    <header class="sticky top-0 z-50 border-b border-white/10 bg-[#07345F] shadow-lg"
            x-data="{
    mobileOpen: false,
    profileOpen: false,
    activeSection: window.location.hash.replace('#', '') || 'home',

    init() {
        const updateActiveSection = () => {
            const sections = ['home', 'about', 'departments', 'doctors', 'services', 'contact'];
            const offset = 120;
            let current = 'home';

            sections.forEach((id) => {
                const section = document.getElementById(id);

                if (section && section.getBoundingClientRect().top <= offset) {
                    current = id;
                }
            });

            this.activeSection = current;
        };

        window.addEventListener('scroll', updateActiveSection, { passive: true });
        window.addEventListener('resize', updateActiveSection);

        this.$nextTick(() => {
            updateActiveSection();
        });
    }
}">

        <div class="mx-auto flex min-h-[76px] max-w-[1600px] items-center justify-between gap-5 px-5 sm:px-8 lg:px-12">

            {{-- Logo --}}
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 text-[#A9E0E3]">
                    <x-icon name="heart-pulse" class="h-7 w-7" />
                </span>
                <span>
                    <span class="block text-xl font-extrabold tracking-wide text-white">ZENVORA</span>
                    <span class="hidden text-[10px] font-medium tracking-wider text-teal-100 sm:block">
                        INTELLIGENT HEALTHCARE
                    </span>
                </span>
            </a>

            {{-- Desktop Navigation --}}
            
{{-- Desktop Navigation --}}
<nav class="hidden items-center gap-6 lg:flex">

    <a href="{{ route('home') }}#home"
       @click="activeSection = 'home'"
       :class="activeSection === 'home' ? 'text-[#A9E0E3]' : 'text-white/90'"
       class="group relative py-2 text-sm font-semibold transition-colors duration-200 hover:text-[#A9E0E3]">
        Home
        <span
            class="absolute bottom-0 left-0 z-10 block w-full rounded-full transition-transform duration-300"
            style="height: 2px; min-height: 2px; background-color: #A9E0E3; transform-origin: left center;"
            :style="{ transform: activeSection === 'home' ? 'scaleX(1)' : 'scaleX(0)' }">
        </span>
    </a>

    <a href="{{ route('home') }}#about"
       @click="activeSection = 'about'"
       :class="activeSection === 'about' ? 'text-[#A9E0E3]' : 'text-white/90'"
       class="group relative py-2 text-sm font-semibold transition-colors duration-200 hover:text-[#A9E0E3]">
        About Us
        <span
            class="absolute bottom-0 left-0 z-10 block w-full rounded-full transition-transform duration-300"
            style="height: 2px; min-height: 2px; background-color: #A9E0E3; transform-origin: left center;"
            :style="{ transform: activeSection === 'about' ? 'scaleX(1)' : 'scaleX(0)' }">
        </span>
    </a>

    <a href="{{ route('home') }}#departments"
       @click="activeSection = 'departments'"
       :class="activeSection === 'departments' ? 'text-[#A9E0E3]' : 'text-white/90'"
       class="group relative py-2 text-sm font-semibold transition-colors duration-200 hover:text-[#A9E0E3]">
        Departments
        <span
            class="absolute bottom-0 left-0 z-10 block w-full rounded-full transition-transform duration-300"
            style="height: 2px; min-height: 2px; background-color: #A9E0E3; transform-origin: left center;"
            :style="{ transform: activeSection === 'departments' ? 'scaleX(1)' : 'scaleX(0)' }">
        </span>
    </a>

    <a href="{{ route('home') }}#doctors"
       @click="activeSection = 'doctors'"
       :class="activeSection === 'doctors' ? 'text-[#A9E0E3]' : 'text-white/90'"
       class="group relative py-2 text-sm font-semibold transition-colors duration-200 hover:text-[#A9E0E3]">
        Doctors
        <span
            class="absolute bottom-0 left-0 z-10 block w-full rounded-full transition-transform duration-300"
            style="height: 2px; min-height: 2px; background-color: #A9E0E3; transform-origin: left center;"
            :style="{ transform: activeSection === 'doctors' ? 'scaleX(1)' : 'scaleX(0)' }">
        </span>
    </a>

    <a href="{{ route('home') }}#services"
       @click="activeSection = 'services'"
       :class="activeSection === 'services' ? 'text-[#A9E0E3]' : 'text-white/90'"
       class="group relative py-2 text-sm font-semibold transition-colors duration-200 hover:text-[#A9E0E3]">
        Services
        <span
            class="absolute bottom-0 left-0 z-10 block w-full rounded-full transition-transform duration-300"
            style="height: 2px; min-height: 2px; background-color: #A9E0E3; transform-origin: left center;"
            :style="{ transform: activeSection === 'services' ? 'scaleX(1)' : 'scaleX(0)' }">
        </span>
    </a>

    <a href="{{ route('home') }}#contact"
       @click="activeSection = 'contact'"
       :class="activeSection === 'contact' ? 'text-[#A9E0E3]' : 'text-white/90'"
       class="group relative py-2 text-sm font-semibold transition-colors duration-200 hover:text-[#A9E0E3]">
        Contact
        <span
            class="absolute bottom-0 left-0 z-10 block w-full rounded-full transition-transform duration-300"
            style="height: 2px; min-height: 2px; background-color: #A9E0E3; transform-origin: left center;"
            :style="{ transform: activeSection === 'contact' ? 'scaleX(1)' : 'scaleX(0)' }">
        </span>
    </a>

</nav>


            {{-- Desktop Actions --}}
            <div class="hidden items-center gap-3 lg:flex">

    {{-- Language Selector --}}
    <div class="flex items-center gap-1 rounded-lg border border-white/15 bg-white/5 p-1">
        <button type="button"
                class="rounded-md bg-white/15 px-2.5 py-1.5 text-xs font-bold text-[#A9E0E3]">
            EN
        </button>

        <button type="button"
                class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-white/65 transition hover:bg-white/10 hover:text-white">
            MM
        </button>
    </div>

                @guest
                    <a href="{{ route('login') }}"
                       class="rounded-lg px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/10">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}"
                       class="rounded-lg bg-[#117D73] px-5 py-2.5 text-sm font-semibold text-white shadow-md transition hover:bg-[#0D6B63]">
                        Register
                    </a>
                @else
                    <div class="relative">
                        <button type="button"
                                @click="profileOpen = !profileOpen"
                                class="flex items-center gap-2 rounded-lg px-3 py-2 text-white transition hover:bg-white/10">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#A9E0E3] text-sm font-bold text-[#07345F]">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <span class="max-w-[120px] truncate text-sm font-semibold">{{ auth()->user()->name }}</span>
                            <x-icon name="chevron-down" class="h-4 w-4" />
                        </button>

                        <div x-cloak x-show="profileOpen" @click.outside="profileOpen = false"
                             class="absolute right-0 mt-3 w-56 rounded-xl border border-slate-100 bg-white p-2 shadow-xl">

                            <a href="{{ route('profile.edit') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="user-round" class="h-4 w-4" />
                                My Profile
                            </a>

                            @can('access-admin-dashboard')
                                <a href="{{ route('dashboard') }}"
                                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-700 hover:bg-slate-50">
                                    <x-icon name="layout-dashboard" class="h-4 w-4" />
                                    Admin Workspace
                                </a>
                            @endcan

                            <div class="my-2 border-t border-slate-100"></div>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm text-red-600 hover:bg-red-50">
                                    <x-icon name="log-out" class="h-4 w-4" />
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                @endguest
            </div>

            {{-- Mobile Menu Button --}}
            
{{-- Mobile Menu Button --}}
<button
    type="button"
    @click="mobileOpen = !mobileOpen"
    :aria-expanded="mobileOpen.toString()"
    aria-controls="mobile-navigation"
    aria-label="Toggle navigation"
    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/20 text-white transition duration-300 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-[#A9E0E3] lg:hidden"
>
    <span
        class="transition duration-300"
        :class="mobileOpen ? 'rotate-90' : 'rotate-0'"
    >
        <x-icon x-show="!mobileOpen" name="menu" class="h-6 w-6" />
        <x-icon x-cloak x-show="mobileOpen" name="x" class="h-6 w-6" />
    </span>
</button>

        </div>

        {{-- Mobile Navigation --}}
        <div x-cloak x-show="mobileOpen" x-transition
             class="border-t border-white/10 bg-[#07345F] px-5 py-5 lg:hidden">

            
<nav class="flex flex-col gap-1">

    <a href="{{ route('home') }}#home"
       @click="activeSection = 'home'; mobileOpen = false"
       :class="activeSection === 'home' ? 'bg-white/10 font-semibold text-[#A9E0E3]' : 'text-white/90 hover:bg-white/10 hover:text-[#A9E0E3]'"
       class="rounded-lg px-4 py-3 text-sm transition duration-200">
        Home
    </a>

    <a href="{{ route('home') }}#about"
       @click="activeSection = 'about'; mobileOpen = false"
       :class="activeSection === 'about' ? 'bg-white/10 font-semibold text-[#A9E0E3]' : 'text-white/90 hover:bg-white/10 hover:text-[#A9E0E3]'"
       class="rounded-lg px-4 py-3 text-sm transition duration-200">
        About Us
    </a>

    <a href="{{ route('home') }}#departments"
       @click="activeSection = 'departments'; mobileOpen = false"
       :class="activeSection === 'departments' ? 'bg-white/10 font-semibold text-[#A9E0E3]' : 'text-white/90 hover:bg-white/10 hover:text-[#A9E0E3]'"
       class="rounded-lg px-4 py-3 text-sm transition duration-200">
        Departments
    </a>

    <a href="{{ route('home') }}#doctors"
       @click="activeSection = 'doctors'; mobileOpen = false"
       :class="activeSection === 'doctors' ? 'bg-white/10 font-semibold text-[#A9E0E3]' : 'text-white/90 hover:bg-white/10 hover:text-[#A9E0E3]'"
       class="rounded-lg px-4 py-3 text-sm transition duration-200">
        Doctors
    </a>

    <a href="{{ route('home') }}#services"
       @click="activeSection = 'services'; mobileOpen = false"
       :class="activeSection === 'services' ? 'bg-white/10 font-semibold text-[#A9E0E3]' : 'text-white/90 hover:bg-white/10 hover:text-[#A9E0E3]'"
       class="rounded-lg px-4 py-3 text-sm transition duration-200">
        Services
    </a>

    <a href="{{ route('home') }}#contact"
       @click="activeSection = 'contact'; mobileOpen = false"
       :class="activeSection === 'contact' ? 'bg-white/10 font-semibold text-[#A9E0E3]' : 'text-white/90 hover:bg-white/10 hover:text-[#A9E0E3]'"
       class="rounded-lg px-4 py-3 text-sm transition duration-200">
        Contact
    </a>

</nav>


            <div class="mt-4 flex items-center gap-3 border-t border-white/10 pt-4">
                @guest
                    <a href="{{ route('login') }}" class="flex-1 rounded-lg border border-white/30 px-4 py-3 text-center text-sm font-semibold text-white">Sign In</a>
                    <a href="{{ route('register') }}" class="flex-1 rounded-lg bg-[#117D73] px-4 py-3 text-center text-sm font-semibold text-white">Register</a>
                @else
                    <span class="flex-1 truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-white/10 px-4 py-3 text-sm font-semibold text-white">Sign Out</button>
                    </form>
                @endguest
            </div>
        </div>
    </header>

    {{-- Flash Messages --}}
    <main>
        @if (session('success'))
            <div class="mx-auto mt-5 max-w-7xl px-5">
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if (session('status'))
            <div class="mx-auto mt-5 max-w-7xl px-5">
                <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="bg-[#07345F] text-white">
        <div class="mx-auto grid max-w-[1600px] gap-10 px-5 py-14 sm:px-8 md:grid-cols-2 lg:grid-cols-4 lg:px-12">

            <div class="lg:col-span-2">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 text-[#A9E0E3]">
                        <x-icon name="heart-pulse" class="h-7 w-7" />
                    </span>
                    <span class="text-2xl font-extrabold tracking-wide">ZENVORA</span>
                </a>
                <p class="mt-4 max-w-md text-sm leading-7 text-blue-100/80">
                    Intelligent Healthcare. Better Tomorrow. We are committed to compassionate,
                    trusted, and patient-centered healthcare for you and your family.
                </p>
            </div>

            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-[#A9E0E3]">Quick Links</h3>
                <ul class="mt-5 space-y-3 text-sm text-blue-100/80">
                    <li><a href="{{ route('home') }}#about" class="hover:text-white">About Us</a></li>
                    <li><a href="{{ route('home') }}#departments" class="hover:text-white">Departments</a></li>
                    <li><a href="{{ route('home') }}#doctors" class="hover:text-white">Our Doctors</a></li>
                    <li><a href="{{ route('home') }}#services" class="hover:text-white">Services</a></li>
                    <li><a href="{{ route('home') }}#contact" class="hover:text-white">Contact</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-bold uppercase tracking-wider text-[#A9E0E3]">Contact</h3>
                <ul class="mt-5 space-y-4 text-sm text-blue-100/80">
                    <li class="flex items-start gap-3">
                        <x-icon name="map-pin" class="mt-0.5 h-5 w-5 shrink-0 text-[#A9E0E3]" />
                        <span>Hospital Address</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <x-icon name="phone" class="h-5 w-5 shrink-0 text-[#A9E0E3]" />
                        <span>Phone Number</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <x-icon name="mail" class="h-5 w-5 shrink-0 text-[#A9E0E3]" />
                        <span>Email Address</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-[1600px] flex-col items-center justify-between gap-3 px-5 py-5 text-center text-xs text-blue-100/60 sm:px-8 md:flex-row lg:px-12">
                <p>&copy; {{ date('Y') }} ZENVORA Hospital. All rights reserved.</p>
                <p>Intelligent Healthcare. Better Tomorrow.</p>
            </div>
        </div>
    </footer>

<!-- Floating Book Appointment Button -->
<a
    id="floating-book-appointment"
    href="{{ route('login') }}"
    style="display: none;"
    class="fixed bottom-6 right-6 z-[60] inline-flex items-center gap-2 rounded-full bg-[#07345F] px-5 py-3.5 text-sm font-bold text-white shadow-xl shadow-[#07345F]/30 transition-all duration-300 hover:-translate-y-1 hover:bg-[#052B4F] hover:shadow-2xl focus:outline-none focus:ring-4 focus:ring-[#07345F]/25"
>
    <svg
        class="h-5 w-5"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
    >
        <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M8 7V3m8 4V3m-9 8h10M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"
        />
    </svg>

    Book Appointment
</a>

</body>
</html>
