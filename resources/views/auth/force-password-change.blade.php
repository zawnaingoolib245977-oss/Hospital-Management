<x-guest-layout>
    <div class="mb-7">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Account security</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Change temporary password</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">
            For your security, please change your temporary password before continuing.
        </p>
    </div>

    <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-sm text-amber-800">
        You must change your temporary password before accessing the system.
    </div>

    @if (session('warning'))
        <div role="status" class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-sm text-amber-800">
            {{ session('warning') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.change.update') }}" class="space-y-4">
        @csrf
        @method('put')

        <div>
            <x-input-label for="current_password" value="Current Temporary Password" :required="true" />
            <x-text-input id="current_password" name="current_password" type="password" class="mt-1 w-full"
                autocomplete="current-password" required />
            <x-input-error :messages="$errors->forcePasswordChange->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="New Password" :required="true" />
            <x-text-input id="password" name="password" type="password" class="mt-1 w-full"
                autocomplete="new-password" required />
            <x-input-error :messages="$errors->forcePasswordChange->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirm New Password" :required="true" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 w-full"
                autocomplete="new-password" required />
            <x-input-error :messages="$errors->forcePasswordChange->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full justify-center">Change Password</x-primary-button>
        </div>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-5 text-center">
        @csrf
        <button type="submit" class="text-sm font-medium text-slate-600 underline underline-offset-2 hover:text-slate-900">
            Log out
        </button>
    </form>
</x-guest-layout>
