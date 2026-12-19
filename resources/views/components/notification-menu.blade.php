<div class="relative" @keydown.escape.stop="notificationMenuOpen = false">
    <button type="button" @click="notificationMenuOpen = !notificationMenuOpen; userMenuOpen = false" @click.outside="notificationMenuOpen = false"
        :aria-expanded="notificationMenuOpen" aria-label="Notifications, {{ $unreadNotificationCount }} unread"
        class="icon-button relative" aria-controls="notification-dropdown">
        <x-icon name="bell" class="h-5 w-5" />
        @if($unreadNotificationCount > 0)
            <span class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-5 text-white">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
        @endif
    </button>

    <div id="notification-dropdown" x-cloak x-show="notificationMenuOpen" x-transition.origin.top.right
        class="absolute right-0 z-40 mt-3 w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-black/10">
        <div class="flex items-center justify-between border-b border-slate-100 px-3 py-2">
            <div><p class="font-semibold text-slate-900">Notifications</p><p class="text-xs text-slate-500">{{ $unreadNotificationCount }} unread</p></div>
            @if($unreadNotificationCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf @method('PATCH')<button class="text-xs font-semibold text-[#117D73] hover:underline">Mark all as read</button></form>
            @endif
        </div>
        <div class="max-h-[min(65vh,26rem)] space-y-1 overflow-y-auto py-1">
            @forelse($notificationMenu as $notice)
                @php
                    $noticeUrl = data_get($notice->data, 'action_url');
                    if (! $noticeUrl && in_array($notice->type, [\App\Notifications\AppointmentConfirmedNotification::class, \App\Notifications\AppointmentRejectedNotification::class], true)) {
                        $noticeUrl = \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user());
                    }
                    $noticeUrlIsLocal = is_string($noticeUrl) && str_starts_with($noticeUrl, '/') && ! str_starts_with($noticeUrl, '//');
                @endphp
                <article class="rounded-xl px-3 py-3 {{ $notice->read_at ? 'hover:bg-slate-50' : 'bg-[#F0F8F8]' }}">
                    @if($noticeUrlIsLocal)<a href="{{ $noticeUrl }}" class="block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#117D73]">@endif
                        <p class="text-sm font-semibold text-slate-900">{{ data_get($notice->data, 'title', 'Notification') }}</p>
                        <p class="mt-1 text-xs leading-5 text-slate-600">{{ data_get($notice->data, 'message', '') }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $notice->created_at?->diffForHumans() }}</p>
                    @if($noticeUrlIsLocal)</a>@endif
                    @if(! $notice->read_at)
                        <form method="POST" action="{{ route('notifications.read', ['notification' => $notice->id]) }}" class="mt-2">@csrf @method('PATCH')<button class="text-xs font-semibold text-[#117D73] hover:underline">Mark as read</button></form>
                    @endif
                </article>
            @empty
                <p class="px-3 py-8 text-center text-sm text-slate-500">You’re all caught up.</p>
            @endforelse
        </div>
        <a href="{{ route('notifications.index') }}" class="mt-1 block rounded-xl border-t border-slate-100 px-3 py-3 text-center text-sm font-semibold text-[#117D73] hover:bg-slate-50">View all notifications</a>
    </div>
</div>
