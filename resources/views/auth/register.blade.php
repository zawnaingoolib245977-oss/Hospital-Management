<x-guest-layout>
    <x-slot name="brand">
        <h2 class="uppercase font-medium tracking-[-0.03em] leading-[.92] text-[64px] xl:text-[80px]">
            <span class="word"><span style="animation-delay:.2s">Healthcare</span></span><br />
            <span class="word"><span style="animation-delay:.35s">designed</span></span><br />
            <span class="word"><span style="animation-delay:.5s">around you.</span></span>
        </h2>
        <ul class="rise mt-6 space-y-2.5 text-[13px]" style="animation-delay:.9s">
            <li class="flex items-center gap-2.5"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></svg>Book and manage appointments online</li>
            <li class="flex items-center gap-2.5"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></svg>Secure access to your medical information</li>
            <li class="flex items-center gap-2.5"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></svg>Stay connected with your care team</li>
        </ul>
    </x-slot>

    <h1 class="rise text-3xl md:text-[34px] font-medium tracking-tight" style="animation-delay:.1s">Create your account</h1>
    <p class="rise mt-2 text-[13px] text-neutral-600" style="animation-delay:.18s">Already registered? <a href="{{ route('login') }}" class="link-u font-medium text-ink">Log in</a></p>

    <form id="regForm" method="POST" action="{{ route('register') }}" data-recaptcha-action="register" novalidate class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="recaptcha_token" value="">

        <label class="rise block" style="animation-delay:.24s">
            <span class="text-[11px] uppercase tracking-wide text-neutral-500">Full name <span class="text-red-600">*</span></span>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" placeholder="Enter Your Name" required autofocus class="field mt-1.5 @error('name') invalid @enderror" />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </label>

        <label class="rise block" style="animation-delay:.32s">
            <span class="text-[11px] uppercase tracking-wide text-neutral-500">Email <span class="text-red-600">*</span></span>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="Enter Your Email" required class="field mt-1.5 @error('email') invalid @enderror" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </label>

        <label class="rise block" style="animation-delay:.4s">
            <span class="text-[11px] uppercase tracking-wide text-neutral-500">Password <span class="text-red-600">*</span></span>
            <span class="relative block mt-1.5" x-data="{ showPassword: false }">
                <input id="password" name="password" x-bind:type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="At least 8 characters" required class="field pr-12 @error('password') invalid @enderror" />
                <button type="button" x-on:click="showPassword = !showPassword" class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 grid place-items-center rounded-full text-neutral-500 hover:bg-neutral-100 transition" :aria-label="showPassword ? 'Hide password' : 'Show password'">
                    <svg x-show="!showPassword" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="showPassword" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg>
                </button>
            </span>
            <span class="meter mt-2.5 grid grid-cols-4 gap-1.5" data-level="0"><span class="h-1 rounded-full bg-[#e5e5e5]"></span><span class="h-1 rounded-full bg-[#e5e5e5]"></span><span class="h-1 rounded-full bg-[#e5e5e5]"></span><span class="h-1 rounded-full bg-[#e5e5e5]"></span></span>
            <span id="strengthLabel" class="block mt-1.5 text-[11px] text-neutral-500">Use 8+ characters with a mix of letters, numbers and symbols.</span>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </label>

        <label class="rise block" style="animation-delay:.44s">
            <span class="text-[11px] uppercase tracking-wide text-neutral-500">Confirm password <span class="text-red-600">*</span></span>
            <span class="relative block mt-1.5" x-data="{ showPassword: false }">
                <input id="password_confirmation" name="password_confirmation" x-bind:type="showPassword ? 'text' : 'password'" autocomplete="new-password" placeholder="Repeat your password" required class="field pr-12 @error('password_confirmation') invalid @enderror" />
                <button type="button" x-on:click="showPassword = !showPassword" class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 grid place-items-center rounded-full text-neutral-500 hover:bg-neutral-100 transition" :aria-label="showPassword ? 'Hide password' : 'Show password'">
                    <svg x-show="!showPassword" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="showPassword" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9"/><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/></svg>
                </button>
            </span>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </label>

        <div class="rise" style="animation-delay:.48s">
            <label class="flex items-start gap-2.5 text-[13px] cursor-pointer select-none">
                <input id="terms" type="checkbox" name="terms" value="1" @checked(old('terms')) aria-describedby="terms-client-error" class="mt-0.5 w-4 h-4 rounded border-neutral-300 accent-black" />
                <span>I agree to the <span class="font-medium text-ink">Terms and Conditions</span>. <span class="text-red-600">*</span></span>
            </label>
            <p id="terms-client-error" class="mt-1.5 text-xs text-red-600" role="alert" aria-live="polite" hidden></p>
            <x-input-error :messages="$errors->get('terms')" class="mt-1.5" />
        </div>

        <button type="submit" class="rise btn-auth w-full bg-[#0e0e0e] text-white text-[11px] font-medium uppercase tracking-wide rounded-full py-4" style="animation-delay:.54s">Create account</button>
        <x-input-error :messages="$errors->get('recaptcha_token')" class="mt-1" />
    </form>

    <div class="rise my-6 flex items-center gap-3" style="animation-delay:.58s">
        <span class="h-px flex-1 bg-neutral-200"></span>
        <span class="text-[11px] font-medium uppercase tracking-[0.12em] text-neutral-400">or continue with</span>
        <span class="h-px flex-1 bg-neutral-200"></span>
    </div>

    <x-google-oauth-button class="rise" style="animation-delay:.62s" />

    <script>
        (function () {
            const form = document.getElementById('regForm');
            const terms = document.getElementById('terms');
            const error = document.getElementById('terms-client-error');
            if (!form || !terms || !error) return;

            const validateTerms = (event) => {
                if (!terms.checked) {
                    event.preventDefault();
                    error.textContent = 'Please accept the Terms and Conditions to continue.';
                    error.hidden = false;
                    terms.setAttribute('aria-invalid', 'true');
                    terms.focus();
                    return;
                }

                error.textContent = '';
                error.hidden = true;
                terms.removeAttribute('aria-invalid');
            };

            form.addEventListener('submit', validateTerms);
            form.addEventListener('recaptcha:before-submit', validateTerms);

            terms.addEventListener('change', () => {
                if (terms.checked) {
                    error.textContent = '';
                    error.hidden = true;
                    terms.removeAttribute('aria-invalid');
                }
            });
        })();

        (function () {
            const pw = document.getElementById('password');
            const meter = document.querySelector('.meter');
            const label = document.getElementById('strengthLabel');
            if (!pw || !meter || !label) return;
            const words = ['Use 8+ characters with a mix of letters, numbers and symbols.', 'Weak password', 'Fair password', 'Good password', 'Strong password'];
            const bars = meter.querySelectorAll('span');
            const colors = ['#e5e5e5', '#ef4444', '#f59e0b', '#84cc16', '#16a34a'];
            pw.addEventListener('input', () => {
                const v = pw.value;
                let score = 0;
                if (v.length >= 8) score++;
                if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
                if (/\d/.test(v)) score++;
                if (/[^A-Za-z0-9]/.test(v)) score++;
                if (!v) score = 0;
                meter.dataset.level = String(score);
                bars.forEach((bar, i) => { bar.style.background = i < score ? colors[score] : '#e5e5e5'; });
                label.textContent = words[score];
            });
        })();
    </script>
</x-guest-layout>
