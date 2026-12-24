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
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="Enter Your Email" required autofocus class="field mt-1.5 @error('email') invalid @enderror" />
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

    <div class="rise my-6 flex items-center gap-3" style="animation-delay:.56s">
        <span class="h-px flex-1 bg-neutral-200"></span>
        <span class="text-[11px] font-medium uppercase tracking-[0.12em] text-neutral-400">or continue with</span>
        <span class="h-px flex-1 bg-neutral-200"></span>
    </div>

    <x-google-oauth-button class="rise" style="animation-delay:.6s" />
</x-guest-layout>
