# Public addresses

Every public path resolves through the slug registry (`Taxonomy\Contracts\SlugRegistry`, table `slugs`): one row per path and edition, with the record that owns it (`sluggable_type`, `sluggable_id`) and whether it is that record's current path.

- `claim($type, $id, $locale, $path)` makes a path the record's current one. Its previous path stays with `is_current = false` and answers 301. Another record's current path cannot be taken (`SlugTaken`); another record's old path can, and its redirect goes.
- `redirect($type, $id, $locale, $path)` records an old address (an imported site's permalink) that answers 301 to the record's current path; it never takes a path from another record.
- `retire($type, $id)` drops a record's current paths: its old addresses answer 410.
- `isAvailable()` checks a path without claiming it (forms). Reserved first segments come from `config('newsforge.reserved_paths')` plus every interface locale, which prefix the editions.
- `url()` / `urls()` build absolute URLs with the edition prefix; `urls()` gives every edition for hreflang, the default first.

`Taxonomy\Http\Controllers\PublicPathController` takes every path no other route claims (it registers after all modules boot). It strips an enabled edition prefix (`/en/…`), resolves the rest and hands the match to the module registered for its type in `Taxonomy\Contracts\SlugHandlers`:

```php
$this->app->make(SlugHandlers::class)->register('article', ArticlePage::class);   // implements SlugHandler
$this->app->make(SlugHandlers::class)->register(SlugHandlers::HOME, HomeController::class); // "/", "/en"
```

Categories nest the slugs of their ancestors (`sport/fotbal`); `SyncCategorySlugs` re-claims a subtree after a rename, a slug change or a move. Tags, topics, articles and pages are flat (`/alegeri-2028`). Other modules read terms through `Taxonomy\Contracts\Terms` and report how many records use a term through a `TermUsage` registered in `TermUsages` (it blocks deleting a category that still has stories and fills the counts in the lists).

Editions: `Platform\Contracts\Editions` (`default()`, `enabled()`, `prefix()`, `current()`), stored in `EditionSettings`.

## Module sections under reserved words

Some modules own a whole section under a reserved first segment instead of claiming slugs: listings answer at `/evenimente`, `/anunturi`, `/joburi` (and `/events`, `/classifieds`, `/jobs`, per interface language, in every edition) through their own routes (`Listings\Support\ListingPages`). A listing's path is `{section}/{id}-{slug}`: the id finds it, and any other slug redirects (301) to the current one, so a title change needs no slug history. An expired or removed listing answers 410. Posting without an account is at `{section}/adauga` (`/new`), and the private page of such a listing at `/listings/manage/{id}/{hash}`, the same in every language.

## Feeds and Markdown versions

The resolver understands two suffixes on any resolved path:

- `…/feed` (or `/feed`, `/en/feed` for an edition) renders the RSS of that page through the handler registered for `SlugHandlers::FEED` (`Distribution\Feeds\FeedPage`). It receives the page's own match, so it knows whether it is the home page, a category, a tag, a topic or an author. Feed items carry the headline, link, authors and standfirst, never the story text.
- `….md` sets the request attribute `SlugHandlers::MARKDOWN` and resolves the path without the suffix. Handlers that have a Markdown version (stories and standing pages) answer `text/markdown` with a `Link: <…>; rel="canonical"` header pointing at the HTML page. A request with `Accept: text/markdown` gets the same answer at the plain address (`Vary: Accept`). The story's Markdown goes through the same `AccessPolicy` decision as the page, so a premium story gives only its teaser.

An old path with either suffix redirects (301) to the current path with the same suffix.

## Structured data

JSON-LD comes only from `Distribution\Contracts\StructuredData`: `article()` (with `ArticleMarkup`), `home()`, `collection()`, `person()`, `organization()`, `event()` (with `EventMarkup`) and `jobPosting()` (with `JobMarkup`). Handlers pass its graphs to the layout as `jsonLd`. A property is written only when it has a real value; a premium story gets `isAccessibleForFree: false` and a `hasPart` that names the gated element. The organisation's trust properties (`ethicsPolicy`, `correctionsPolicy`, `ownershipFundingInfo`, `masthead` and the rest) come from the standing pages with a trust role.

## Files for crawlers

`Distribution/Routes/web.php` serves `robots.txt`, `llms.txt`, `sitemap.xml`, `sitemaps/news.xml`, `sitemaps/{articles|sections|pages|listings}-{locale}-{n}.xml`, `.well-known/tdmrep.json`, `.well-known/security.txt` and the IndexNow key file, outside the `web` middleware group (no session, no cookies). None of them may exist as a file in `public/`: a test checks that nothing in `public/` shadows a route. Sitemaps are cached for an hour (the news sitemap for ten minutes) and only files the index lists are built. Story events (`ArticlePublished`, `ArticleEdited`, `ArticleCorrected`, `ArticleUnpublished`) clear the cache and queue the story's address for IndexNow (table `indexnow_pending`); the `distribution:indexnow` task sends the queue every five minutes, in production only.


## Error pages

An address that resolves to nothing answers 404 with the newsroom's own page: the header and footer, a search box and a link to the front page, in the edition's language. Every other error has its own plain-language page too (`resources/views/errors/`, one shared template, the words in `lang/{ro,en}/public.php` under `errors`). Error pages are `noindex, follow`.

They never depend on the database: when the newsroom cannot be read (the database is down, the install has not run), the same page renders without the header, footer and cookie banner, and the failure is reported to the log.
