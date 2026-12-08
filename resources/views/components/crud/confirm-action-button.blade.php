@props([
    'action',
    'method' => 'PATCH',
    'title' => 'Confirm action?',
    'message' => 'Are you sure you want to continue?',
    'confirmText' => 'Confirm',
    'confirmButtonClass' => 'bg-[#117D73] hover:bg-[#0D9488] focus:ring-[#117D73] w-full justify-center sm:w-auto',
    'buttonClass' => 'icon-button',
    'ariaLabel' => 'Confirm action',
    'icon' => 'check-circle',
])

@php
    $modalName = 'confirm-action-' . (string) \Illuminate\Support\Str::uuid();
    $method = strtoupper($method);
@endphp

<button
    type="button"
    {{ $attributes->merge([
        'class' => $buttonClass,
        'aria-label' => $ariaLabel,
        'aria-haspopup' => 'dialog',
        'x-on:click' => "\$dispatch('open-modal', '{$modalName}')",
    ]) }}
>
    @if ($icon)
        <x-icon :name="$icon" class="h-4 w-4" />
    @endif
</button>

<x-modal :name="$modalName" maxWidth="md">
    <div class="p-6">
        <div class="flex items-start gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-700">
                <x-icon :name="$icon ?: 'alert-circle'" class="h-5 w-5" />
            </span>

            <div class="min-w-0">
                <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $message }}</p>
            </div>
        </div>

        <div class="mt-7 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-secondary-button
                type="button"
                x-on:click="$dispatch('close-modal', '{{ $modalName }}')"
            >
                Cancel
            </x-secondary-button>

            <form method="POST" action="{{ $action }}">
                @csrf
                @if (! in_array($method, ['POST', 'GET'], true))
                    @method($method)
                @endif

                <button type="submit" class="inline-flex min-h-10 items-center rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-offset-2 {{ $confirmButtonClass }}">
                    {{ $confirmText }}
                </button>
            </form>
        </div>
    </div>
</x-modal>
