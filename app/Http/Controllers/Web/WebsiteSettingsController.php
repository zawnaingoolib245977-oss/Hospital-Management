<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\WebsiteSettingsUpdateRequest;
use App\Services\WebsiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteSettingsController extends Controller
{
    public function __construct(private WebsiteSettings $settings) { parent::__construct(); }

    public function edit(): View
    {
        $this->authorize('manage', \App\Models\WebsiteSetting::class);
        return view('website-settings.edit', ['settings' => $this->settings->current()]);
    }

    public function saveSettings(WebsiteSettingsUpdateRequest $request): RedirectResponse
    {
        $this->authorize('manage', \App\Models\WebsiteSetting::class);
        $values = $request->safe()->except(['logo', 'favicon', 'opening_hours_text']);
        if ($request->filled('opening_hours_text')) {
            $values['opening_hours'] = array_values(array_filter(array_map('trim', preg_split('/\\R/', $request->input('opening_hours_text')))));
        }
        foreach (['logo', 'favicon'] as $field) {
            if ($request->hasFile($field)) {
                $values[$field.'_path'] = $request->file($field)->store('website-branding', 'public');
            }
        }
        $this->settings->save($values);
        config(['mail.from.name' => $values['website_name']]);

        return back()->with('success', 'Website settings saved.');
    }
}
