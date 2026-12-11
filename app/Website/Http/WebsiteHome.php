<?php

declare(strict_types=1);

namespace App\Website\Http;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Data\SlugMatch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * newsforge.eu's front page in each edition ("/", "/ro"): what Newsforge is, for the newsroom and
 * for the developer, then the site's latest stories. The words are in lang/{en,ro}/website.php;
 * the stories come from the newsroom like on any front. Registered in place of the home front
 * only when NEWSFORGE_WEBSITE=true.
 */
final readonly class WebsiteHome implements SlugHandler
{
    public function __construct(
        private Articles $articles,
        private Newsroom $newsroom,
        private Editions $editions,
        private StructuredData $schema,
    ) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        $locale = $match->locale;
        $homes = [];

        foreach ($this->editions->enabled() as $edition) {
            $homes[$edition] = url($this->editions->prefix($edition) ?: '/');
        }

        return response()->view('website.home', [
            'title' => $this->newsroom->identity()->name,
            'description' => __('website.home.description'),
            'canonical' => $homes[$locale] ?? url('/'),
            'alternates' => $homes,
            'stories' => $this->articles->query(new ArticleQuery(locale: $locale, limit: 3)),
            'prefix' => $this->editions->prefix($locale),
            'repository' => config()->string('newsforge.website.repository'),
            'demoUrl' => config()->string('newsforge.website.demo_url'),
            'demoAccounts' => [
                'owner' => config()->string('newsforge.demo.accounts.owner.email'),
                'reader' => config()->string('newsforge.demo.accounts.reader.email'),
                'password' => config()->string('newsforge.demo.accounts.owner.password'),
            ],
            'jsonLd' => $this->schema->home($locale),
        ]);
    }
}
