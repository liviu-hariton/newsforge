<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Analytics\Contracts\MostRead;
use App\Support\Csv;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/*
| Analytics (PLAN › Analytics, Most read): page counts kept per story and day
| with nothing about readers, robots and prefetches skipped, most read rolled
| up every five minutes, reports by day, story, section and author.
*/
const READER_BROWSER = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 15_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15';

it('counts readers, not robots or prefetches, and keeps nothing about them', function (): void {
    $story = publishedArticle();

    $this->withHeader('User-Agent', READER_BROWSER)->get('/'.$story->slug)->assertOk();
    $this->withHeader('User-Agent', READER_BROWSER)->get('/'.$story->slug);
    $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')->get('/'.$story->slug);
    $this->withHeaders(['User-Agent' => READER_BROWSER, 'Sec-Purpose' => 'prefetch'])->get('/'.$story->slug);

    $row = DB::table('page_views')->sole();
    expect($row->views)->toBe(2)->and($row->article_id)->toBe($story->id)->and(array_keys((array) $row))->toBe(['article_id', 'day', 'locale', 'views']);
});

it('rolls up the most read per period and feeds the front', function (): void {
    $quiet = publishedArticle(['headline' => 'Liniște la Sulina', 'slug' => 'liniste']);
    $busy = publishedArticle(['headline' => 'Apele cresc', 'slug' => 'apele-cresc']);
    $old = publishedArticle(['headline' => 'Iarna trecută', 'slug' => 'iarna-trecuta']);
    DB::table('page_views')->insert([
        ['article_id' => $quiet->id, 'day' => today()->toDateString(), 'locale' => 'ro', 'views' => 3],
        ['article_id' => $busy->id, 'day' => today()->toDateString(), 'locale' => 'ro', 'views' => 40],
        ['article_id' => $old->id, 'day' => today()->subDays(10)->toDateString(), 'locale' => 'ro', 'views' => 900],
    ]);

    $this->artisan('analytics:most-read')->assertSuccessful();

    expect(resolve(MostRead::class)->articleIds('ro', MostRead::DAY, 5))->toBe([$busy->id, $quiet->id])
        ->and(resolve(MostRead::class)->articleIds('ro', MostRead::MONTH, 1))->toBe([$old->id])
        ->and(Cache::has('analytics:most-read:ro:week'))->toBeTrue();
});

it('reports views by day, story, section and author, with CSV', function (): void {
    $author = newAuthor('Ioana Marin');
    $story = publishedArticle(['headline' => 'Digurile de la Sulina', 'author_ids' => [$author->id]]);
    DB::table('page_views')->insert(['article_id' => $story->id, 'day' => today()->toDateString(), 'locale' => 'ro', 'views' => 12]);
    $editor = adminUser(SystemRole::EditorInChief);

    $this->actingAs($editor)->get(route('admin.analytics.index', ['days' => 7]))->assertOk()
        ->assertSee('Digurile de la Sulina')->assertSee('Ioana Marin')->assertSee('Fără secțiune');
    $csv = $this->actingAs($editor)->get(route('admin.analytics.index', ['days' => 7, 'format' => 'csv', 'table' => 'authors']))->streamedContent();
    expect($csv)->toContain('name,stories,views')->toContain('"Ioana Marin",1,12');

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.analytics.index'))->assertForbidden();
});

it('writes CSV cells that spreadsheets cannot run as formulas', function (): void {
    expect(Csv::cell('=HYPERLINK("http://evil.example","x")'))->toBe('\'=HYPERLINK("http://evil.example","x")')
        ->and(Csv::cell('@SUM(A1)'))->toBe("'@SUM(A1)")
        ->and(Csv::cell('-12'))->toBe('-12')
        ->and(Csv::cell('Digurile de la Sulina'))->toBe('Digurile de la Sulina');

    $story = publishedArticle(['headline' => '=1+1 la Sulina']);
    DB::table('page_views')->insert(['article_id' => $story->id, 'day' => today()->toDateString(), 'locale' => 'ro', 'views' => 3]);
    $csv = $this->actingAs(adminUser(SystemRole::EditorInChief))->get(route('admin.analytics.index', ['days' => 7, 'format' => 'csv', 'table' => 'stories']))->streamedContent();

    expect($csv)->toContain("'=1+1 la Sulina");
});
