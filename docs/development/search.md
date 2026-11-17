# Search

`Search\Contracts\ArticleSearch` is the only way to search stories: `search(SearchQuery)` returns story ids in rank order (`SearchResult`), `index($articleId)` brings one entry up to date or removes it, `rebuild()` and `drift()` serve the rebuild and the nightly reconciliation. Callers load the stories through `Content\Contracts\Articles::many()`, which returns live stories only, in the given order.

## Engines

`Search\Engines\SearchEngines::current()` picks the engine. PostgreSQL (`PostgresArticleSearch`) is always there and always kept in step, so it is the fallback for the other engines.

- Table `article_search`: one row per live story, with a `tsvector` built in the edition's language (`romanian`, `english`, …; `simple` for languages PostgreSQL has no stemmer for) over `unaccent()`ed text, weighted headline (A), standfirst (B), bylines and tags (C), text (D). Filters: `locale`, `genre`, `category_ids` (the category and its ancestors, so a section filter includes its subsections), `author_ids`, `published_at`.
- Queries use `websearch_to_tsquery` (quotes, `or`, `-word` work). When nothing matches, `word_similarity` on the folded headline (pg_trgm) finds close spellings and the result is marked `approximate`.

### Typesense

`TypesenseArticleSearch` keeps the stories in a collection reached through an alias (`SearchSettings::$collection`). `rebuild()` fills a new collection, swaps the alias and deletes the older collections with the same prefix; `index()` creates the first collection behind the alias when there is none. Fields: `headline`, `standfirst`, `people` (bylines and tags), `text` (the first 60,000 characters), `locale`, `genre`, `category_ids`, `author_ids`, `is_premium`, `published_at` (sort), `checksum` (not indexed).

`SearchEngines::current()` returns `FailoverArticleSearch` (Typesense first, PostgreSQL behind a `CircuitBreaker`: three failures within a minute open it for 30 seconds) only once `SearchSettings::$built_for` matches the connection's fingerprint (nodes and alias, not the key). Until then, and whenever the driver is PostgreSQL, PostgreSQL answers alone. Every index write goes to PostgreSQL first, so the fallback is never stale.

`SaveSearchSettings` runs `TestSearchConnection` (each node's health, the key, create/write/search/alias, cleanup) and saves only when it passes; a new fingerprint queues `RebuildSearch`, which runs `RebuildSearchIndex` and sets `built_for` when done. The first values can come from `SEARCH_DRIVER` and `TYPESENSE_*` in `.env` (read once, by the settings migration).

Tests never reach a server: `Tests\Fixtures\FakeTypesense` is a Guzzle handler that answers by method and path and records the requests. Give it closures, not `Response` objects, for routes called more than once (a response body can be read only once).

## Where the text comes from

The Search module reads stories through `Content\Contracts\ArticleDocuments` (`find()`, `each()`), which return live stories only as `Content\Data\ArticleDocument`. `ArticleDocument::checksum()` covers everything the index holds; `drift()` compares it with the stored checksum.

## The outbox

`ArticlePublished`, `ArticleEdited`, `ArticleCorrected` and `ArticleUnpublished` add the story to `search_outbox` and dispatch `ProcessSearchOutbox` after the commit. Failures stay in the outbox with a growing delay (up to an hour); `search:outbox` runs every minute as a safety net and `search:reconcile` at 03:30 sends again whatever drifted.

## Snippets and access

Results render the headline and standfirst from `ArticleSummary` only, highlighted by `Search\Support\Highlighter`. The body is indexed but never returned, so premium text cannot leak through a result.

## Commands

| Command | What it does |
|---|---|
| `search:rebuild` | Rebuilds the index in one transaction (readers see the old one until it commits) |
| `search:reconcile` | Sends missing, stale and left-over entries to the outbox |
| `search:outbox` | Applies the pending changes |
