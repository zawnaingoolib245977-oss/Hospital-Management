<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>
    </header>

    @if (session('status') === 'password-updated')
        <div x-data="{ show: true }" x-show="show" x-transition
             id="password-update-success" role="status" aria-live="polite"
             class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700" aria-hidden="true">
                    <x-icon name="shield-check" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-emerald-900">Password Updated Successfully</p>
                    <p class="mt-1 text-emerald-800">Your password has been changed successfully.</p>
                </div>
            </div>
        </div>
    @endif

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6"
          x-data
          x-on:submit="sessionStorage.setItem('profile-password-scroll-y', String(window.scrollY))"
          x-init="
              @if (session('status') === 'password-updated')
                  const savedScrollY = sessionStorage.getItem('profile-password-scroll-y');
                  sessionStorage.removeItem('profile-password-scroll-y');
                  if (savedScrollY !== null) {
                      const previousScrollY = Number(savedScrollY);
                      $nextTick(() => window.scrollTo({ top: previousScrollY, left: 0, behavior: 'instant' }));
                  }
              @else
                  sessionStorage.removeItem('profile-password-scroll-y');
              @endif
          ">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Current Password')" />
            <div x-data="{ visible: false }" class="relative mt-1">
                <x-text-input id="update_password_current_password" name="current_password" x-bind:type="visible ? 'text' : 'password'" class="block w-full pr-10" autocomplete="current-password" />
                <button type="button" x-on:click="visible = !visible" x-bind:aria-label="visible ? 'Hide current password' : 'Show current password'" x-bind:aria-pressed="visible" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-500 hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" >
                    <x-icon name="eye" x-show="!visible" class="h-5 w-5" />
                    <x-icon name="eye-off" x-show="visible" class="h-5 w-5" />
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" :value="__('New Password')" />
            <div x-data="{ visible: false }" class="relative mt-1">
                <x-text-input id="update_password_password" name="password" x-bind:type="visible ? 'text' : 'password'" class="block w-full pr-10" autocomplete="new-password" />
                <button type="button" x-on:click="visible = !visible" x-bind:aria-label="visible ? 'Hide new password' : 'Show new password'" x-bind:aria-pressed="visible" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-500 hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" >
                    <x-icon name="eye" x-show="!visible" class="h-5 w-5" />
                    <x-icon name="eye-off" x-show="visible" class="h-5 w-5" />
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm Password')" />
            <div x-data="{ visible: false }" class="relative mt-1">
                <x-text-input id="update_password_password_confirmation" name="password_confirmation" x-bind:type="visible ? 'text' : 'password'" class="block w-full pr-10" autocomplete="new-password" />
                <button type="button" x-on:click="visible = !visible" x-bind:aria-label="visible ? 'Hide password confirmation' : 'Show password confirmation'" x-bind:aria-pressed="visible" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-500 hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600" >
                    <x-icon name="eye" x-show="!visible" class="h-5 w-5" />
                    <x-icon name="eye-off" x-show="visible" class="h-5 w-5" />
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>
        </div>

    </form>
</section>
