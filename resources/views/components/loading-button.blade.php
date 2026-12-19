@props(['loading' => 'Saving...'])

<button
    type="submit"
    x-data="{ isSubmitting: false }"
    x-init="$el.form?.addEventListener('submit', (event) => { if (event.submitter === $el) isSubmitting = true })"
    x-bind:disabled="isSubmitting"
    x-bind:aria-busy="isSubmitting"
    {{ $attributes->merge(['class' => 'btn-primary']) }}
>
    <span x-show="!isSubmitting">{{ $slot }}</span>
    <span x-cloak x-show="isSubmitting" class="inline-flex items-center gap-2">
        <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
        </svg>
        <span>{{ $loading }}</span>
    </span>
    <span x-cloak x-show="isSubmitting" class="sr-only" role="status" aria-live="polite">{{ $loading }}</span>
</button>
