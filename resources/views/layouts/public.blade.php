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
            x-data="{ mobileOpen: false, profileOpen: false }">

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
            <nav class="hidden items-center gap-6 lg:flex">
                <a href="{{ route('home') }}#home" class="text-sm font-medium text-white/90 transition hover:text-[#A9E0E3]">Home</a>
                <a href="{{ route('home') }}#about" class="text-sm font-medium text-white/90 transition hover:text-[#A9E0E3]">About Us</a>
                <a href="{{ route('home') }}#departments" class="text-sm font-medium text-white/90 transition hover:text-[#A9E0E3]">Departments</a>
                <a href="{{ route('home') }}#doctors" class="text-sm font-medium text-white/90 transition hover:text-[#A9E0E3]">Doctors</a>
                <a href="{{ route('home') }}#services" class="text-sm font-medium text-white/90 transition hover:text-[#A9E0E3]">Services</a>
                <a href="{{ route('home') }}#contact" class="text-sm font-medium text-white/90 transition hover:text-[#A9E0E3]">Contact</a>
            </nav>

            {{-- Desktop Actions --}}
            <div class="hidden items-center gap-3 lg:flex">
                <div class="flex items-center gap-2 border-r border-white/20 pr-4">
                    <button type="button" class="text-xs font-semibold text-white">EN</button>
                    <span class="text-white/40">|</span>
                    <button type="button" class="text-xs font-semibold text-white/70 hover:text-white">MM</button>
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
                                <a href="{{ route('admin.dashboard') }}"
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
            <button type="button"
                    @click="mobileOpen = !mobileOpen"
                    class="flex h-10 w-10 items-center justify-center rounded-lg text-white hover:bg-white/10 lg:hidden"
                    aria-label="Toggle navigation">
                <x-icon name="menu" class="h-6 w-6" />
            </button>
        </div>

        {{-- Mobile Navigation --}}
        <div x-cloak x-show="mobileOpen" x-transition
             class="border-t border-white/10 bg-[#07345F] px-5 py-5 lg:hidden">

            <nav class="flex flex-col gap-1">
                <a href="{{ route('home') }}#home" @click="mobileOpen = false" class="rounded-lg px-3 py-3 text-sm text-white hover:bg-white/10">Home</a>
                <a href="{{ route('home') }}#about" @click="mobileOpen = false" class="rounded-lg px-3 py-3 text-sm text-white hover:bg-white/10">About Us</a>
                <a href="{{ route('home') }}#departments" @click="mobileOpen = false" class="rounded-lg px-3 py-3 text-sm text-white hover:bg-white/10">Departments</a>
                <a href="{{ route('home') }}#doctors" @click="mobileOpen = false" class="rounded-lg px-3 py-3 text-sm text-white hover:bg-white/10">Doctors</a>
                <a href="{{ route('home') }}#services" @click="mobileOpen = false" class="rounded-lg px-3 py-3 text-sm text-white hover:bg-white/10">Services</a>
                <a href="{{ route('home') }}#contact" @click="mobileOpen = false" class="rounded-lg px-3 py-3 text-sm text-white hover:bg-white/10">Contact</a>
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

</body>
</html>
