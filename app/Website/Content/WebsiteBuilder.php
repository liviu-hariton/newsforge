<?php

declare(strict_types=1);

namespace App\Website\Content;

use App\Modules\Content\Actions\CreateTranslation;
use App\Modules\Content\Actions\PublishArticle;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Actions\SaveAuthor;
use App\Modules\Content\Actions\SavePage;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Models\Page;
use App\Modules\Fronts\Data\SlotType;
use App\Modules\Fronts\Models\Front;
use App\Modules\Fronts\Models\FrontSlot;
use App\Modules\Fronts\Models\Menu;
use App\Modules\Fronts\Models\MenuItem;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Settings\EditionSettings;
use App\Modules\Platform\Settings\NewsroomSettings;
use App\Modules\Search\Actions\RebuildSearchIndex;
use App\Modules\Taxonomy\Actions\SaveCategory;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Tips\Settings\TipSettings;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;

/**
 * Writes newsforge.eu's first content into an empty install, through the same actions the admin
 * uses: the identity and logo, English and Romanian editions, two sections, the maintainer's
 * byline, the stories, the standing pages, the menus and the home front. From then on the site
 * is edited in the admin.
 */
final readonly class WebsiteBuilder
{
    private const array LOCALES = ['en', 'ro'];

    public function __construct(
        private SaveCategory $categories,
        private SaveAuthor $authors,
        private SaveArticle $save,
        private PublishArticle $publish,
        private CreateTranslation $translate,
        private SavePage $pages,
        private RebuildSearchIndex $search,
    ) {}

    /** @return array{articles: int, pages: int} what was built */
    public function build(?int $userId = null): array
    {
        $this->identity();

        $sections = [];

        foreach (SiteCopy::SECTIONS as $key => $section) {
            $sections[$key] = $this->categories->handle(new Category, ['parent_id' => null, 'name' => ['en' => $section['en'], 'ro' => $section['ro']], 'description' => $section['description']])->id;
        }

        $maintainer = $this->authors->handle(new Author, [
            'name' => SiteCopy::MAINTAINER,
            'job_title' => ['en' => 'Maintainer', 'ro' => 'Coordonatorul proiectului'],
            'bio' => ['en' => 'Builds and maintains Newsforge.', 'ro' => 'Construiește și întreține Newsforge.'],
            'profiles' => [$this->repository()],
        ])->id;

        /** @var array<string, array<string, int>> $stories key → locale → article id */
        $stories = [];
        $count = 0;

        foreach (SiteCopy::stories() as $story) {
            $article = null;

            foreach (self::LOCALES as $locale) {
                $copy = $article instanceof Article ? $this->translate->handle($article, $locale, $userId) : new Article;
                $copy = $this->save->handle($copy, [
                    'headline' => $story[$locale]['headline'],
                    'standfirst' => $story[$locale]['standfirst'],
                    'body' => $this->document($story[$locale]['body']),
                    'genre' => $story['genre'],
                    'genre_data' => [],
                    'category_id' => $sections[$story['section']],
                    'lead_media_id' => null,
                    'tags' => [],
                    'topic_ids' => [],
                    'author_ids' => [$maintainer],
                    'is_premium' => false,
                    'locale' => $locale,
                ], $userId);
                $this->at(CarbonImmutable::now()->subHours($story['hours']), fn (): Article => $this->publish->handle($copy->refresh(), null, $userId));
                $article ??= $copy;
                $stories[$story['key']][$locale] = $copy->id;
                $count++;
            }
        }

        $pages = [];

        foreach (SiteCopy::pages() as $key => $page) {
            $pages[$key] = $this->pages->handle(new Page, [
                'title' => $page['title'],
                'slug' => $page['slug'],
                'body' => ['en' => $this->document($page['body']['en']), 'ro' => $this->document($page['body']['ro'])],
                'trust_role' => $page['role'],
                'is_published' => true,
            ], $userId)->id;
        }

        $this->menus($sections, $pages);
        $this->fronts($stories, $sections);
        $this->search->handle();

        return ['articles' => $count, 'pages' => count($pages)];
    }

    /**
     * The copy's shorthand as an editor document: "h:" headings, "ul:" lists, [label](address) links.
     *
     * @param  list<string>  $blocks
     * @return array<string, mixed>
     */
    public function document(array $blocks): array
    {
        $paragraph = fn (string $text): array => ['type' => 'paragraph', 'content' => $this->inline($text)];
        $content = [];

        foreach ($blocks as $block) {
            [$kind, $value] = str_contains($block, ':') && in_array(strstr($block, ':', true), ['h', 'ul'], true) ? explode(':', $block, 2) : ['p', $block];

            $content[] = match ($kind) {
                'h' => ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => $this->inline($value)],
                'ul' => ['type' => 'bulletList', 'content' => array_map(static fn (string $item): array => ['type' => 'listItem', 'content' => [$paragraph($item)]], explode('|', $value))],
                default => $paragraph($value),
            };
        }

        return ['type' => 'doc', 'content' => $content];
    }

    /** @return list<array<string, mixed>> */
    private function inline(string $text): array
    {
        $text = str_replace('{repo}', $this->repository(), $text);
        $nodes = [];

        foreach (preg_split('/(\[[^\]]+\]\([^)\s]+\))/', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $piece) {
            $nodes[] = preg_match('/^\[([^\]]+)\]\(([^)\s]+)\)$/', $piece, $link) === 1
                ? ['type' => 'text', 'text' => $link[1], 'marks' => [['type' => 'link', 'attrs' => ['href' => $link[2]]]]]
                : ['type' => 'text', 'text' => $piece];
        }

        return $nodes;
    }

    private function identity(): void
    {
        // The lockup from the design system, light and dark (_docs/design/brand).
        $brand = base_path('_docs/design/brand');
        Storage::disk('public')->put('newsroom/logo.svg', (string) file_get_contents($brand.'/newsforge-lockup.svg'));
        Storage::disk('public')->put('newsroom/logo-dark.svg', (string) file_get_contents($brand.'/newsforge-lockup-dark.svg'));

        $newsroom = resolve(NewsroomSettings::class);
        $newsroom->name = 'Newsforge';
        $newsroom->tagline = [
            'en' => 'Open-source news publishing for one newsroom per install.',
            'ro' => 'Software open-source de publicare știri, o redacție la fiecare instalare.',
        ];
        $newsroom->legal_name = null;
        $newsroom->email = null;
        $newsroom->phone = null;
        $newsroom->address = null;
        $newsroom->founding_year = 2026;
        $newsroom->logo_path = 'newsroom/logo.svg';
        $newsroom->logo_dark_path = 'newsroom/logo-dark.svg';
        $newsroom->profiles = [$this->repository()];
        $newsroom->save();

        // A software project takes no confidential tips and runs no listings.
        $tips = resolve(TipSettings::class);
        $tips->enabled = false;
        $tips->save();

        $listings = resolve(ListingSettings::class);
        $listings->types = [];
        $listings->reader_types = [];
        $listings->save();

        $editions = resolve(EditionSettings::class);
        $editions->default_locale = 'en';
        $editions->locales = self::LOCALES;
        $editions->save();

        // Addresses written from here on follow the new editions (English at the bare address).
        app()->forgetScopedInstances();
        app()->forgetInstance(Editions::class);
    }

    /**
     * @param  array<string, int>  $sections
     * @param  array<string, int>  $pages
     */
    private function menus(array $sections, array $pages): void
    {
        $labels = [
            'en' => ['features' => 'Features', 'how' => 'How it works', 'news' => 'News', 'install' => 'Install', 'demo' => 'Demo', 'docs' => 'Documentation', 'github' => 'GitHub', 'security' => 'Security'],
            'ro' => ['features' => 'Funcționalități', 'how' => 'Cum funcționează', 'news' => 'Noutăți', 'install' => 'Instalare', 'demo' => 'Demo', 'docs' => 'Documentație', 'github' => 'GitHub', 'security' => 'Securitate'],
        ];

        foreach (self::LOCALES as $locale) {
            $main = [
                ['label' => $labels[$locale]['features'], 'target_type' => Page::TYPE, 'target_id' => $pages['features']],
                ['label' => $labels[$locale]['how'], 'target_type' => Category::TYPE, 'target_id' => $sections['how']],
                ['label' => $labels[$locale]['news'], 'target_type' => Category::TYPE, 'target_id' => $sections['news']],
                ['label' => $labels[$locale]['install'], 'target_type' => Page::TYPE, 'target_id' => $pages['install']],
                ['label' => $labels[$locale]['demo'], 'url' => config()->string('newsforge.website.demo_url')],
                ['label' => $labels[$locale]['docs'], 'url' => '/docs'],
                ['label' => $labels[$locale]['github'], 'url' => $this->repository()],
            ];
            $footer = [
                ['label' => $labels[$locale]['security'], 'target_type' => Page::TYPE, 'target_id' => $pages['security']],
                ['label' => $labels[$locale]['docs'], 'url' => '/docs'],
                ['label' => $labels[$locale]['github'], 'url' => $this->repository()],
            ];

            foreach (['main' => $main, 'footer' => $footer] as $location => $items) {
                $menu = Menu::query()->firstOrCreate(['location' => $location, 'locale' => $locale]);

                foreach ($items as $position => $item) {
                    MenuItem::query()->create(['menu_id' => $menu->id, 'position' => $position, ...$item]);
                }
            }
        }
    }

    /**
     * The home front in each edition: the explainer of what Newsforge is leads, then each section.
     *
     * @param  array<string, array<string, int>>  $stories
     * @param  array<string, int>  $sections
     */
    private function fronts(array $stories, array $sections): void
    {
        foreach (self::LOCALES as $locale) {
            $front = Front::query()->firstOrCreate(['kind' => Front::HOME, 'target_id' => null, 'locale' => $locale]);

            FrontSlot::query()->create(['front_id' => $front->id, 'position' => 0, 'type' => SlotType::Lead, 'settings' => ['count' => 3, 'category_id' => $sections['how']], 'pinned' => [$stories['what-is'][$locale]]]);
            FrontSlot::query()->create(['front_id' => $front->id, 'position' => 1, 'type' => SlotType::Category, 'settings' => ['count' => 4, 'category_id' => $sections['news']]]);
        }
    }

    private function repository(): string
    {
        return config()->string('newsforge.website.repository');
    }

    /**
     * Runs a step as if it happened at a past moment, so the stories keep their order.
     *
     * @template T
     *
     * @param  Closure(): T  $step
     * @return T
     */
    private function at(CarbonImmutable $moment, Closure $step): mixed
    {
        Date::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);

        try {
            return $step();
        } finally {
            Date::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }
}
