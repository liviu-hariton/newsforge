<?php

declare(strict_types=1);

use App\Modules\Content\Actions\PublishArticle;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Actions\SaveAuthor;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;

/**
 * A TipTap document of plain paragraphs.
 *
 * @return array<string, mixed>
 */
function paragraphs(string ...$texts): array
{
    return ['type' => 'doc', 'content' => array_map(static fn (string $text): array => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]], $texts)];
}

/**
 * @param  array<string, mixed>  $data
 */
function publishedArticle(array $data = []): Article
{
    $article = resolve(SaveArticle::class)->handle(new Article, $data + [
        'headline' => 'Apele Dunării au crescut cu 40 cm într-o noapte',
        'standfirst' => 'Pompierii au început evacuarea preventivă la Mila 23.',
        'body' => paragraphs('Primul paragraf.', 'Al doilea paragraf.'),
    ]);

    return resolve(PublishArticle::class)->handle($article);
}

function newAuthor(string $name, ?int $userId = null): Author
{
    return resolve(SaveAuthor::class)->handle(new Author, ['name' => $name, 'user_id' => $userId]);
}
