# Changelog

Notable changes to Newsforge, newest first. The format follows [Keep a Changelog](https://keepachangelog.com), and versions follow [Semantic Versioning](https://semver.org) from 1.0.

## Unreleased

### Added

- The project website's own code (`app/Website`, on only with `NEWSFORGE_WEBSITE=true`): the documentation in `docs/` published at `/docs` with a guide list, heading anchors and a Markdown copy of each page, and `php artisan website:build` for newsforge.eu's first content in English and Romanian.
- A logo for the dark theme (`logo_dark_path` in the newsroom settings), shown when the page is dark.
- Tips → Settings can switch the tip page off: it answers "not found" and the footer no longer links to it.
- newsforge.eu opens with its own front page (the design system's `ScreenSite`): the four verbs of a newsroom's day, drawings of the planning board, the story editor, live coverage and the membership prompt with the invented demo newsroom's content, the newsroom and developer sides, Europe's rules and the site's latest stories, in English and Romanian. The words are in `lang/{en,ro}/website.php`.
- Error pages in the newsroom's look instead of the framework's: a missing page offers search and the way to the front page, and each error (403, 404, 410, 419, 429, 500, 503 and the rest) says in plain words what happened and what to do, in each edition's language. They render without the header and footer when the database cannot be read, and are kept out of search indexes.
- Settings → Newsroom: the name, a tagline per language edition, the logo and the dark-theme logo (PNG, JPEG or WebP), the publisher's legal name and contact details, profiles elsewhere and the *Published with Newsforge* credit, all editable in the admin. Until now they could only be set from code. An existing tagline becomes the main edition's.
- A demo install (`NEWSFORGE_DEMO=true`) answers every request with `X-Robots-Tag: noindex, nofollow` and serves a `robots.txt` that disallows everything; `docs/deployment.md` describes running one beside a live site.
- A demo install (`NEWSFORGE_DEMO=true`) builds a shared owner and a shared reader with the demo newsroom, and every page (public site, sign-in screens and admin) says the newsroom is invented and rebuilt every night, with one-click sign-ins and the credentials to type. The shared owner needs no two-factor authentication there. The demo refuses the changes that would lock the next visitor out: passwords, e-mail addresses, two-factor, staff accounts, integrations and keys, storage, search, the scheduler, and the newsroom, SEO and reader settings. Other installs are unchanged.
- Settings → Readers can switch reader accounts off, for a site that wants none. Nobody can sign in or open an account, and the account pages answer "not found". Comments stay visible without new ones, polls show their choices without voting, and Save and Follow disappear. Memberships, the meter and the registration wall step aside, members-only stories stay locked, and only the newsroom posts listings. Existing accounts are kept. Accounts cannot be switched off while a membership is still running.
- A monthly donation can be given without an account while reader accounts are off. Its card is kept only for that gift and deleted when the gift stops. Every monthly gift's e-mail links to the gift's own page, where the donor stops it; a donor who lost the e-mail can ask for a new link on the donation page.
- newsforge.eu showcases the demo: *Try the demo* leads the front page, a section shows Gazeta Deltei's front page with a way into the newspaper and one into the newsroom, each with its shared sign-in, and the main menu links to it. A fresh `website:build` adds the menu link; the live site gets it in the admin.
- newsforge.eu's footer offers *Buy me a beer*, a plain link to buymeacoffee.com that loads nothing from there; the site's privacy page says so. Other installs are unchanged.
- Links to GitHub carry the GitHub mark, in the link's own colour: in menus, the footer, buttons and story text.
- The documentation at `/docs` gets an *On this page* list of the guide's sections on wide screens, the section being read marked in it, dark code blocks with the language and a copy button, and the current guide highlighted and scrolled into view in the guide list.
- AI features on the newsroom's own provider account (Settings → AI): OpenAI, Anthropic, Gemini, Mistral, Groq, DeepSeek, xAI, OpenRouter or any OpenAI-compatible endpoint, connected in Settings → Integrations, plus a demo provider that sends nothing. Each feature is off until switched on and has its own provider, model, fallback, and daily and monthly budget counted from a price table; a test bench tries a feature on a sample first. Only call metadata is kept (feature, model, tokens, cost, time), never the text sent or received; an alert at 80% of a monthly budget. First feature: in the story editor's SEO tab, proposals for the search title, search description and standfirst, which the editor picks or ignores. A kept proposal is recorded with the feature, model and the person who saved it (AI Act Art. 50). New permission: *Set up the AI features*.
- REST API v1 (Settings → API and webhooks): keys that act as the person who made them, with read and write rights per resource; live articles, sections, tags, topics, authors, pages, listings and images, filtered and paged; drafts and images sent in; members-only text only for keys given the full text. The OpenAPI 3.1 document and a Postman collection are generated from the API. Signed webhooks (`article.published`, `.updated`, `.corrected`, `.unpublished`) with retries, a delivery log, a test ping and automatic switch-off after repeated failures. New permission: *Manage API keys and webhooks*.
- Import from WordPress (Settings → Import from WordPress, or `php artisan newsforge:import-wordpress`): from an export file or the site's REST API, posts, pages, authors, categories, tags, images, galleries, embeds and comments, with the original dates and 301 redirects from the old addresses. Runs on the queue with progress, can be stopped, and brings only what is new when run again. Commenters' e-mail addresses are not kept.
- Listings: events, classifieds and jobs, posted by readers with a confirmed account or by the newsroom. Approval before anything goes up, payment after approval when the newsroom charges (invoiced like memberships), promotion, renewal, hourly expiry with reminders, the contact relay (messages and job applications by e-mail, nothing kept), an events calendar and `.ics` downloads, `Event` and `JobPosting` markup, the listings sitemap, reports for everyone and statements of reasons (DSA Art. 16 and 17), and the figures in the transparency report.
- Planning: link an item to an event; the published story appears on the event's page.
- Laravel 13 application on PHP 8.5 and PostgreSQL 18, with the `citext`, `unaccent`, `pg_trgm` and `ltree` extensions.
- The 23 business modules as skeletons (Platform, Content, Taxonomy, Media, Editorial, Planning, Live, Fronts, Audience, Membership, Newsletters, Comments, Engagement, Listings, Ads, Search, Distribution, Trust, Tips, Contacts, Ai, Analytics, Import), with architecture tests that enforce their boundaries.
- Quality gates in one command, `composer check`, run by git hooks before every push and before every release.
- The admin interface: Tabler compiled with Newsforge's design tokens (verdigris accent, ink-and-paper neutrals, IBM Plex Sans), light and dark themes, and the component kit at `/admin/kit` in development.
- Self-hosted fonts (IBM Plex Sans, IBM Plex Mono, Source Serif 4), subset with the Romanian comma-below letters.
- Roles and permissions: a fixed permission catalog, twelve default newsroom roles the owner can adjust, and protection against handing out more access than you hold.
- The install wizard at `/install` (setup token, server check, database, owner account) and `php artisan newsforge:install`; `php artisan newsforge:check` reports what a server still needs.
- Settings → Scheduled tasks: every recurring task with its next and last run, history, run now, pause all, change or reset a schedule, and tasks of your own. The dashboard warns when the scheduler isn't running.
- Settings → Users and Roles: invite staff by email, assign roles, reset a colleague's two-factor authentication, and adjust what each role may do.
- Staff sign-in at `/admin` with two-factor authentication required, password reset, and an account and security page.
- A holding page at `/` until the public theme arrives, kept out of search indexes.

### Fixed

- Editing a menu (Fronts → Menus) failed with a server error: the screen's title was never set.
- The dashboard and Settings → Scheduled tasks no longer say the scheduler has never run when the cache is Redis: Redis hands the heartbeat back as a string, which was not read. The suggested crontab line names the install's `current` folder instead of one release's folder.
- On phones, the header's search and account links stay side by side as icons instead of stacking under each other beside a wide logo.
- The footer's bottom rule lines up with the text column instead of running into the page margins.
- `app:preflight` compares `APP_LOCALE` and `APP_FALLBACK_LOCALE` with the newsroom's main edition instead of expecting Romanian, so an install whose main edition is English no longer gets a warning.
- An author without a photo no longer has their name and biography squeezed into the photo's narrow column, and their links no longer start with a stray dot.
- Lists in stories and pages sit closer together: an item's paragraph no longer adds a paragraph's space below it.
- The cookie settings page spaces its buttons apart; the search page's *Filters* toggle shows a chevron that turns when it opens.
- The site search markup (`SearchAction`) on an edition's home page points at that edition's own search page; the English home of a Romanian-first install (or the reverse) sent search engines to the other language's.
- The section menu on wide screens lines up with the page instead of the window's left edge.
- An install whose database was emptied under its "installed" marker can run `migrate` again (the storage settings no longer stop the boot).

### Security

- Security review before 1.0 (see `docs/development/security.md`). Remote fetches (WordPress import, webhooks) now refuse the shared address space used by VPNs such as Tailscale, benchmark ranges and IPv6 forms of internal addresses. Every response carries security headers (`nosniff`, framing, referrer and permissions policies; HSTS on the live site). Horizon now needs two-factor authentication like the rest of the admin. Session cookies are secure by default on https sites. The private disk no longer has signed `/storage` routes. A notification link can no longer lead to a look-alike host.
