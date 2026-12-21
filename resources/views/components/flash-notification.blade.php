@php
    $flashNotification = null;

    foreach ([
        'error' => 'error',
        'success' => 'success',
        'warning' => 'warning',
        'information' => 'information',
        'info' => 'information',
    ] as $key => $type) {
        $message = session($key);
        if (is_string($message) && trim($message) !== '') {
            $flashNotification = ['type' => $type, 'message' => $message];
            break;
        }
    }

    if (! $flashNotification) {
        $statusMessage = match (session('status')) {
            'profile-image-updated' => 'Profile image updated successfully.',
            'profile-image-removed' => 'Profile image removed successfully.',
            default => null,
        };

        if ($statusMessage) {
            $flashNotification = ['type' => 'success', 'message' => $statusMessage];
        }
    }

    $notificationStyle = match ($flashNotification['type'] ?? null) {
        'success' => [
            'title' => 'Success', 'icon' => 'check-circle',
            'iconClass' => 'bg-emerald-100 text-emerald-700',
            'ringClass' => 'focus:ring-emerald-500',
        ],
        'error' => [
            'title' => 'Something went wrong', 'icon' => 'circle-alert',
            'iconClass' => 'bg-rose-100 text-rose-700',
            'ringClass' => 'focus:ring-rose-500',
        ],
        'warning' => [
            'title' => 'Warning', 'icon' => 'triangle-alert',
            'iconClass' => 'bg-amber-100 text-amber-700',
            'ringClass' => 'focus:ring-amber-500',
        ],
        'information' => [
            'title' => 'Information', 'icon' => 'info',
            'iconClass' => 'bg-sky-100 text-sky-700',
            'ringClass' => 'focus:ring-sky-500',
        ],
        default => null,
    };
@endphp

@if ($flashNotification && $notificationStyle)
    <div
        x-data="{ open: true }"
        x-init="setTimeout(() => open = false, 4500)"
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/30 px-4 py-8 backdrop-blur-[2px]"
        role="{{ $flashNotification['type'] === 'error' ? 'alert' : 'status' }}"
        aria-live="{{ $flashNotification['type'] === 'error' ? 'assertive' : 'polite' }}"
    >
        <section class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl shadow-slate-950/20 sm:p-7">
            <div class="flex items-start gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full {{ $notificationStyle['iconClass'] }}">
                    <x-icon :name="$notificationStyle['icon']" class="h-6 w-6" />
                </span>
                <div class="min-w-0 flex-1 pt-0.5">
                    <h2 class="text-lg font-semibold text-slate-900">{{ $notificationStyle['title'] }}</h2>
                    <p class="mt-2 break-words text-sm leading-6 text-slate-600">{{ $flashNotification['message'] }}</p>
                </div>
                <button
                    type="button"
                    @click="open = false"
                    class="-mr-2 -mt-2 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 {{ $notificationStyle['ringClass'] }}"
                    aria-label="Close notification"
                >
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>
        </section>
    </div>
@endif
