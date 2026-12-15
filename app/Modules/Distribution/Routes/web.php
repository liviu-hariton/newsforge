<?php

declare(strict_types=1);

use App\Modules\Distribution\Http\Controllers\CrawlerController;
use App\Modules\Distribution\Http\Controllers\SyndicationController;
use App\Modules\Distribution\Http\Middleware\SyndicationKey;
use Illuminate\Support\Facades\Route;

/*
| Files for crawlers and machines. Outside the web group: no session, no
| cookies, cacheable.
*/
Route::controller(CrawlerController::class)->group(static function (): void {
    Route::get('robots.txt', 'robots')->name('robots');
    Route::get('llms.txt', 'llms')->name('llms');
    Route::get('sitemap.xml', 'index')->name('sitemap');
    Route::get('sitemaps/news.xml', 'news')->name('sitemap.news');
    Route::get('sitemaps/{kind}-{locale}-{page}.xml', 'file')->where(['kind' => 'articles|sections|pages|listings|podcasts|storylines', 'locale' => '[a-z]{2}', 'page' => '[0-9]+'])->name('sitemap.file');
    Route::get('.well-known/tdmrep.json', 'tdmrep')->name('tdmrep');
    Route::get('.well-known/security.txt', 'security')->name('security-txt');
    Route::get('{key}.txt', 'indexNowKey')->where('key', '[a-f0-9]{32}')->name('indexnow.key');
});

/*
| Partner feeds (Settings → Syndication): a partner key in the bearer token or ?key=.
*/
Route::middleware([SyndicationKey::class, 'throttle:120,1'])->prefix('syndication')->name('syndication.')->controller(SyndicationController::class)->group(static function (): void {
    Route::get('ninjs', 'ninjs')->name('ninjs');
    Route::get('rss', 'rss')->name('rss');
});
