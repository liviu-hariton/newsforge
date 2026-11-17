<?php

declare(strict_types=1);

namespace App\Modules\Content\Public;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Models\Author;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Data\SlugMatch;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** An author's page: bio, expertise, contact, profiles and their stories. */
final readonly class AuthorPage implements SlugHandler
{
    public const int PER_PAGE = 20;

    public function __construct(private Articles $articles, private MediaLibrary $media, private SlugRegistry $slugs, private StructuredData $schema) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        $author = Author::query()->find($match->id);
        abort_unless($author instanceof Author && $author->is_active, 404);

        $page = max(1, $request->integer('page', 1));
        $query = new ArticleQuery(locale: $match->locale, authorId: $author->id, limit: self::PER_PAGE, offset: ($page - 1) * self::PER_PAGE);
        $total = $this->articles->count($query);
        abort_if($page > 1 && ($page - 1) * self::PER_PAGE >= $total, 404);

        $photo = $author->photo_media_id === null ? null : $this->media->find($author->photo_media_id, $match->locale);
        $canonical = (string) $this->slugs->url(Author::TYPE, $author->id, $match->locale);
        $text = static fn (string $field): ?string => is_string($v = $author->getTranslation($field, $match->locale, false)) && $v !== '' ? $v : null;

        return response()->view('public.author', [
            'author' => $author,
            'locale' => $match->locale,
            'photo' => $photo,
            'jsonLd' => $this->schema->person($author->name, $canonical, $text('job_title'), $text('bio'), $photo?->fallbacks['square'] ?? null, $author->profiles ?? [], $author->email),
            'stories' => $this->articles->query($query),
            'page' => $page,
            'pages' => (int) max(1, ceil($total / self::PER_PAGE)),
            'canonical' => $canonical,
        ]);
    }
}
