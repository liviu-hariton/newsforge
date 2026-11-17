# Cookies and consent

Newsforge asks readers before anything beyond the strictly necessary starts (GDPR and the ePrivacy rules). There is nothing to configure: the banner lists only what your site actually uses.

## What readers see

Until a reader chooses, a small banner sits at the bottom of every page, without blocking it (**Cookies, briefly**). It lists:

- **Necessary**, always on: the session, the reader's account, form protection, the count of free stories read and the choice itself.
- **External content**: videos, posts and maps placed in stories. Without consent they show a placeholder and load on a click; with consent they load at once.
- **Advertising**, only when you run ads: no ad of any kind loads without it.
- **Anonymous measurement**, once visit counting is switched on.

**Refuse all** and **Accept all** have the same size and weight; **Save my choice** keeps the boxes the reader ticked. Every page's footer links to **Cookie settings** (`/cookie-uri`, `/cookies` in English), where readers change their choice and read what each category means.

The choice is kept on the reader's device for six months, then the reader is asked again. Newsforge never sends it anywhere.

## For developers

A module that needs consent registers a purpose with `App\Modules\Platform\Contracts\Consent` (a key, its wording, and whether anything uses it now) and checks `granted('<key>')` before loading. The page's `<html data-consent="…">` lists the granted purposes for scripts.
