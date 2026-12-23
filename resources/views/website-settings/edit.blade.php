@extends('layouts.app')

@section('content')
    <h1 class="mb-5 flex items-center gap-2 text-xl font-semibold">
        <x-icon name="settings-2" class="h-5 w-5 text-slate-500" />
        <span>Website Settings</span>
    </h1>
    <div class="mx-auto max-w-4xl p-6">
        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                Please correct the highlighted Website Settings fields and try again.
            </div>
        @endif
        <form method="POST" enctype="multipart/form-data" action="{{ route('role.website-settings.update', ['roleSlug' => request()->route('roleSlug')]) }}" class="space-y-6 rounded-2xl border border-neutral-200 bg-white p-6">
            @csrf @method('PUT')
            @foreach (['website_name' => 'Website / Hospital Name', 'tagline' => 'Tagline', 'contact_address' => 'Contact Address', 'contact_phone' => 'Phone', 'contact_email' => 'Email', 'receipt_footer_text' => 'Receipt Footer Text'] as $field => $label)
                <label class="block text-sm font-medium">{{ $label }}
                    @if ($field === 'contact_address' || $field === 'receipt_footer_text')
                        <textarea name="{{ $field }}" rows="3" class="mt-1 w-full rounded-lg border-neutral-300">{{ old($field, $settings[$field]) }}</textarea>
                    @else
                        <input name="{{ $field }}" value="{{ old($field, $settings[$field]) }}" @if($field === 'contact_email') type="email" @else type="text" @endif class="mt-1 w-full rounded-lg border-neutral-300">
                    @endif
                    @error($field)<span class="mt-1 block text-red-600">{{ $message }}</span>@enderror
                </label>
            @endforeach
            @foreach (['logo' => 'Website Logo', 'favicon' => 'Favicon'] as $field => $label)
                <label class="block text-sm font-medium">{{ $label }}
                    <input type="file" name="{{ $field }}" accept="image/png,image/jpeg,image/webp,image/x-icon" class="mt-1 block w-full text-sm">
                    @if ($settings[$field.'_url'])<img src="{{ $settings[$field.'_url'] }}" alt="Current {{ strtolower($label) }}" class="mt-2 h-14 max-w-48 object-contain">@endif
                    @error($field)<span class="mt-1 block text-red-600">{{ $message }}</span>@enderror
                </label>
            @endforeach
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['Facebook', 'Instagram', 'LinkedIn', 'YouTube'] as $network)
                    @php($key = strtolower($network))
                    <label class="block text-sm font-medium">{{ $network }} URL<input type="url" name="social_links[{{ $key }}]" value="{{ old('social_links.'.$key, $settings['social_links'][$key] ?? '') }}" class="mt-1 w-full rounded-lg border-neutral-300"></label>
                @endforeach
            </div>
            <label class="block text-sm font-medium">Opening Hours (one entry per line)<textarea name="opening_hours_text" rows="4" class="mt-1 w-full rounded-lg border-neutral-300">{{ implode("\n", old('opening_hours', $settings['opening_hours'] ?? [])) }}</textarea></label>
            <div class="flex justify-end border-t border-neutral-200 pt-5">
                <button type="submit" class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-lg bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500 focus-visible:ring-offset-2">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
@endsection
