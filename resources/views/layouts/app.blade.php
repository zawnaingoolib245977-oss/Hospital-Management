
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'ZENVORA')) - {{ config('app.name', 'ZENVORA') }}</title>

    <script>
        (function () {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">
</head>

<body class="min-h-screen bg-[#F7F9FA] font-sans text-[#24313A] antialiased">

    <div
        x-data="{ sidebarOpen: false, sidebarCollapsed: false, userMenuOpen: false }"
        x-init="sidebarCollapsed = localStorage.getItem('sidebar-collapsed') === 'true'"
        @keydown.escape.window="sidebarOpen = false; userMenuOpen = false"
        class="min-h-screen"
    >
        <a href="#main-content" class="sr-only z-50 rounded-md bg-white px-3 py-2 text-sm font-medium text-[#117D73] focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:ring-2 focus:ring-[#117D73]">
            Skip to content
        </a>

        @include('layouts.navigation')

        <div class="min-h-screen transition-[padding] duration-200 lg:pl-[250px]" :class="{ 'lg:pl-[5.5rem]': sidebarCollapsed }">

            <!-- Topbar -->
            <header class="sticky top-0 z-30 border-b border-[#E9EEF0] bg-white/95 backdrop-blur">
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
                        <nav aria-label="Breadcrumb" class="hidden text-xs font-medium text-slate-500 sm:block">
                            @if ($activeRole ?? false)
                                <a href="{{ route('role.dashboard', ['roleSlug' => $roleSlugs[$activeRole->id]]) }}" class="hover:text-[#117D73]">
                                    {{ \Illuminate\Support\Str::headline($activeRole->name) }}
                                </a>
                            @elseif (auth()->user()->can('access-admin-dashboard'))
                                <a href="{{ route('dashboard') }}" class="hover:text-[#117D73]">Admin workspace</a>
                            @else
                                <a href="{{ route('home') }}" class="hover:text-[#117D73]">Home</a>
                            @endif

                            <span class="mx-1.5 text-slate-300">/</span>
                            <span class="text-[#07345F]">@yield('title', 'Dashboard')</span>
                        </nav>

                        <div class="flex items-center gap-3">
                            @hasSection('title')
                                <h1 class="truncate text-base font-bold tracking-tight text-[#07345F] sm:text-lg">
                                    @yield('title')
                                </h1>
                            @elseif(isset($header))
                                <div class="truncate text-base font-bold tracking-tight text-[#07345F] sm:text-lg">
                                    {{ $header }}
                                </div>
                            @else
                                <h1 class="truncate text-base font-bold tracking-tight text-[#07345F] sm:text-lg">Dashboard</h1>
                            @endif

                            @hasSection('description')
                                <span class="hidden h-4 border-l border-slate-200 sm:block"></span>
                                <p class="hidden truncate text-sm text-slate-500 md:block">@yield('description')</p>
                            @endif
                        </div>
                    </div>

                    <!-- Theme Toggle -->
                    <button
                        type="button"
                        class="icon-button"
                        x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                        @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'"
                    >
                        <x-icon name="sun" class="h-5 w-5" x-show="dark" />
                        <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
                    </button>

                    <!-- Profile Menu -->
                    <div class="relative">
                        <button
                            type="button"
                            @click="userMenuOpen = !userMenuOpen"
                            @click.outside="userMenuOpen = false"
                            :aria-expanded="userMenuOpen"
                            aria-label="Open profile menu"
                            class="flex items-center gap-2 rounded-xl p-1.5 text-left transition hover:bg-[#F0F8F8] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#117D73]"
                        >
                            @if (auth()->user()->profileImage())
                                <img src="{{ route('profile.image', ['user' => auth()->user()]) }}" alt="" class="h-9 w-9 rounded-full object-cover ring-2 ring-[#E5F5F3]">
                            @else
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#E5F5F3] text-sm font-bold text-[#117D73]">
                                    {{ strtoupper(substr(auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                                </span>
                            @endif

                            <span class="hidden max-w-36 truncate text-sm font-semibold text-[#24313A] sm:block">
                                {{ auth()->user()->name }}
                            </span>

                            <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                        </button>

                        <div
                            x-cloak
                            x-show="userMenuOpen"
                            x-transition.origin.top.right
                            class="absolute right-0 mt-2 w-56 rounded-xl border border-[#E9EEF0] bg-white p-1.5 shadow-xl shadow-slate-900/10"
                        >
                            <div class="border-b border-slate-100 px-3 py-3">
                                <p class="truncate text-sm font-semibold text-[#07345F]">{{ auth()->user()->name }}</p>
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

            <!-- Main Content -->
            <main id="main-content" class="mx-auto w-full max-w-[1600px] px-4 py-6 sm:px-6 sm:py-8 lg:px-8">

                @if (session('success'))
                    <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <x-icon name="check-circle" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ session('success') }}</p>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')

                @isset($slot)
                    {{ $slot }}
                @endisset
            </main>
        </div>
    </div>

    @yield('scripts')
</body>
</html>
