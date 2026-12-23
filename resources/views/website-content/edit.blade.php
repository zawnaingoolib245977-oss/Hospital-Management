@extends('layouts.app')

@section('title', 'Edit '.$pageTitle)
@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm text-slate-500">Website Content</p><h1 class="mt-1 text-2xl font-bold text-[#07345F]">{{ $pageTitle }}</h1></div>
        <div class="flex flex-wrap gap-2">
            <a class="btn-secondary" href="{{ route('role.website-content.index', ['roleSlug' => request()->route('roleSlug')]) }}">All pages</a>
            <a class="btn-secondary" target="_blank" rel="noopener" href="{{ route('role.website-content.preview', ['roleSlug' => request()->route('roleSlug'), 'page' => $page]) }}">Preview draft</a>
        </div>
    </div>
    <div data-website-content-validation-errors @if (!$errors->any()) hidden @endif role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
    <form id="website-content-draft-form" method="POST" action="{{ route('role.website-content.draft.update', ['roleSlug' => request()->route('roleSlug'), 'page' => $page]) }}" class="surface-card space-y-5 p-5 sm:p-7">
        @csrf @method('PUT')
        @foreach ($content as $key => $value)
            @php($structured = is_array($value))
            <label class="block">
                <span class="mb-1.5 block text-sm font-semibold text-slate-700">{{ \Illuminate\Support\Str::headline($key) }}</span>
                @if (in_array($key, ['faqs', 'cards'], true))
                    @php($itemFields = $key === 'faqs' ? ['question' => 'Question', 'answer' => 'Answer'] : ['title' => 'Title', 'description' => 'Description'])
                    <div x-data="{ items: @js(array_values($value)) }" class="space-y-3">
                        <input type="hidden" name="content[{{ $key }}]" x-bind:value="JSON.stringify(items)">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <div class="grid gap-4 md:grid-cols-2">
                                    @foreach ($itemFields as $field => $label)
                                        <label class="block">
                                            <span class="mb-1 block text-xs font-semibold text-slate-600">{{ $label }}</span>
                                            @if (in_array($field, ['answer', 'description'], true))
                                                <textarea x-model="item.{{ $field }}" rows="3" required class="form-input w-full"></textarea>
                                            @else
                                                <input x-model="item.{{ $field }}" required class="form-input w-full">
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                                <button type="button" @click="items.splice(index, 1)" class="mt-3 text-sm font-semibold text-red-700 hover:text-red-900">Remove item</button>
                            </div>
                        </template>
                        <button type="button" @click="items.push({ @foreach (array_keys($itemFields) as $field) {{ $field }}: '', @endforeach })" class="btn-secondary">Add item</button>
                    </div>
                @elseif ($structured)
                    <textarea name="content[{{ $key }}]" rows="7" class="form-input w-full font-mono text-xs">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</textarea>
                    <span class="mt-1 block text-xs text-slate-500">Enter valid JSON for this list.</span>
                @elseif (str_contains($key, 'description') || str_contains($key, 'paragraph'))
                    <textarea name="content[{{ $key }}]" rows="3" class="form-input w-full">{{ old('content.'.$key, $value) }}</textarea>
                @else
                    <input name="content[{{ $key }}]" value="{{ old('content.'.$key, $value) }}" class="form-input w-full">
                @endif
            </label>
        @endforeach
        <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
            <button class="btn-primary" type="submit">Save Draft</button>
            <span class="text-sm text-slate-500">{{ $record?->is_published ? 'Published content is separate and unchanged until Publish.' : 'This draft is not visible on the public website.' }}</span>
        </div>
    </form>
    <div class="flex flex-wrap gap-3">
        <form method="POST" action="{{ route('role.website-content.publish', ['roleSlug' => request()->route('roleSlug'), 'page' => $page]) }}">@csrf<button class="btn-primary" type="submit">Publish Draft</button></form>
        @if ($record?->is_published)
            <form method="POST" action="{{ route('role.website-content.unpublish', ['roleSlug' => request()->route('roleSlug'), 'page' => $page]) }}">@csrf @method('PATCH')<button class="btn-secondary" type="submit">Unpublish</button></form>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    (() => {
        const form = document.getElementById('website-content-draft-form');
        const errorRegion = document.querySelector('[data-website-content-validation-errors]');

        if (!form) return;

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton?.disabled) return;

            if (errorRegion) {
                errorRegion.textContent = '';
                errorRegion.hidden = true;
            }

            if (submitButton) submitButton.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                });
                const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
                const validationError = responseDocument.querySelector('[data-website-content-validation-errors]');

                if (validationError && validationError.textContent.trim()) {
                    if (errorRegion) {
                        errorRegion.textContent = validationError.textContent.trim();
                        errorRegion.hidden = false;
                    }
                    return;
                }

                const notification = responseDocument.querySelector('[role="status"][aria-live="polite"]');
                const notificationRoot = notification?.closest('[x-data]');
                if (!response.ok || !notificationRoot) {
                    throw new Error('Could not save the draft. Please try again.');
                }

                const closeButton = notificationRoot.querySelector('button[aria-label="Close notification"]');
                [notificationRoot, ...notificationRoot.querySelectorAll('*')].forEach((element) => {
                    Array.from(element.attributes).forEach((attribute) => {
                        if (attribute.name.startsWith('x-') || attribute.name.startsWith('@')) {
                            element.removeAttribute(attribute.name);
                        }
                    });
                });
                closeButton?.addEventListener('click', () => notificationRoot.remove(), { once: true });
                document.body.appendChild(notificationRoot);
                window.setTimeout(() => notificationRoot.remove(), 4500);
            } catch (error) {
                if (errorRegion) {
                    errorRegion.textContent = error.message || 'Could not save the draft. Please try again.';
                    errorRegion.hidden = false;
                }
            } finally {
                if (submitButton) submitButton.disabled = false;
            }
        });
    })();
</script>
@endsection
