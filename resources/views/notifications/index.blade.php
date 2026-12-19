@extends('layouts.app')

@section('title', 'Notifications')
@section('description', 'Your recent ZENVORA notifications.')

@section('content')
<div class="relative isolate mx-auto max-w-5xl space-y-6 overflow-hidden rounded-3xl border border-[#E2ECF3] bg-gradient-to-br from-[#F3F8FD] via-[#F8FBFE] to-[#EFF8F6] p-4 shadow-sm sm:p-6">
    <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-[#DCEBFA]/70 blur-3xl"></div>
    <div class="relative z-10 space-y-5">
        <header class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/70 bg-white/85 px-5 py-4 shadow-sm">
            <div><p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#117D73]">Your account</p><h1 class="mt-1 text-xl font-bold text-slate-900">Notifications</h1></div>
            @if(auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf @method('PATCH')<button class="btn-secondary">Mark all as read</button></form>
            @endif
        </header>

        <nav class="flex flex-wrap gap-2" aria-label="Filter notifications">
            @foreach(['all' => 'All', 'unread' => 'Unread', 'read' => 'Read'] as $key => $label)
                <a href="{{ route('notifications.index', ['filter' => $key]) }}" @class(['rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-[#117D73] text-white' => $filter === $key, 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => $filter !== $key]) aria-current="{{ $filter === $key ? 'page' : 'false' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <section class="surface-card divide-y divide-slate-100 overflow-hidden" aria-label="Notification list">
            @forelse($notifications as $notice)
                @php
                    $noticeUrl = data_get($notice->data, 'action_url');
                    if (! $noticeUrl && in_array($notice->type, [\App\Notifications\AppointmentConfirmedNotification::class, \App\Notifications\AppointmentRejectedNotification::class], true)) {
                        $noticeUrl = \App\Support\AdminDashboardAccess::profileUrlFor(auth()->user());
                    }
                    $noticeUrlIsLocal = is_string($noticeUrl) && str_starts_with($noticeUrl, '/') && ! str_starts_with($noticeUrl, '//');
                @endphp
                <article class="flex flex-wrap items-start justify-between gap-4 p-5 {{ $notice->read_at ? 'bg-white' : 'bg-[#F5FAFA]' }}" id="notification-{{ $notice->id }}">
                    <div class="min-w-0 flex-1">
                        @if($noticeUrlIsLocal)<a href="{{ $noticeUrl }}" class="rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#117D73]">@endif
                            <h2 class="font-semibold text-slate-900">{{ data_get($notice->data, 'title', 'Notification') }}</h2>
                            <p class="mt-1 text-sm leading-6 text-slate-600">{{ data_get($notice->data, 'message', '') }}</p>
                        @if($noticeUrlIsLocal)</a>@endif
                        <p class="mt-2 text-xs text-slate-400">{{ $notice->created_at?->format('M j, Y · g:i A') }}</p>
                    </div>
                    @if(! $notice->read_at)
                        <form method="POST" action="{{ route('notifications.read', ['notification' => $notice->id]) }}">@csrf @method('PATCH')<button class="text-sm font-semibold text-[#117D73] hover:underline">Mark as read</button></form>
                    @else
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-500">Read</span>
                    @endif
                </article>
            @empty
                <div class="px-6 py-14 text-center"><h2 class="font-semibold text-slate-900">No notifications found</h2><p class="mt-1 text-sm text-slate-500">Notifications will appear here when available.</p></div>
            @endforelse
            @if($notifications->hasPages())<div class="p-4">{{ $notifications->links() }}</div>@endif
        </section>
    </div>
</div>
@endsection
