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
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use Typesense\Client;
use Typesense\Exceptions\ObjectNotFound;

/**
 * Typesense (PLAN › Search): live stories in a collection reached through an
 * alias, so a rebuild fills a new collection and swaps the alias when done.
 * Typos, prefixes and diacritics are Typesense's own. Normally wrapped by
 * FailoverArticleSearch, which keeps PostgreSQL in step and answers while
 * Typesense is down.
 */
final class TypesenseArticleSearch implements ArticleSearch
{
    /** Story text kept in the index; long enough for any story, short enough for Typesense's limits. */
    private const int TEXT_LIMIT = 60_000;

    private bool $aliasChecked = false;

    public function __construct(
        private readonly Client $client,
        private readonly string $alias,
        private readonly ArticleDocuments $documents,
    ) {}

    public function search(SearchQuery $query): SearchResult
    {
        $text = Str::squish($query->text);
        $perPage = max(1, min($query->perPage, 100));
        $newest = $text === '' || $query->sort === SearchSort::Newest;

        $response = $this->client->getMultiSearch()->perform(['searches' => [[
            'collection' => $this->alias,
            'q' => $text === '' ? '*' : $text,
            'query_by' => 'headline,standfirst,people,text',
            'query_by_weights' => '8,4,2,1',
            'filter_by' => implode(' && ', $this->filters($query)),
            'sort_by' => $newest ? 'published_at:desc' : '_text_match:desc,published_at:desc',
            'offset' => (max(1, $query->page) - 1) * $perPage,
            'limit' => $perPage,
            'include_fields' => 'id',
        ]]]);

        $result = is_array($response['results'] ?? null) ? ($response['results'][0] ?? null) : null;

        if (! is_array($result)) {
            throw new RuntimeException('Typesense returned no result.');
        }

        if (isset($result['error'])) {
            throw new RuntimeException('Typesense search failed: '.(is_string($result['error']) ? $result['error'] : 'unknown error'));
        }

        $ids = [];

        foreach ((array) ($result['hits'] ?? []) as $hit) {
            $id = is_array($hit) && is_array($hit['document'] ?? null) ? ($hit['document']['id'] ?? null) : null;

            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        return new SearchResult($ids, is_numeric($result['found'] ?? null) ? (int) $result['found'] : 0);
    }

    public function index(int $articleId): void
    {
        $this->ensureAlias();
        $document = $this->documents->find($articleId);
        $documents = $this->client->getCollections()->offsetGet($this->alias)->getDocuments();

        if (! $document instanceof ArticleDocument) {
            try {
                $documents->offsetGet((string) $articleId)->delete();
            } catch (ObjectNotFound) {
                // Already gone.
            }

            return;
        }

        $documents->upsert($this->document($document));
    }

    public function rebuild(): int
    {
        $collection = $this->alias.'_'.now()->format('YmdHis').'_'.Str::lower(Str::random(4));
        $collections = $this->client->getCollections();
        $collections->create($this->schema($collection));
        $count = 0;

        try {
            $this->documents->each(function (array $documents) use ($collections, $collection, &$count): void {
                $batch = array_map($this->document(...), $documents);
                $results = $collections->offsetGet($collection)->getDocuments()->import($batch, ['action' => 'upsert']);

                foreach (is_array($results) ? $results : [] as $result) {
                    if (is_array($result) && ($result['success'] ?? false) !== true) {
                        throw new RuntimeException('Typesense refused a story: '.(is_string($result['error'] ?? null) ? $result['error'] : 'unknown error'));
                    }
                }

                $count += count($batch);
            });
        } catch (Throwable $throwable) {
            $collections->offsetGet($collection)->delete();

            throw $throwable;
        }

        // The swap: searches move to the new collection at once.
        $this->client->getAliases()->upsert($this->alias, ['collection_name' => $collection]);
        $this->aliasChecked = true;

        foreach ($collections->retrieve() as $existing) {
            $name = is_array($existing) && is_string($existing['name'] ?? null) ? $existing['name'] : null;

            // Only collections this alias created (alias_YYYYmmddHHiiss_xxxx): another install's alias may share the prefix.
            if ($name !== null && $name !== $collection && preg_match('/^'.preg_quote($this->alias, '/').'_\d{14}_[a-z0-9]{4}$/', $name) === 1) {
                $collections->offsetGet($name)->delete();
            }
        }

        return $count;
    }

    public function drift(): array
    {
        $this->ensureAlias();
        $stored = [];

        foreach (explode("\n", $this->client->getCollections()->offsetGet($this->alias)->getDocuments()->export(['include_fields' => 'id,checksum'])) as $line) {
            $row = json_decode($line, true);

            if (is_array($row) && is_numeric($row['id'] ?? null)) {
                $stored[(int) $row['id']] = is_string($row['checksum'] ?? null) ? $row['checksum'] : '';
            }
        }

        $drift = [];

        $this->documents->each(function (array $documents) use (&$stored, &$drift): void {
            foreach ($documents as $document) {
                if (($stored[$document->id] ?? null) !== $document->checksum()) {
                    $drift[] = $document->id;
                }

                unset($stored[$document->id]);
            }
        });

        return [...$drift, ...array_keys($stored)];
    }

    /** @return array<string, mixed> */
    public function schema(string $name): array
    {
        return [
            'name' => $name,
            'fields' => [
                ['name' => 'headline', 'type' => 'string'],
                ['name' => 'standfirst', 'type' => 'string', 'optional' => true],
                ['name' => 'people', 'type' => 'string', 'optional' => true],
                ['name' => 'text', 'type' => 'string', 'optional' => true],
                ['name' => 'locale', 'type' => 'string', 'facet' => true],
                ['name' => 'genre', 'type' => 'string', 'facet' => true],
                ['name' => 'category_ids', 'type' => 'int32[]', 'facet' => true, 'optional' => true],
                ['name' => 'author_ids', 'type' => 'int32[]', 'facet' => true, 'optional' => true],
                ['name' => 'is_premium', 'type' => 'bool'],
                ['name' => 'published_at', 'type' => 'int64', 'sort' => true],
                ['name' => 'checksum', 'type' => 'string', 'index' => false, 'optional' => true],
            ],
            'default_sorting_field' => 'published_at',
        ];
    }

    /** @return array<string, mixed> */
    public function document(ArticleDocument $document): array
    {
        return array_filter([
            'id' => (string) $document->id,
            'headline' => $document->headline,
            'standfirst' => $document->standfirst,
            'people' => implode(' ', [...$document->authors, ...$document->tags]),
            'text' => mb_substr($document->text, 0, self::TEXT_LIMIT),
            'locale' => $document->locale,
            'genre' => $document->genre,
            'category_ids' => $document->categoryIds,
            'author_ids' => $document->authorIds,
            'is_premium' => $document->isPremium,
            'published_at' => $document->publishedAt->getTimestamp(),
            'checksum' => $document->checksum(),
        ], static fn (mixed $value): bool => ! in_array($value, [null, '', []], true));
    }

    /** Creates an empty collection behind the alias the first time the newsroom indexes. */
    private function ensureAlias(): void
    {
        if ($this->aliasChecked) {
            return;
        }

        try {
            $this->client->getAliases()->offsetGet($this->alias)->retrieve();
        } catch (ObjectNotFound) {
            $collection = $this->alias.'_'.now()->format('YmdHis').'_'.Str::lower(Str::random(4));
            $this->client->getCollections()->create($this->schema($collection));
            $this->client->getAliases()->upsert($this->alias, ['collection_name' => $collection]);
        }

        $this->aliasChecked = true;
    }

    /** @return list<string> */
    private function filters(SearchQuery $query): array
    {
        $filters = ['locale:=`'.str_replace('`', '', $query->locale).'`'];

        if ($query->categoryId !== null) {
            $filters[] = 'category_ids:='.$query->categoryId;
        }

        if ($query->authorId !== null) {
            $filters[] = 'author_ids:='.$query->authorId;
        }

        if ($query->genre !== null) {
            $filters[] = 'genre:=`'.str_replace('`', '', $query->genre).'`';
        }

        if ($query->since instanceof CarbonImmutable) {
            $filters[] = 'published_at:>='.$query->since->getTimestamp();
        }

        return $filters;
    }
}
