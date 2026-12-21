@props(['department'])

@php($iconStyle = \App\Support\DepartmentIcon::forName((string) $department->name, (string) $department->description))

{{-- Keep utility palettes discoverable to Tailwind when their classes are selected by the PHP mapper. --}}
{{-- bg-rose-50 text-rose-600 bg-violet-50 text-violet-600 bg-sky-50 text-sky-600 bg-amber-50 text-amber-600 bg-cyan-50 text-cyan-700 bg-fuchsia-50 text-fuchsia-600 bg-orange-50 text-orange-600 bg-pink-50 text-pink-600 bg-teal-50 text-teal-700 bg-blue-50 text-blue-700 bg-purple-50 text-purple-700 bg-indigo-50 text-indigo-700 bg-red-50 text-red-600 bg-emerald-50 text-emerald-700 --}}

<span
    data-department-icon="{{ $iconStyle['key'] }}"
    aria-hidden="true"
    class="dept-ic inline-flex h-20 w-20 shrink-0 items-center justify-center rounded-full border border-white/90 {{ $iconStyle['background'] }} {{ $iconStyle['foreground'] }} shadow-md transition duration-300 group-hover/dept-card:scale-105"
>
    <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round">
        @switch($iconStyle['key'])
            @case('cardiology')
                <path d="M20.8 8.8c0 5.2-8.8 10.2-8.8 10.2S3.2 14 3.2 8.8a4.8 4.8 0 0 1 8.8-2.6 4.8 4.8 0 0 1 8.8 2.6Z" fill="#f5a3b7" stroke="#bc5878" stroke-width=".8" />
                <path d="M3.8 12h4l1.8-2.5 2.3 5 2-3h2.1" stroke="#714d78" stroke-width="1.3" />
                @break
            @case('neurology')
                <path d="M12 4.2a3.2 3.2 0 0 0-5.8 1.9 3.1 3.1 0 0 0-2 4.8 3.2 3.2 0 0 0 1.6 5.3A3.3 3.3 0 0 0 12 18.8V4.2Z" fill="#b9a5f5" stroke="#7259b6" />
                <path d="M12 4.2a3.2 3.2 0 0 1 5.8 1.9 3.1 3.1 0 0 1 2 4.8 3.2 3.2 0 0 1-1.6 5.3 3.3 3.3 0 0 1-6.2 2.6V4.2Z" fill="#8dd5e8" stroke="#477baf" />
                <path d="M8 8.2c1.3 0 2 1 2 2M7.3 14.2c1.2-.2 2.3.5 2.7 1.6m6-7.6c-1.3 0-2 1-2 2m2.7 4c-1.2-.2-2.3.5-2.7 1.6" stroke="#63529e" />
                @break
            @case('orthopedics')
                <path d="m8.1 8.1 7.8 7.8" stroke="#3d78b5" stroke-width="2.1" />
                <path d="M6.8 10.2a2.7 2.7 0 1 1 3.4-3.4l7 7a2.7 2.7 0 1 1-3.4 3.4l-7-7Z" fill="#d8f2f8" stroke="#347ca7" />
                <circle cx="6.6" cy="6.6" r="1.25" fill="#a5e0ec" stroke="#347ca7" />
                <circle cx="17.4" cy="17.4" r="1.25" fill="#a5e0ec" stroke="#347ca7" />
                @break
            @case('pediatrics')
                <path d="M5 20a7 7 0 0 1 14 0" fill="#83cbd9" stroke="#487ea0" />
                <circle cx="12" cy="8.5" r="4.1" fill="#ffd1a8" stroke="#b97864" />
                <path d="M8 7.5c.2-3.8 6.8-5.4 8.2-.5-1.6-.3-2.7-1-3.4-2-1 1.5-2.5 2.3-4.8 2.5Z" fill="#5a78aa" stroke="#5a78aa" />
                <path d="M10 10.3c1.2.9 2.8.9 4 0" stroke="#b75f64" />
                <circle cx="10" cy="8.5" r=".35" fill="#675278" stroke="none" /><circle cx="14" cy="8.5" r=".35" fill="#675278" stroke="none" />
                <path d="M19 3.5v4m-2-2h4" stroke="#dc7191" stroke-width="1.5" />
                @break
            @case('dentistry')
                <path d="M7.1 4.4c-2.2 0-3.1 1.6-2.5 4.2l1.8 8c.4 1.8 1.2 3 2.2 3 .9 0 1.1-1.3 1.7-3.5.4-1.5 1.1-2.2 1.7-2.2s1.3.7 1.7 2.2c.6 2.2.8 3.5 1.7 3.5 1 0 1.8-1.2 2.2-3l1.8-8c.6-2.6-.3-4.2-2.5-4.2-1.8 0-3.2 1.3-4.9 1.3S8.9 4.4 7.1 4.4Z" fill="#fff" stroke="#4488a3" stroke-width="1.1" />
                <path d="m8 8 1 1m6-1 1-1" stroke="#89d7d6" stroke-width="1.4" />
                @break
            @case('oncology')
                <circle cx="12" cy="12" r="8.4" fill="#f7bdd0" stroke="#b76f98" />
                <path d="M12 7v10m-5-5h10M8.5 8.5l7 7m0-7-7 7" stroke="#936aab" />
                @break
            @case('dermatology')
                <path d="M12 3a9 9 0 1 0 9 9 9 9 0 0 0-9-9Z" fill="#ffd1ac" stroke="#bb7a67" />
                <circle cx="8" cy="9" r=".8" fill="#d68f80" /><circle cx="15.5" cy="7.5" r=".8" fill="#d68f80" /><circle cx="13" cy="14" r=".8" fill="#d68f80" /><circle cx="7.5" cy="16" r=".8" fill="#d68f80" />
                @break
            @case('ophthalmology')
                <path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" />
                <circle cx="12" cy="12" r="3" /><circle cx="12" cy="12" r="1" />
                @break
            @case('obstetrics-gynecology')
                <path d="M5.2 20a6.8 6.8 0 0 1 13.6 0" fill="#f3a5b7" stroke="#a75e7b" />
                <circle cx="11.8" cy="8.1" r="4.1" fill="#ffd0ad" stroke="#b97864" />
                <path d="M7.8 7.4c.3-3.7 6.5-5.1 8.1-.6-1.6-.2-2.8-1-3.4-2-1 1.5-2.6 2.3-4.7 2.6Z" fill="#755b85" stroke="#755b85" />
                <path d="M9.8 9.8c1.1.8 2.5.8 3.7 0" stroke="#b75f64" />
                <circle cx="17.4" cy="15.8" r="3.1" fill="#ffe0b9" stroke="#bd806d" />
                <path d="M15.1 15.2c.3-2 3.5-2.8 4.5-.4-1-.1-1.6-.5-2-1.1-.6.8-1.4 1.3-2.5 1.5Z" fill="#7d668d" stroke="#7d668d" />
                <circle cx="16.6" cy="16" r=".25" fill="#675278" stroke="none" />
                <circle cx="18.2" cy="16" r=".25" fill="#675278" stroke="none" />
                @break
            @case('pulmonology')
                <path d="M12 4v8m0-2c-2-3-3-5-4.6-3.5C5.8 8 4 11 4 15a5 5 0 0 0 8 4m0-9c2-3 3-5 4.6-3.5C18.2 8 20 11 20 15a5 5 0 0 1-8 4" fill="#f6b3ba" stroke="#b96378" />
                @break
            @case('gastroenterology')
                <path d="M10 3.5c1.3 1.5.3 4.1 1.6 5.5 1.1 1.2 2.4.4 3.3 1.3 2.4 2.3.7 8.5-3.5 9.3-4.6.9-7-3.3-5.8-7.2.8-2.4 3.3-3.2 3.1-8.9Z" fill="#ffc18f" stroke="#bb7553" />
                <path d="M9 13c1.1 1 2.4 1.5 4.4 1.2" stroke="#e48c68" />
                @break
            @case('urology')
                <path d="M10.4 5.4c-1.8-2.1-5.9-1.5-6.6 2-.8 3.7 1.4 9.1 4.8 9.2 2.3 0 3.1-2.6 3.1-5V8c-.3-1-.7-1.8-1.3-2.6Z" fill="#ef9ba7" stroke="#a95771" />
                <path d="M13.6 5.4c1.8-2.1 5.9-1.5 6.6 2 .8 3.7-1.4 9.1-4.8 9.2-2.3 0-3.1-2.6-3.1-5V8c.3-1 .7-1.8 1.3-2.6Z" fill="#f7b5bd" stroke="#a95771" />
                <path d="M9 16.2c.1 1.1.5 1.5 1.3 2.2L12 20l1.7-1.6c.8-.7 1.2-1.1 1.3-2.2" stroke="#6b759f" stroke-width="1.3" />
                @break
            @case('nephrology')
                <path d="M10.4 6.2c-1.6-2.5-5.7-1.8-6.4 1.7-.8 3.6 1.3 8.9 4.6 9 2.4 0 3.2-2.6 3.2-5V8.4c-.3-.9-.7-1.6-1.4-2.2Z" fill="#ef9ba7" stroke="#a95771" />
                <path d="M13.6 6.2c1.6-2.5 5.7-1.8 6.4 1.7.8 3.6-1.3 8.9-4.6 9-2.4 0-3.2-2.6-3.2-5V8.4c.3-.9.7-1.6 1.4-2.2Z" fill="#f7b5bd" stroke="#a95771" />
                <path d="M12 11v7m0-3 2 1" stroke="#6b759f" />
                @break
            @case('endocrinology')
                <path d="M12 7.5c-1.8-2-5.8-2.4-6.4.1-.6 2.4 2.5 3.9 6.4 3.9s7-1.5 6.4-3.9c-.6-2.5-4.6-2.1-6.4-.1Z" fill="#d5a8ec" stroke="#855fa7" />
                <path d="M12 11.5v7m-3 0h6" stroke="#6b6ab0" />
                <circle cx="8" cy="8.5" r=".6" fill="#f4c8df" stroke="none" /><circle cx="16" cy="8.5" r=".6" fill="#f4c8df" stroke="none" />
                @break
            @case('psychiatry')
                <path d="M12 4.2a3.2 3.2 0 0 0-5.8 1.9 3.1 3.1 0 0 0-2 4.8 3.2 3.2 0 0 0 1.6 5.3A3.3 3.3 0 0 0 12 18.8V4.2Z" fill="#d7b7eb" stroke="#8664a7" />
                <path d="M12 4.2a3.2 3.2 0 0 1 5.8 1.9 3.1 3.1 0 0 1 2 4.8 3.2 3.2 0 0 1-1.6 5.3 3.3 3.3 0 0 1-6.2 2.6V4.2Z" fill="#b5d8ef" stroke="#6386ac" />
                <path d="M8 8c1.4.1 2 1 2 2m-2.6 3.6c1.2 0 2.2.5 2.7 1.5m5-7.1c-1.3 0-2 1-2 2m2.6 3.5c-1.2 0-2.2.5-2.7 1.5" stroke="#76658d" />
                @break
            @case('otorhinolaryngology')
                <path d="M8.5 5.2c-2.2 0-3.6 1.7-3.6 4.2 0 2 1.5 2.7 1.8 4.1.3 1.8-.4 4.5 1.8 5 2.6.6 3.8-2.1 2.2-3.6-1.1-1-1.3-2.1-.4-3.4.8-1.1 1.1-2.5.8-3.8-.3-1.5-1.2-2.5-2.6-2.5Z" fill="#ffc9a8" stroke="#b67b68" />
                <path d="M8.5 8c-1 .2-1.4 1-1.2 2m.9 2.1c1.3.3 1.5 1.5.8 2.2" stroke="#d28d74" />
                @break
            @case('emergency-medicine')
                <path d="M5 8.5h14a1.8 1.8 0 0 1 1.8 1.8v8A1.8 1.8 0 0 1 19 20H5a1.8 1.8 0 0 1-1.8-1.7v-8A1.8 1.8 0 0 1 5 8.5Z" fill="#fff" stroke="#cf6476" />
                <path d="M9 8.5V6.8A1.8 1.8 0 0 1 10.8 5h2.4A1.8 1.8 0 0 1 15 6.8v1.7" stroke="#cf6476" />
                <path d="M12 10.5v6m-3-3h6" stroke="#e45c73" stroke-width="2" />
                @break
            @default
                <rect x="4" y="7" width="16" height="12" rx="2.5" fill="#fff" stroke="#438a88" />
                <path d="M9 7V5.8A1.8 1.8 0 0 1 10.8 4h2.4A1.8 1.8 0 0 1 15 5.8V7" stroke="#438a88" />
                <path d="M12 9.5v6m-3-3h6" stroke="#47a89a" stroke-width="1.8" />
                <path d="M8 19c0 1.2.9 2 2 2m6-2c0 1.2-.9 2-2 2" stroke="#7c72ae" />
        @endswitch
    </svg>
</span>
