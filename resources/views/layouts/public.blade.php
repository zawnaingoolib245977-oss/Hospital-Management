<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $websiteSettings['website_name'] ?? 'ZENVORA') | {{ $websiteSettings['website_name'] ?? 'ZENVORA' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="{{ $websiteSettings['favicon_url'] ?? asset('favicon.svg') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        #siteNav {
            transition: transform .5s cubic-bezier(.2,.7,.2,1), background .3s, box-shadow .3s;
        }
        #siteNav .nav-pill {
            background: rgba(255,255,255,.68);
            border-color: rgba(255,255,255,.55);
            box-shadow: 0 8px 32px rgba(0,0,0,.14);
            -webkit-backdrop-filter: blur(18px);
            backdrop-filter: blur(18px);
        }
        #siteNav.hide {
            transform: translateY(-130%);
        }
    </style>

    @stack('styles')
</head>
<body class="synora-landing min-h-screen bg-white font-sans text-[#0e0e0e] antialiased" x-data="{ mobileOpen: false, notificationMenuOpen: false, userMenuOpen: false }">

<header id="siteNav" class="fixed top-0 inset-x-0 z-50 px-4 md:px-8 pt-4">
    <div @class([
        'nav-pill max-w-[1400px] mx-auto flex items-center justify-between rounded-full backdrop-blur-md border pl-5 pr-2 py-2',
        'bg-white/70 border-white/60' => ! request()->routeIs('profile.edit'),
        'profile-nav-pill bg-white/70 border-white/60' => request()->routeIs('profile.edit'),
    ])>
        <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-medium tracking-tight uppercase">@if($websiteSettings['logo_url'] ?? null)<img src="{{ $websiteSettings['logo_url'] }}" alt="" class="h-8 max-w-32 object-contain">@endif{{ $websiteSettings['website_name'] ?? 'ZENVORA' }}</a>

        <nav class="hidden lg:flex items-center gap-8 text-[13px]">
            <a href="{{ route('home') }}#home" class="nav-link-landing">Home</a>
            <a href="{{ route('home') }}#departments" class="nav-link-landing">Departments</a>
            <a href="{{ route('home') }}#doctors" class="nav-link-landing">Doctors</a>
            <a href="{{ route('home') }}#services" class="nav-link-landing">Services</a>
            <a href="{{ route('home') }}#about" class="nav-link-landing">About</a>
            <a href="{{ route('home') }}#contact" class="nav-link-landing">Contact</a>
        </nav>

        <div class="flex items-center gap-2">
            @guest
                <a href="{{ route('login') }}" class="nav-link-landing hidden md:inline-block text-[13px] mr-3">Login</a>
                <a href="{{ route('register') }}" class="hidden md:inline-block text-[13px] font-medium rounded-full border border-neutral-300 px-4 py-2.5 mr-1 hover:bg-[#0e0e0e] hover:text-white transition">Register</a>
            @else
                @include('components.notification-menu')
                <div class="relative hidden md:block" x-data="{ profileOpen: false }" x-on:click.outside="profileOpen = false">
                    <button
                        type="button"
                        x-on:click="profileOpen = !profileOpen"
                        :aria-expanded="profileOpen"
                        aria-label="Open profile menu"
                        class="flex items-center gap-2 rounded-full border border-neutral-200 bg-white/80 py-1 pl-1 pr-3 text-left transition hover:border-neutral-300 hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0e0e0e]"
                    >
                        @if (auth()->user()->profileImage())
                            <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt="" class="h-8 w-8 rounded-full object-cover ring-2 ring-[#E5F5F3]">
                        @else
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#E5F5F3] text-[12px] font-bold text-[#0e0e0e]">{{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}</span>
                        @endif
                        <span id="navProfileName" class="max-w-[110px] truncate text-[13px] font-medium">{{ auth()->user()->name }}</span>
                        <svg class="h-3.5 w-3.5 text-neutral-500 transition" :class="{ 'rotate-180': profileOpen }" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>

                    <div
                        x-cloak
                        x-show="profileOpen"
                        x-transition.origin.top.right
                        class="absolute right-0 mt-2 w-60 rounded-2xl border border-neutral-200 bg-white p-2 shadow-xl shadow-black/10"
                    >
                        <div class="border-b border-neutral-100 px-3 py-3">
                            <p class="truncate text-[13px] font-semibold text-[#0e0e0e]">{{ auth()->user()->name }}</p>
                            <p class="truncate text-[12px] text-neutral-500">{{ auth()->user()->email }}</p>
                        </div>

                        <a href="{{ route('profile.edit') }}" x-on:click="profileOpen = false" class="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-[13px] text-neutral-700 hover:bg-neutral-100">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                            My Profile
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-neutral-100 pt-1">
                            @csrf
                            <button type="submit" x-on:click="profileOpen = false" class="flex w-full items-center gap-2 rounded-xl px-3 py-2.5 text-left text-[13px] text-neutral-700 hover:bg-neutral-100">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M21 12h-6"/></svg>
                                Sign out
                            </button>
                        </form>
                    </div>
                </div>
            @endguest
            <a href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}" data-book class="hidden sm:inline-flex btn-syn bg-[#0e0e0e] text-white text-[11px] font-medium uppercase tracking-wide rounded-full px-5 py-3">Book Appointment</a>
            <button type="button" x-on:click="mobileOpen = !mobileOpen" class="lg:hidden w-10 h-10 rounded-full grid place-items-center hover:bg-black/5" aria-label="Menu">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 6h14M3 14h14"/></svg>
            </button>
        </div>
    </div>

    <div x-cloak x-show="mobileOpen" x-transition class="lg:hidden max-w-[1400px] mx-auto mt-2 rounded-3xl bg-white/95 backdrop-blur-md border border-white overflow-hidden">
        <div class="flex flex-col p-5 gap-4 text-sm">
            <a href="{{ route('home') }}#home" x-on:click="mobileOpen = false">Home</a>
            <a href="{{ route('home') }}#departments" x-on:click="mobileOpen = false">Departments</a>
            <a href="{{ route('home') }}#doctors" x-on:click="mobileOpen = false">Doctors</a>
            <a href="{{ route('home') }}#services" x-on:click="mobileOpen = false">Services</a>
            <a href="{{ route('home') }}#about" x-on:click="mobileOpen = false">About</a>
            <a href="{{ route('home') }}#contact" x-on:click="mobileOpen = false">Contact</a>
            <div class="flex gap-3 text-sm">
                @guest
                    <a href="{{ route('login') }}" class="flex-1 text-center rounded-full border border-neutral-300 py-3">Login</a>
                    <a href="{{ route('register') }}" class="flex-1 text-center rounded-full border border-neutral-300 py-3">Register</a>
                @else
                    <a href="{{ \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(auth()->user()) }}" data-book class="flex-1 text-center rounded-full border border-neutral-300 py-3">Book Appointment</a>
                    <a href="{{ route('profile.edit') }}" x-on:click="mobileOpen = false" class="flex-1 rounded-full bg-[#0e0e0e] py-3 text-center text-white">My Profile</a>
                @endguest
            </div>
        </div>
    </div>
</header>

<main>
    @if (session('success') && ! request()->routeIs('profile.edit'))
        <div class="mx-auto mt-24 max-w-7xl px-5">
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        </div>
    @endif

    @if (session('status') && ! in_array(session('status'), ['profile-image-updated', 'profile-image-removed', 'password-updated'], true))
        <div class="mx-auto mt-24 max-w-7xl px-5">
            <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700">{{ session('status') }}</div>
        </div>
    @endif

    @yield('content')
</main>

@if (request()->routeIs('profile.edit'))
    @include('components.flash-notification')
@endif

<footer class="bg-white text-[#0e0e0e]">
    <div class="relative z-10 max-w-[1400px] mx-auto px-5 md:px-10 py-8">
        <div class="pt-5 border-t border-neutral-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4 text-neutral-500 text-xs">
            <a href="{{ route('home') }}" class="text-[#0e0e0e] text-base font-medium tracking-tight uppercase">{{ $websiteSettings['website_name'] ?? 'ZENVORA' }}</a>
            <nav class="flex flex-wrap gap-x-6 gap-y-2">
                <a class="hover:text-[#0e0e0e] transition" href="{{ route('home') }}#home">Home</a>
                <a class="hover:text-[#0e0e0e] transition" href="{{ route('home') }}#departments">Departments</a>
                <a class="hover:text-[#0e0e0e] transition" href="{{ route('home') }}#doctors">Doctors</a>
                <a class="hover:text-[#0e0e0e] transition" href="{{ route('home') }}#services">Services</a>
                <a class="hover:text-[#0e0e0e] transition" href="{{ route('about') }}">About</a>
                <a class="hover:text-[#0e0e0e] transition" href="{{ route('home') }}#contact">Contact</a>
                @guest
                    <a class="hover:text-[#0e0e0e] transition" href="{{ route('login') }}">Login</a>
                    <a class="hover:text-[#0e0e0e] transition" href="{{ route('register') }}">Register</a>
                @endguest
            </nav>
            @if (! empty($websiteSettings['social_links']))
                <nav class="flex flex-wrap gap-4" aria-label="Social media">
                    @foreach ($websiteSettings['social_links'] as $network => $url)
                        @if ($url)<a class="hover:text-[#0e0e0e] transition" href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ ucfirst($network) }}</a>@endif
                    @endforeach
                </nav>
            @endif
            <p>&copy; {{ date('Y') }} {{ $websiteSettings['website_name'] ?? 'ZENVORA' }}. All rights reserved.</p>
        </div>
    </div>
</footer>

@guest
    @include('public.sections.guest-booking-modal')
@endguest

<script>
(() => {
    const nav = document.getElementById('siteNav');
    if (!nav) return;

    let lastY = window.scrollY;
    window.addEventListener('scroll', () => {
        const currentY = window.scrollY;
        nav.classList.toggle('scrolled', currentY > 40);
        nav.classList.toggle('hide', currentY > lastY && currentY > 300);
        lastY = currentY;
    }, { passive: true });
})();
</script>

@stack('scripts')
@include('components.recaptcha-scripts')
</body>
</html>
