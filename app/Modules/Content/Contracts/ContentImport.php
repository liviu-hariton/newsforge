<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Data\ImportedArticle;
use App\Modules\Content\Data\ImportedAuthor;
use App\Modules\Content\Data\ImportedPage;

/**
 * Stories, pages and authors brought from another system (the WordPress
 * importer). Bodies come as HTML and are kept only as far as Newsforge's
 * blocks go; published items keep their original dates. A slug another
 * record holds gets a number. Nothing here sends anything to readers.
 */
interface ContentImport
{
    /** The records' types in the slug registry. */
    public const string ARTICLE = 'article';

    public const string PAGE = 'page';

    public const string AUTHOR = 'author';

    /** The author's id: an existing author with the same e-mail address or slug, or a new one. */
    public function author(ImportedAuthor $author): int;

    /** The new story's id. */
    public function article(ImportedArticle $article): int;

    /** The new page's id. */
    public function page(ImportedPage $page): int;

    /** The record's current path in the edition (for redirects from the old address), or null when it has none. */
    public function path(string $type, int $id, string $locale): ?string;
}
