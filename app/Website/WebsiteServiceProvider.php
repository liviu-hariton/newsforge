<?php

declare(strict_types=1);

namespace App\Website;

use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Website\Console\BuildWebsiteCommand;
use App\Website\Docs\DocsLibrary;
use App\Website\Http\DocsController;
use App\Website\Http\WebsiteHome;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;
use Override;

/**
 * newsforge.eu, the project website, runs on Newsforge from this repository (PLAN › Project website
 * and demo). Everything it adds lives here and stays off unless NEWSFORGE_WEBSITE=true: the
 * documentation under /docs, the site's own front page, the "Buy me a beer" link in the footer
 * and the `website:build` command that writes the site's content.
 */
final class WebsiteServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->singleton(DocsLibrary::class, fn (): DocsLibrary => new DocsLibrary($this->app->basePath('docs')));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([BuildWebsiteCommand::class]);
        }

        // The site's own front page in place of the newsroom front (registered after every module).
        if (config()->boolean('newsforge.website.enabled')) {
            $this->app->make(SlugHandlers::class)->register(SlugHandlers::HOME, WebsiteHome::class);
        }

        // "Buy me a beer" under the site's name in the footer, on the website only: a plain link, nothing loaded from there.
        View::composer('components.layouts.public', static fn (ViewInstance $view): ViewInstance => $view->with(
            'footerAbout',
            config()->boolean('newsforge.website.enabled') ? ['website.footer-beer'] : [],
        ));

        // Before the public catch-all, which Taxonomy registers once every provider has booted.
        // "docs" is a reserved path everywhere; the pages answer only on the website.
        if (! $this->app->routesAreCached()) {
            Route::middleware('web')->group(static function (): void {
                Route::get('docs', DocsController::class)->name('website.docs');
                Route::get('docs.md', DocsController::class)->name('website.docs.markdown');
                Route::get('docs/{path}', DocsController::class)->where('path', DocsLibrary::PATH.'(?:\.md)?')->name('website.docs.page');
            });
        }
    }
}
