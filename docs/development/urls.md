# Public addresses

Every public path resolves through the slug registry (`Taxonomy\Contracts\SlugRegistry`, table `slugs`): one row per path and edition, with the record that owns it (`sluggable_type`, `sluggable_id`) and whether it is that record's current path.

- `claim($type, $id, $locale, $path)` makes a path the record's current one. Its previous path stays with `is_current = false` and answers 301. Another record's current path cannot be taken (`SlugTaken`); another record's old path can, and its redirect goes.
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
