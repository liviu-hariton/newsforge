<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Modules\Content\Actions\SavePage;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Support\TrustRoles;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pages, edited one language edition at a time (?locale=en); the title of the
 * default edition is required.
 */
final class PageController
{
    public function index(SlugRegistry $slugs): View
    {
        $pages = Page::query()->orderByRaw('trust_role IS NULL')->orderBy('trust_role')->orderBy('id')->get();
        $paths = [];

        foreach ($pages as $page) {
            $paths[$page->id] = $slugs->currentPath(Page::TYPE, $page->id, app()->getLocale());
        }

        return view('content.pages.index', ['pages' => $pages, 'paths' => $paths]);
    }

    public function create(Request $request, Editions $editions): View
    {
        // ?role=ownership starts the page with that trust role, when no page has it yet.
        $role = $request->string('role')->value();
        $role = in_array($role, TrustRoles::ROLES, true) && ! Page::query()->where('trust_role', $role)->exists() ? $role : null;

        return $this->form(new Page(['is_published' => false, 'trust_role' => $role]), $editions->default());
    }

    public function store(Request $request, SavePage $save, Editions $editions): RedirectResponse
    {
        $locale = $editions->default();
        $page = $save->handle(new Page, $this->validated($request, null, $locale), $this->userId($request));

        return to_route('admin.content.pages.edit', $page)->with('status', __('content.pages.created', ['title' => $page->title]));
    }

    public function edit(Request $request, Editions $editions, Page $page): View
    {
        $locale = $editions->isEnabled($request->string('locale')->value()) ? $request->string('locale')->value() : $editions->default();

        return $this->form($page, $locale);
    }

    public function update(Request $request, SavePage $save, Editions $editions, Page $page): RedirectResponse
    {
        $locale = $editions->isEnabled($request->string('locale')->value()) ? $request->string('locale')->value() : $editions->default();
        $save->handle($page, $this->validated($request, $page, $locale), $this->userId($request));

        return to_route('admin.content.pages.edit', [$page, 'locale' => $locale])->with('status', __('content.pages.saved', ['title' => $page->title]));
    }

    public function destroy(SlugRegistry $slugs, Page $page): RedirectResponse
    {
        $slugs->retire(Page::TYPE, $page->id);
        $page->delete();

        return to_route('admin.content.pages.index')->with('status', __('content.pages.deleted', ['title' => $page->title]));
    }

    /**
     * @return array{title: array<string, string|null>, slug: array<string, string|null>, body: array<string, array<mixed>|null>, seo_title: array<string, string|null>, seo_description: array<string, string|null>, trust_role: string|null, is_published: bool}
     */
    private function validated(Request $request, ?Page $page, string $locale): array
    {
        $editions = resolve(Editions::class);
        $request->validate([
            'title' => [$locale === $editions->default() ? 'required' : 'nullable', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'body' => ['nullable', 'json'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:170'],
            'trust_role' => ['nullable', Rule::in(TrustRoles::ROLES), Rule::unique('pages', 'trust_role')->ignore($page?->id)],
            'is_published' => ['boolean'],
        ]);

        $slug = $request->filled('slug') ? $request->string('slug')->value() : Str::slug($request->string('title')->value());

        if ($request->boolean('is_published') && $slug !== '' && ! resolve(SlugRegistry::class)->isAvailable($locale, $slug, Page::TYPE, $page?->id)) {
            throw ValidationException::withMessages(['slug' => __('content.articles.slug_taken', ['path' => '/'.$slug])]);
        }

        $body = $request->filled('body') ? json_decode($request->string('body')->value(), true) : null;
        $text = static fn (string $key) => $request->filled($key) ? $request->string($key)->trim()->value() : null;

        return [
            'title' => [$locale => $text('title')],
            'slug' => [$locale => $text('slug')],
            'body' => [$locale => is_array($body) ? $body : null],
            'seo_title' => [$locale => $text('seo_title')],
            'seo_description' => [$locale => $text('seo_description')],
            'trust_role' => $request->filled('trust_role') ? $request->string('trust_role')->value() : null,
            'is_published' => $request->boolean('is_published'),
        ];
    }

    private function form(Page $page, string $locale): View
    {
        return view('content.pages.form', ['page' => $page, 'locale' => $locale, 'roles' => TrustRoles::ROLES]);
    }

    private function userId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return is_int($id) ? $id : null;
    }
}
