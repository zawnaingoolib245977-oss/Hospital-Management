@props(['type', 'statusKey' => null, 'label' => null])

@php
    $normalizedStatusKey = strtolower(str_replace([' ', '-'], '_', (string) $statusKey));

    $palettes = [
        'invoice' => [
            'paid' => ['border-emerald-200 bg-emerald-50 text-emerald-800', 'bg-emerald-500'],
            'unpaid' => ['border-amber-200 bg-amber-50 text-amber-800', 'bg-amber-500'],
        ],
        'payment' => [
            'paid' => ['border-emerald-200 bg-emerald-50 text-emerald-800', 'bg-emerald-500'],
            'unpaid' => ['border-amber-200 bg-amber-50 text-amber-800', 'bg-amber-500'],
            'pending' => ['border-amber-200 bg-amber-50 text-amber-800', 'bg-amber-500'],
            'failed' => ['border-red-200 bg-red-50 text-red-800', 'bg-red-500'],
        ],
    ];

    $supportedStatusKeys = $type === 'payment' ? ['paid', 'unpaid', 'pending', 'failed'] : ['paid', 'unpaid'];
    $supportedStatus = in_array($normalizedStatusKey, $supportedStatusKeys, true);
    [$statusClasses, $dotClasses] = $palettes[$type][$normalizedStatusKey]
        ?? ['border-slate-200 bg-slate-100 text-slate-700', 'bg-slate-400'];

    $badgeLabel = $supportedStatus
        ? ($label ?: \Illuminate\Support\Str::headline($normalizedStatusKey))
        : 'Legacy record';
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border px-2.5 py-1 text-xs font-semibold', $statusClasses]) }}>
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $dotClasses }}" aria-hidden="true"></span>
    {{ $badgeLabel }}
</span>
