# Search

Readers search the archive at `/cautare` (or `/search`; in another edition, `/en/search`). The **Caută** link in the site header leads there.

## What readers can do

- Search by any word in a story: the headline, the standfirst, the bylines, the tags and the full text. Diacritics do not matter (*judetului* finds *județului*) and Romanian word forms are matched (*pontoane* finds *pontoanele*).
- Narrow the results by **section** (including its subsections), **author**, **story type** and **period** (last 24 hours, week, month or year).
- Sort by **relevance** or by **date**.
- When nothing matches exactly, the page offers stories with a similar headline, for typos.

Results show the headline, the standfirst, the section, the authors and the date. **A premium story is found by its full text, but its text never appears in the results**: readers see only the headline and standfirst, as on any list.

Only published stories are searchable. A draft, a scheduled or embargoed story, or one that was taken down never appears; a story leaves the results as soon as it is taken down. The search pages are not indexed by search engines.

## Keeping the index up to date

Every time a story is published, edited, corrected or taken down, its entry in the search index is updated within seconds. Two scheduled tasks (**System → Scheduled tasks**) make sure nothing is missed:

- **Bring search up to date with changed stories** (every minute) sends whatever has not reached the index yet, for example while the search engine was unavailable.
- **Check the search index** (every night at 03:30) compares the index with the published stories and sends again whatever is missing or out of date, for example after a section or an author was renamed.

To rebuild the whole index by hand, run `php artisan search:rebuild` on the server. Search keeps answering from the old index until the new one is complete.

## Choosing the search engine

**Settings → Search** (permission *Manage settings*) chooses what the site searches with:

- **PostgreSQL**: the site's own database. Needs nothing else and is enough for tens of thousands of stories.
- **Typesense**: a separate search server (or a cluster of three), faster on large archives and more forgiving of typos and partial words. PostgreSQL is always kept up to date alongside it: if Typesense stops answering, searches move to PostgreSQL within a second and go back once it recovers. Readers never see an empty search.

To connect Typesense, enter the address of each node (one per line), an API key that can create collections and aliases, write documents and search, and a name for the index (each Newsforge install that shares a Typesense cluster needs its own). **Test the connection** checks every step; the settings are saved only if the test passes. The API key is stored encrypted and never shown again; leave the field empty to keep it. If you change the node addresses, enter the key again.

After saving, Newsforge builds the Typesense index in the background. Until it is ready, PostgreSQL keeps answering; the **Status** card shows which engine answers right now and how many changes are waiting to reach the index. **Rebuild the index** starts a fresh build at any time.
