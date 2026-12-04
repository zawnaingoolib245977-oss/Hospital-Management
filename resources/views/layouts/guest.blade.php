
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'ZENVORA') }} - Account</title>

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

    <button
        type="button"
        class="icon-button fixed right-5 top-5 z-50 border border-slate-200 bg-white shadow-sm"
        x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
        @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'"
    >
        <x-icon name="sun" class="h-5 w-5" x-show="dark" />
        <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
    </button>

    <main class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">

        <!-- Branding Panel -->
        <section class="relative hidden min-h-screen overflow-hidden bg-[#07345F] p-10 text-white lg:flex lg:flex-col lg:justify-between xl:p-16">

            <div class="pointer-events-none absolute -right-36 -top-32 h-[30rem] w-[30rem] rounded-full border border-white/10"></div>
            <div class="pointer-events-none absolute -right-20 -top-16 h-[22rem] w-[22rem] rounded-full border border-white/10"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-32 h-[28rem] w-[28rem] rounded-full bg-[#117D73]/20 blur-3xl"></div>

            <a href="{{ route('home') }}" class="relative z-10 inline-flex w-fit items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#117D73] text-white shadow-lg shadow-black/10">
                    <x-icon name="heart-pulse" class="h-6 w-6" />
                </span>
                <span>
                    <span class="block text-lg font-bold tracking-[0.12em]">ZENVORA</span>
                    <span class="block text-[10px] tracking-wide text-[#A9E0E3]">INTELLIGENT HEALTHCARE</span>
                </span>
            </a>

            <div class="relative z-10 max-w-xl">
                <span class="mb-5 inline-flex items-center gap-2 rounded-full border border-[#A9E0E3]/20 bg-white/5 px-4 py-2 text-xs font-semibold tracking-wider text-[#A9E0E3]">
                    <span class="h-2 w-2 rounded-full bg-[#A9E0E3]"></span>
                    INTELLIGENT HEALTHCARE
                </span>

                <h1 class="text-4xl font-bold leading-[1.2] tracking-tight xl:text-5xl">
                    Better care.<br>
                    Smarter healthcare.
                </h1>

                <p class="mt-6 max-w-md text-base leading-8 text-blue-100/75">
                    A connected healthcare workspace designed to simplify hospital operations and support better patient care.
                </p>

                <div class="mt-10 flex items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-white/10 text-[#A9E0E3]">
                        <x-icon name="shield-check" class="h-6 w-6" />
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-white">Secure healthcare workspace</p>
                        <p class="mt-1 text-xs text-blue-100/60">Reliable access for authorized users</p>
                    </div>
                </div>
            </div>

            <p class="relative z-10 text-xs tracking-wide text-blue-100/50">
                © {{ date('Y') }} ZENVORA. Intelligent Healthcare. Better Tomorrow.
            </p>
        </section>

        <!-- Account Form -->
        <section class="flex min-h-screen flex-col items-center justify-center px-5 py-12 sm:px-8">

            <a href="{{ route('home') }}" class="mb-9 inline-flex items-center gap-3 lg:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#117D73] text-white">
                    <x-icon name="heart-pulse" class="h-5 w-5" />
                </span>
                <span>
                    <span class="block text-base font-bold tracking-[0.12em] text-[#07345F]">ZENVORA</span>
                    <span class="block text-[9px] tracking-wide text-[#117D73]">INTELLIGENT HEALTHCARE</span>
                </span>
            </a>

            <div class="w-full max-w-[27rem]">
                {{ $slot }}
            </div>

            <p class="mt-9 text-center text-xs text-slate-400">
                Secure access · ZENVORA Healthcare Management System
            </p>
        </section>
    </main>

    @if (config('services.recaptcha.site_key'))
        <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>
        <script>
            document.addEventListener('submit', async function (event) {
                const form = event.target.closest('form[data-recaptcha-action]');
                if (!form) return;

                event.preventDefault();
                const button = form.querySelector('[type="submit"]');

                if (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                }

                try {
                    const token = await grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', {
                        action: form.dataset.recaptchaAction
                    });

                    const input = form.querySelector('[name="recaptcha_token"]');
                    if (input) input.value = token;
                    form.submit();
                } catch (error) {
                    if (button) {
                        button.disabled = false;
                        button.removeAttribute('aria-busy');
                    }
                    alert('Security verification could not start. Please try again.');
                }
            }, true);
        </script>
    @endif
</body>
</html>
