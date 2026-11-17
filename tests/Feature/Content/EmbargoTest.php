<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Actions\PublishArticle;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use Carbon\CarbonImmutable;

it('keeps an embargoed story out of the site, feeds, sitemaps and search until its time, then releases it', function (): void {
    $admin = adminUser();
    $article = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Raportul Curții de Conturi', 'slug' => 'raportul-curtii', 'body' => paragraphs('Concluziile raportului.'), 'is_embargo' => true], $admin->id);
    resolve(PublishArticle::class)->handle($article, CarbonImmutable::now()->addHours(6), $admin->id);

    expect($article->refresh()->status)->toBe(ArticleStatus::Scheduled);
    $this->get('/raportul-curtii')->assertNotFound();
    $this->get('/feed')->assertDontSee('Raportul Curții');
    $this->get('/sitemaps/news.xml')->assertDontSee('Raportul Curții');
    $this->get('/cautare?q=raportul')->assertDontSee('Raportul Curții de Conturi');

    $this->travel(7)->hours();
    $this->artisan('content:publish-due')->assertSuccessful();

    expect($article->refresh()->status)->toBe(ArticleStatus::Published);
    $this->get('/raportul-curtii')->assertOk();
});

it('takes a story down by itself at its unpublishing time', function (): void {
    $admin = adminUser();
    $article = publishedArticle(['slug' => 'anunt-cu-termen']);
    $this->actingAs($admin)->put(route('admin.content.articles.update', $article), ['headline' => $article->headline, 'body' => json_encode($article->body), 'genre' => 'news', 'locale' => 'ro', 'intent' => 'save', 'unpublish_at' => now()->addDay()->format('Y-m-d H:i')])->assertSessionHasNoErrors();

    $this->travel(2)->days();
    $this->artisan('content:publish-due')->assertSuccessful();

    expect($article->refresh()->status)->toBe(ArticleStatus::Unpublished)->and($article->unpublish_at)->toBeNull();
    $this->get('/anunt-cu-termen')->assertStatus(410);
});

it('ignores the take-down time and the embargo from writers who may not unpublish or publish', function (): void {
    $reporter = adminUser(SystemRole::Reporter);
    $this->actingAs($reporter)->post(route('admin.content.articles.store'), ['headline' => 'Ciorna mea', 'body' => json_encode(paragraphs('Text.')), 'genre' => 'news', 'locale' => 'ro', 'intent' => 'save', 'is_embargo' => '1', 'unpublish_at' => now()->addDay()->format('Y-m-d H:i')])->assertSessionHasNoErrors();

    $article = Article::query()->firstOrFail();
    expect($article->unpublish_at)->toBeNull()->and($article->is_embargo)->toBeFalse();
});
