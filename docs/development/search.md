# Search

`Search\Contracts\ArticleSearch` is the only way to search stories: `search(SearchQuery)` returns story ids in rank order (`SearchResult`), `index($articleId)` brings one entry up to date or removes it, `rebuild()` and `drift()` serve the rebuild and the nightly reconciliation. Callers load the stories through `Content\Contracts\Articles::many()`, which returns live stories only, in the given order.

## Engines

`Search\Engines\SearchEngines::current()` picks the engine. PostgreSQL (`PostgresArticleSearch`) is always there and always kept in step, so it is the fallback for the other engines.

- Table `article_search`: one row per live story, with a `tsvector` built in the edition's language (`romanian`, `english`, …; `simple` for languages PostgreSQL has no stemmer for) over `unaccent()`ed text, weighted headline (A), standfirst (B), bylines and tags (C), text (D). Filters: `locale`, `genre`, `category_ids` (the category and its ancestors, so a section filter includes its subsections), `author_ids`, `published_at`.
- Queries use `websearch_to_tsquery` (quotes, `or`, `-word` work). When nothing matches, `word_similarity` on the folded headline (pg_trgm) finds close spellings and the result is marked `approximate`.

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
