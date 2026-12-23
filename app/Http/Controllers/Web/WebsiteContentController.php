<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Http\Controllers\Web\PublicSiteController;
use App\Services\WebsiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebsiteContentController extends Controller
{
    public function __construct(private WebsiteContent $content)
    {
        parent::__construct();
    }

    public function listing(Request $request): View
    {
        $this->authorizeAdmin($request);

        return view('website-content.index', ['pages' => WebsiteContent::PAGES]);
    }

    public function edit(Request $request, string $roleSlug, string $page): View
    {
        $this->authorizeAdmin($request);
        abort_unless(array_key_exists($page, WebsiteContent::PAGES), 404);

        return view('website-content.edit', [
            'page' => $page,
            'pageTitle' => WebsiteContent::PAGES[$page],
            'content' => $this->content->draft($page),
            'record' => $this->content->pageRecord($page),
        ]);
    }

    public function saveDraft(Request $request, string $roleSlug, string $page): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_unless(array_key_exists($page, WebsiteContent::PAGES), 404);
        $validated = $request->validate(['content' => ['required', 'array']]);
        foreach ($this->content->defaults($page) as $key => $default) {
            if (! is_array($default) || ! array_key_exists($key, $validated['content'])) {
                continue;
            }

            $decoded = json_decode((string) $validated['content'][$key], true);
            if (! is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
                throw ValidationException::withMessages([
                    'content.'.$key => 'Enter a valid JSON array for this field.',
                ]);
            }
            $validated['content'][$key] = $decoded;
        }

        $this->content->saveDraft($page, $validated['content']);

        return redirect()->route('role.website-content.edit', ['roleSlug' => $request->route('roleSlug'), 'page' => $page])
            ->with('success', 'Draft saved. Public content has not changed.');
    }

    public function preview(Request $request, string $roleSlug, string $page): View
    {
        $this->authorizeAdmin($request);
        abort_unless(array_key_exists($page, WebsiteContent::PAGES), 404);

        $data = [
            'websitePreview' => $this->content->draft($page),
            'websitePreviewPage' => $page,
            'draftPreview' => true,
        ];

        if ($page === 'about') {
            return view('public.about', $data);
        }

        return view('home', array_merge(app(PublicSiteController::class)->homeData(), $data));
    }

    public function publish(Request $request, string $roleSlug, string $page): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_unless(array_key_exists($page, WebsiteContent::PAGES), 404);
        $this->content->publish($page);

        return back()->with('success', WebsiteContent::PAGES[$page].' content published.');
    }

    public function unpublish(Request $request, string $roleSlug, string $page): RedirectResponse
    {
        $this->authorizeAdmin($request);
        abort_unless(array_key_exists($page, WebsiteContent::PAGES), 404);
        $this->content->unpublish($page);

        return back()->with('success', WebsiteContent::PAGES[$page].' content unpublished.');
    }

    private function authorizeAdmin(Request $request): void
    {
        $role = $request->attributes->get('activeRole');
        abort_unless($role instanceof Role && strcasecmp($role->name, 'Hospital Admin') === 0, 403);
        abort_unless($request->user()?->can('website-content.manage'), 403);
    }
}
