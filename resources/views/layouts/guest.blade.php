<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'ZENVORA') }} - Account</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">
    <style>
        body { font-family: 'Inter Tight', system-ui, sans-serif; color: #0e0e0e; -webkit-font-smoothing: antialiased; }
        .auth-bg {
            background:
                radial-gradient(60% 55% at 12% 30%, rgba(120,170,175,.55) 0%, transparent 65%),
                radial-gradient(50% 50% at 90% 85%, rgba(205,160,160,.55) 0%, transparent 70%),
                linear-gradient(135deg, #cdbfb9 0%, #d9b9b4 55%, #c9a9a7 100%);
        }
        .auth-photo { animation: slowZoom 18s ease-in-out infinite alternate; }
        @keyframes slowZoom { from { transform: scale(1); } to { transform: scale(1.07); } }
        .rise { opacity: 0; transform: translateY(22px); animation: rise .9s cubic-bezier(.2,.7,.2,1) forwards; }
        @keyframes rise { to { opacity: 1; transform: none; } }
        .word { display: inline-block; overflow: hidden; vertical-align: bottom; }
        .word > span { display: inline-block; transform: translateY(110%); animation: wordUp 1s cubic-bezier(.2,.8,.2,1) forwards; }
        @keyframes wordUp { to { transform: translateY(0); } }
        .field { width: 100%; border: 1px solid #e1e1e1; border-radius: .75rem; padding: .9rem 1rem; font-size: 14px; background: #fff; outline: none; transition: border-color .25s ease, box-shadow .25s ease; }
        .field:focus { border-color: #0e0e0e; box-shadow: 0 0 0 4px rgba(14,14,14,.06); }
        .field.invalid { border-color: #dc2626; box-shadow: 0 0 0 4px rgba(220,38,38,.08); }
        .btn-auth { transition: transform .3s ease, box-shadow .3s ease; }
        .btn-auth:hover { transform: translateY(-2px); box-shadow: 0 10px 24px -8px rgba(0,0,0,.35); }
        .btn-auth:active { transform: translateY(0); }
        .link-u { background: linear-gradient(currentColor, currentColor) 0 100% / 0 1px no-repeat; transition: background-size .35s ease; }
        .link-u:hover { background-size: 100% 1px; }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } .rise, .word > span { opacity: 1 !important; transform: none !important; } }
    </style>
</head>
<body class="bg-white">
<main class="min-h-screen grid lg:grid-cols-2">
    <aside class="auth-bg relative hidden lg:flex flex-col justify-between overflow-hidden p-10 text-white lg:sticky lg:top-0 lg:h-screen">
        <img src="{{ asset('storage/hero/zenvora-hero-background.png') }}" alt="" class="auth-photo absolute inset-0 w-full h-full object-cover object-top" onerror="this.style.display='none'" />
        <div class="absolute inset-0 bg-gradient-to-t from-black/45 via-transparent to-black/10"></div>

        <a href="{{ route('home') }}" class="relative z-10 text-lg font-medium tracking-tight w-fit uppercase">ZENVORA</a>

        <div class="relative z-10 max-w-[520px]">
            {{ $brand ?? '' }}
        </div>
    </aside>

    <section class="flex flex-col justify-center px-6 sm:px-12 py-12">
        <a href="{{ route('home') }}" class="lg:hidden text-lg font-medium tracking-tight mb-10 uppercase">ZENVORA</a>
        <div class="w-full max-w-[460px] mx-auto">
            {{ $slot }}
            <p class="rise mt-10 text-center text-[12px] text-neutral-500" style="animation-delay:.65s"><a href="{{ route('home') }}" class="link-u">&larr; Back to home</a></p>
        </div>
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
            if (button) { button.disabled = true; button.setAttribute('aria-busy', 'true'); }
            try {
                const token = await grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', { action: form.dataset.recaptchaAction });
                const input = form.querySelector('[name="recaptcha_token"]');
                if (input) input.value = token;
                form.submit();
            } catch (error) {
                if (button) { button.disabled = false; button.removeAttribute('aria-busy'); }
                alert('Security verification could not start. Please try again.');
            }
        }, true);
    </script>
@endif
</body>
</html>
