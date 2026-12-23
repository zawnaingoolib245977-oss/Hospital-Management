<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $websiteSettings['website_name'] ?? 'ZENVORA') - {{ $websiteSettings['website_name'] ?? 'ZENVORA' }}</title>

    <script>
        (function () {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" href="{{ $websiteSettings['favicon_url'] ?? asset('favicon.svg') }}" sizes="any">
@stack('styles')
</head>

<body class="min-h-screen bg-white font-sans text-[#0e0e0e] antialiased">

    <div
        x-data="{ sidebarOpen: false, sidebarCollapsed: false, userMenuOpen: false, notificationMenuOpen: false }"
        x-init="sidebarCollapsed = localStorage.getItem('sidebar-collapsed') === 'true'"
        @keydown.escape.window="sidebarOpen = false; userMenuOpen = false; notificationMenuOpen = false"
        class="min-h-screen"
    >
        <a href="#main-content" class="sr-only z-50 rounded-full bg-white px-3 py-2 text-sm font-medium text-[#0e0e0e] focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:ring-2 focus:ring-[#0e0e0e]">
            Skip to content
        </a>

        @include('layouts.navigation')

        <div class="min-h-screen transition-[padding] duration-200 lg:pl-[250px]" :class="{ 'lg:pl-[5.5rem]': sidebarCollapsed }">

            <!-- Topbar -->
            <header class="sticky top-0 z-30 border-b border-neutral-200 bg-white/90 backdrop-blur-md">
                <div class="flex h-[76px] items-center gap-4 px-4 sm:px-6 lg:px-8">

                    <button
                        type="button"
                        @click="if (window.innerWidth < 1024) { sidebarOpen = !sidebarOpen } else { sidebarCollapsed = !sidebarCollapsed; localStorage.setItem('sidebar-collapsed', sidebarCollapsed) }"
                        class="icon-button"
                        aria-label="Toggle navigation"
                        :aria-expanded="window.matchMedia('(min-width: 1024px)').matches ? !sidebarCollapsed : sidebarOpen"
                    >
                        <x-icon name="panel-left" class="h-5 w-5" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <nav aria-label="Breadcrumb" class="hidden text-md font-medium text-slate-500 sm:block">
                            @if ($activeRole ?? false)
                                <a href="{{ route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}" class="hover:text-[#0e0e0e]">
                                    {{ \Illuminate\Support\Str::headline($activeRole->name) }}
                                </a>
                            @elseif (auth()->user()->can('access-admin-dashboard'))
                                <a href="{{ route('dashboard') }}" class="hover:text-[#0e0e0e]">Admin workspace</a>
                            @else
                                <a href="{{ route('home') }}" class="hover:text-[#0e0e0e]">Home</a>
                            @endif

                            <span class="mx-1.5 text-slate-300">/</span>
                            <span class="text-[#0e0e0e]">@yield('title', 'Dashboard')</span>
                        </nav>

                    </div>

                    <!-- Theme Toggle -->
                    <!-- <button
                        type="button"
                        class="icon-button"
                        x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                        @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'"
                    >
                        <x-icon name="sun" class="h-5 w-5" x-show="dark" />
                        <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
                    </button> -->

                    @include('components.notification-menu')

                    <!-- Profile Menu -->
                    <div class="relative">
                        <button
                            type="button"
                            @click="userMenuOpen = !userMenuOpen"
                            @click.outside="userMenuOpen = false"
                            :aria-expanded="userMenuOpen"
                            aria-label="Open profile menu"
                            class="flex items-center gap-2 rounded-full border border-neutral-200 p-1.5 pr-3 text-left transition hover:border-neutral-300 hover:bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0e0e0e]"
                        >
                            @if (auth()->user()->profileImage())
                                <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt="" class="h-9 w-9 rounded-full object-cover ring-2 ring-[#E5F5F3]">
                            @else
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#E5F5F3] text-sm font-bold text-[#0e0e0e]">
                                    {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                                </span>
                            @endif

                            <span class="hidden max-w-36 truncate text-sm font-medium text-[#0e0e0e] sm:block">
                                {{ auth()->user()->name }}
                            </span>

                            <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                        </button>

                        <div
                            x-cloak
                            x-show="userMenuOpen"
                            x-transition.origin.top.right
                            class="absolute right-0 mt-2 w-56 rounded-2xl border border-neutral-200 bg-white p-1.5 shadow-xl shadow-black/10"
                        >
                            <div class="border-b border-slate-100 px-3 py-3">
                                <p class="truncate text-sm font-semibold text-[#0e0e0e]">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                            </div>

                            <a href="{{ \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user()) }}" class="menu-link">
                                <x-icon name="user-round" class="h-4 w-4" />
                                My profile
                            </a>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="menu-link w-full text-left">
                                    <x-icon name="log-out" class="h-4 w-4" />
                                    Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            @include('components.flash-notification')

            <!-- Main Content -->
            <main id="main-content" class="mx-auto w-full max-w-[1600px] px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                @yield('content')

            </main>
        </div>
    </div>

    @yield('scripts')
</body>
</html>
