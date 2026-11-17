<?php

declare(strict_types=1);

namespace App\Modules\Search\Engines;

use App\Modules\Content\Contracts\ArticleDocuments;
use App\Modules\Content\Data\ArticleDocument;
use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Data\SearchQuery;
use App\Modules\Search\Data\SearchResult;
use App\Modules\Search\Data\SearchSort;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

/**
 * PostgreSQL full-text search: each edition's stemmer over unaccented text
 * (comma-below and cedilla letters fold alike), headline above standfirst,
 * bylines and tags above the text; trigram similarity on the headline when
 * nothing matches, for typos.
 */
final readonly class PostgresArticleSearch implements ArticleSearch
{
    /** Text search configurations by edition; anything else is indexed without stemming. */
    private const array CONFIGS = ['ro' => 'romanian', 'en' => 'english', 'de' => 'german', 'fr' => 'french', 'es' => 'spanish', 'it' => 'italian', 'hu' => 'hungarian'];

    /** pg_trgm word similarity: the query against the closest run of words in the headline. */
    private const float TYPO_SIMILARITY = 0.45;

    public function __construct(private ConnectionInterface $db, private ArticleDocuments $documents) {}

    public static function config(string $locale): string
    {
        return self::CONFIGS[$locale] ?? 'simple';
    }

    public function search(SearchQuery $query): SearchResult
    {
        $text = Str::squish($query->text);
        $perPage = max(1, min($query->perPage, 100));
        $offset = (max(1, $query->page) - 1) * $perPage;
        $config = self::config($query->locale);
        $approximate = false;

        if ($text === '') {
            $base = $this->filtered($query)->latest('published_at');
        } else {
            $base = $this->filtered($query)->whereRaw('document @@ websearch_to_tsquery(?::regconfig, unaccent(?))', [$config, $text]);
            $base = $query->sort === SearchSort::Newest
                ? $base->latest('published_at')
                : $base->orderByRaw('ts_rank_cd(document, websearch_to_tsquery(?::regconfig, unaccent(?)), 32) DESC', [$config, $text])->latest('published_at');

            if (! (clone $base)->exists()) {
                $approximate = true;
                $base = $this->filtered($query)
                    ->whereRaw('word_similarity(lower(unaccent(?)), headline_folded) >= ?', [$text, self::TYPO_SIMILARITY])
                    ->orderByRaw('word_similarity(lower(unaccent(?)), headline_folded) DESC', [$text])
                    ->latest('published_at');
            }
        }

        $total = (clone $base)->count();
        $ids = [];

        foreach ($base->offset($offset)->limit($perPage)->pluck('article_id') as $id) {
            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        return new SearchResult($ids, $total, $approximate && $total > 0);
    }

    public function index(int $articleId): void
    {
        $document = $this->documents->find($articleId);

        if (! $document instanceof ArticleDocument) {
            $this->db->table('article_search')->where('article_id', $articleId)->delete();

            return;
        }

        $this->write($document);
    }

    public function rebuild(): int
    {
        // One transaction: readers keep seeing the old index until the new one is complete.
        return $this->db->transaction(function (): int {
            $this->db->table('article_search')->delete();
            $count = 0;

            $this->documents->each(function (array $documents) use (&$count): void {
                foreach ($documents as $document) {
                    $this->write($document);
                    $count++;
                }
            });

            return $count;
        });
    }

    public function drift(): array
    {
        $stored = $this->db->table('article_search')->pluck('checksum', 'article_id')->all();
        $drift = [];

        $this->documents->each(function (array $documents) use (&$stored, &$drift): void {
            foreach ($documents as $document) {
                if (($stored[$document->id] ?? null) !== $document->checksum()) {
                    $drift[] = $document->id;
                }

                unset($stored[$document->id]);
            }
        });

        // Rows left over belong to stories that are no longer live.
        foreach (array_keys($stored) as $orphan) {
            $drift[] = (int) $orphan;
        }

        return $drift;
    }

    private function write(ArticleDocument $document): void
    {
        $config = self::config($document->locale);

        $this->db->statement(
            'INSERT INTO article_search (article_id, locale, genre, is_premium, published_at, headline_folded, checksum, indexed_at, category_ids, author_ids, document)
             VALUES (?, ?, ?, ?, ?, lower(unaccent(?)), ?, now(), ?::integer[], ?::integer[],
                 setweight(to_tsvector(?::regconfig, unaccent(?)), \'A\') || setweight(to_tsvector(?::regconfig, unaccent(?)), \'B\')
                 || setweight(to_tsvector(?::regconfig, unaccent(?)), \'C\') || setweight(to_tsvector(?::regconfig, unaccent(?)), \'D\'))
             ON CONFLICT (article_id) DO UPDATE SET locale = EXCLUDED.locale, genre = EXCLUDED.genre, is_premium = EXCLUDED.is_premium,
                 published_at = EXCLUDED.published_at, headline_folded = EXCLUDED.headline_folded, checksum = EXCLUDED.checksum,
                 indexed_at = EXCLUDED.indexed_at, category_ids = EXCLUDED.category_ids, author_ids = EXCLUDED.author_ids, document = EXCLUDED.document',
            [
                $document->id, $document->locale, $document->genre, $document->isPremium, $document->publishedAt, mb_substr($document->headline, 0, 400), $document->checksum(),
                '{'.implode(',', $document->categoryIds).'}', '{'.implode(',', $document->authorIds).'}',
                $config, $document->headline, $config, $document->standfirst, $config, implode(' ', [...$document->authors, ...$document->tags]), $config, mb_substr($document->text, 0, 500_000),
            ],
        );
    }

    private function filtered(SearchQuery $query): Builder
    {
        $builder = $this->db->table('article_search')->select('article_id')->where('locale', $query->locale);

        if ($query->categoryId !== null) {
            $builder->whereRaw('category_ids @> ARRAY[?]::integer[]', [$query->categoryId]);
        }

        if ($query->authorId !== null) {
            $builder->whereRaw('author_ids @> ARRAY[?]::integer[]', [$query->authorId]);
        }

        if ($query->genre !== null) {
            $builder->where('genre', $query->genre);
        }

        if ($query->since instanceof CarbonImmutable) {
            $builder->where('published_at', '>=', $query->since);
        }

        return $builder;
    }
}
