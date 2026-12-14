<?php

declare(strict_types=1);

use App\Enums\Permission;
use App\Enums\SystemRole;
use App\Modules\Content\Models\Article;
use App\Modules\Fronts\Models\HeadlineTest;
use App\Modules\Fronts\Support\HeadlineStats;

it('shows two headlines on the front at random, and counts views and clicks for each', function (): void {
    $story = publishedArticle(['headline' => 'Apele cresc la Sulina']);
    $editor = adminUser(SystemRole::DeskEditor);
    $this->actingAs($editor)->post(route('admin.fronts.headline-tests.start', $story->id), ['headline_b' => 'Sulina se pregătește de inundație'])->assertRedirect();
    $test = HeadlineTest::query()->sole();
    auth()->logout();

    $seen = ['a' => 0, 'b' => 0];

    for ($i = 0; $i < 20; $i++) {
        $html = $this->get('/')->assertOk()->getContent();
        $seen[str_contains($html, 'Sulina se pregătește de inundație') ? 'b' : 'a']++;
        expect($html)->toContain('?ht='.$test->id.'-');
    }

    $test->refresh();
    expect($seen['a'])->toBeGreaterThan(0)->and($seen['b'])->toBeGreaterThan(0)
        ->and($test->views_a)->toBe($seen['a'])->and($test->views_b)->toBe($seen['b']);

    // The story page counts the click and keeps the story's own headline.
    $this->get('/'.$story->slug.'?ht='.$test->id.'-b')->assertOk()->assertSee('<h1', false)->assertSee('Apele cresc la Sulina');
    $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/'.$story->slug.'?ht='.$test->id.'-b');
    $this->get('/'.$story->slug.'?ht=junk');
    expect($test->refresh()->clicks_b)->toBe(1)->and($test->clicks_a)->toBe(0);

    // Crawlers get the story's own headline and are not counted.
    $views = $test->views_a + $test->views_b;
    $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/')->assertSee('Apele cresc la Sulina')->assertDontSee('?ht=', false);
    expect($test->refresh()->views_a + $test->views_b)->toBe($views);
});

it('keeps headline B on the story when the editor picks it, at the same address', function (): void {
    $story = publishedArticle(['headline' => 'Apele cresc la Sulina']);
    $editor = adminUser(SystemRole::DeskEditor);
    $this->actingAs($editor)->get(route('admin.content.articles.edit', $story->id))->assertSee('form="headline-test-start"', false)->assertSee('Titlul B');
    $this->actingAs($editor)->post(route('admin.fronts.headline-tests.start', $story->id), ['headline_b' => 'Sulina, sub ape']);
    $test = HeadlineTest::query()->sole();

    $this->actingAs($editor)->get(route('admin.content.articles.edit', $story->id))->assertSee('Test de titlu')->assertSee('Sulina, sub ape')->assertSee('Încă prea puține date');
    $this->actingAs($editor)->post(route('admin.fronts.headline-tests.end', $test), ['keep' => 'b'])->assertRedirect();

    $story = Article::query()->findOrFail($story->id);
    expect($story->headline)->toBe('Sulina, sub ape')->and($story->slug)->toBe('apele-cresc-la-sulina')
        ->and($test->refresh()->kept)->toBe('b')->and($test->ended_at)->not->toBeNull();
    $this->get('/apele-cresc-la-sulina')->assertOk()->assertSee('Sulina, sub ape');

    // Ended: a link from before counts nothing.
    $this->get('/apele-cresc-la-sulina?ht='.$test->id.'-a');
    expect($test->refresh()->clicks_a)->toBe(0);
});

it('is for people who arrange the fronts, and only on published stories', function (): void {
    $story = publishedArticle();
    $reporter = adminUser(null, [Permission::ContentCreate]);

    $this->actingAs($reporter)->post(route('admin.fronts.headline-tests.start', $story->id), ['headline_b' => 'Alt titlu'])->assertForbidden();
    $this->actingAs(adminUser(SystemRole::DeskEditor))->post(route('admin.fronts.headline-tests.start', $story->id), ['headline_b' => $story->headline])
        ->assertSessionHasErrorsIn('headlineTest', 'headline_b');
    expect(HeadlineTest::query()->count())->toBe(0);

    // Arranging the fronts without the right to edit the story is not enough to change its headline.
    $arranger = adminUser(null, [Permission::FrontsManage]);
    $this->actingAs($arranger)->post(route('admin.fronts.headline-tests.start', $story->id), ['headline_b' => 'Alt titlu'])->assertForbidden();
    $test = HeadlineTest::query()->create(['article_id' => $story->id, 'headline_a' => $story->headline, 'headline_b' => 'Alt titlu']);
    $this->actingAs($arranger)->post(route('admin.fronts.headline-tests.end', $test), ['keep' => 'b'])->assertForbidden();
    expect(Article::query()->findOrFail($story->id)->headline)->toBe($story->headline);
});

it('says how sure a difference is only once both headlines have enough views', function (): void {
    expect(HeadlineStats::confidence(50, 5, 50, 10))->toBeNull()
        ->and(HeadlineStats::confidence(1000, 50, 1000, 52))->toBeLessThan(0.5)
        ->and(HeadlineStats::confidence(1000, 50, 1000, 90))->toBeGreaterThan(0.99);
});
