<x-guest-layout>
    <x-slot name="brand">
        <h2 class="uppercase font-medium tracking-[-0.03em] leading-[.92] text-[64px] xl:text-[80px]">
            <span class="word"><span style="animation-delay:.2s">Welcome</span></span><br />
            <span class="word"><span style="animation-delay:.35s">back to</span></span><br />
            <span class="word"><span style="animation-delay:.5s">better care.</span></span>
        </h2>
        <p class="rise mt-6 text-[13px] leading-snug max-w-[380px]" style="animation-delay:.9s">Sign in to manage appointments, view records, and stay connected with your care team.</p>
        <div class="rise mt-8 flex gap-8" style="animation-delay:1.05s">
            <div><div class="text-3xl font-light tracking-tight">Trusted</div><div class="text-[11px] opacity-80">Patient-centered care</div></div>
            <div><div class="text-3xl font-light tracking-tight">Secure</div><div class="text-[11px] opacity-80">Healthcare workspace</div></div>
        </div>
    </x-slot>

    <h1 class="rise text-3xl md:text-[34px] font-medium tracking-tight" style="animation-delay:.1s">Log in</h1>
    <p class="rise mt-2 text-[13px] text-neutral-600" style="animation-delay:.18s">Don't have an account? <a href="{{ route('register') }}" class="link-u font-medium text-ink">Create one</a></p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    @if ($errors->has('oauth'))
        <div role="alert" class="rise mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-red-700" style="animation-delay:.2s">
            {{ $errors->first('oauth') }}
        </div>
    @endif

    <form id="loginForm" method="POST" action="{{ route('login') }}" data-recaptcha-action="login" novalidate class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="recaptcha_token" value="">

        <label class="rise block" style="animation-delay:.26s">
            <span class="text-[11px] uppercase tracking-wide text-neutral-500">Email <span class="text-red-600">*</span></span>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="you@email.com" required autofocus class="field mt-1.5 @error('email') invalid @enderror" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </label>

        <label class="rise block" style="animation-delay:.34s">
            <span class="flex items-center justify-between">
                <span class="text-[11px] uppercase tracking-wide text-neutral-500">Password <span class="text-red-600">*</span></span>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="link-u text-[12px] text-neutral-600">Forgot password?</a>
                @endif
            </span>
            <span class="relative block mt-1.5" x-data="{ showPassword: false }">
                <input id="password" name="password" x-bind:type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="Enter your password" required class="field pr-12 @error('password') invalid @enderror" />
                <button type="button" x-on:click="showPassword = !showPassword" class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 grid place-items-center rounded-full text-neutral-500 hover:bg-neutral-100 transition" :aria-label="showPassword ? 'Hide password' : 'Show password'">
                    <svg x-show="!showPassword" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="showPassword" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg>
                </button>
            </span>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </label>

        <!-- <label class="rise flex items-center gap-2.5 text-[13px] cursor-pointer select-none" style="animation-delay:.42s">
            <input id="remember_me" type="checkbox" name="remember" @checked(old('remember')) class="w-4 h-4 rounded border-neutral-300 accent-black" />
            <span>Keep me signed in</span>
        </label> -->

        <button type="submit" class="rise btn-auth w-full bg-[#0e0e0e] text-white text-[11px] font-medium uppercase tracking-wide rounded-full py-4" style="animation-delay:.5s">Log in</button>
        <x-input-error :messages="$errors->get('recaptcha_token')" class="mt-1" />
    </form>

    <!-- <div class="rise my-6 flex items-center gap-3" style="animation-delay:.56s">
        <span class="h-px flex-1 bg-neutral-200"></span>
        <span class="text-[11px] font-medium uppercase tracking-[0.12em] text-neutral-400">or continue with</span>
        <span class="h-px flex-1 bg-neutral-200"></span>
    </div> -->

    <!-- <div class="rise grid grid-cols-2 gap-3" style="animation-delay:.6s">
        <a href="{{ route('google') }}" class="inline-flex min-h-[3rem] items-center justify-center gap-2 rounded-full border border-neutral-200 bg-white px-3 text-[13px] font-medium text-neutral-800 transition hover:border-neutral-400 hover:bg-neutral-50">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z" />
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.76 7.18l7.73 6C44.42 37.98 46.98 31.86 46.98 24.55Z" />
                <path fill="#FBBC05" d="M10.53 28.59a14.4 14.4 0 0 1 0-9.18l-7.98-6.19a24 24 0 0 0 0 21.56l7.98-6.19Z" />
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.91-5.8l-7.73-6c-2.14 1.45-4.88 2.3-8.18 2.3-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z" />
            </svg>
            <span>Google</span>
        </a>
        <a href="{{ route('github') }}" class="inline-flex min-h-[3rem] items-center justify-center gap-2 rounded-full border border-neutral-200 bg-white px-3 text-[13px] font-medium text-neutral-800 transition hover:border-neutral-400 hover:bg-neutral-50">
            <svg class="h-5 w-5 shrink-0 fill-neutral-900" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 .9a11.1 11.1 0 0 0-3.51 21.63c.55.1.76-.24.76-.54v-2.08c-3.1.67-3.75-1.32-3.75-1.32-.5-1.29-1.23-1.63-1.23-1.63-1.01-.69.08-.68.08-.68 1.12.08 1.7 1.15 1.7 1.15.99 1.69 2.6 1.2 3.23.92.1-.72.39-1.2.7-1.48-2.47-.28-5.07-1.24-5.07-5.5 0-1.22.44-2.22 1.15-3-.12-.28-.5-1.42.11-2.96 0 0 .94-.3 3.05 1.14a10.6 10.6 0 0 1 5.55 0c2.12-1.44 3.05-1.14 3.05-1.14.61 1.54.23 2.68.12 2.96.72.78 1.14 1.78 1.14 3.01 0 4.27-2.6 5.21-5.08 5.49.4.35.75 1.02.75 2.06v3.06c0 .3.2.65.77.54A11.1 11.1 0 0 0 12 .9Z" />
            </svg>
            <span>GitHub</span>
        </a>
    </div> -->
</x-guest-layout>
