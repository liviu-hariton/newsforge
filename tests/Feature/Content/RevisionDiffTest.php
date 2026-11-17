<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleRevision;
use App\Modules\Content\Support\TextDiff;

it('shows the words a save changed, against the version before and the current one', function (): void {
    $admin = adminUser();
    $article = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Apele cresc la Sulina', 'body' => paragraphs('Nivelul a crescut cu 40 cm.', 'Pompierii verifică digurile.')], $admin->id);
    resolve(SaveArticle::class)->handle($article->refresh(), ['headline' => 'Apele cresc la Sulina și Crișan', 'body' => paragraphs('Nivelul a crescut cu 60 cm.', 'Pompierii verifică digurile.', 'Primăria a deschis un adăpost.')], $admin->id);
    $revision = ArticleRevision::query()->where('article_id', $article->id)->latest('id')->firstOrFail();

    $this->actingAs($admin)->get(route('admin.content.articles.diff', [$article, $revision]))->assertOk()
        ->assertSee('<ins> și Crișan</ins>', false)
        ->assertSee('<del>40</del><ins>60</ins>', false)
        ->assertSee('<ins>Primăria a deschis un adăpost.</ins>', false);

    $first = ArticleRevision::query()->where('article_id', $article->id)->oldest('id')->firstOrFail();
    $this->actingAs($admin)->get(route('admin.content.articles.diff', [$article, $first, 'against' => 'current']))->assertOk()->assertSee('<ins>60</ins>', false);
});

it('pairs edited paragraphs and keeps unchanged ones as they are', function (): void {
    $diff = TextDiff::paragraphs("Unu doi trei.\nPatru.", "Unu doi patru.\nPatru.");

    expect($diff)->toBe([[['eq', 'Unu doi '], ['del', 'trei.'], ['ins', 'patru.']], [['eq', 'Patru.']]]);
});

it('keeps the history of other stories private', function (): void {
    $writer = adminUser(SystemRole::Reporter);
    $article = resolve(SaveArticle::class)->handle(new Article, ['headline' => 'Ancheta', 'body' => paragraphs('Text.')], adminUser()->id);
    $revision = ArticleRevision::query()->where('article_id', $article->id)->firstOrFail();

    $this->actingAs($writer)->get(route('admin.content.articles.diff', [$article, $revision]))->assertForbidden();
});

it('compares very long texts without building a huge table', function (): void {
    $old = implode("\n", array_map(static fn (int $i): string => 'Rândul '.$i, range(1, 3000)));
    $new = implode("\n", array_map(static fn (int $i): string => 'Linia '.$i, range(1, 3000)));
    $started = microtime(true);

    $diff = TextDiff::paragraphs($old, $new);

    expect(microtime(true) - $started)->toBeLessThan(2.0)->and($diff)->not->toBeEmpty();
    expect(TextDiff::paragraphs("Unu.\n".$old."\nDoi.", "Unu.\n".$old."\nTrei."))->toHaveCount(3002);
});
