# Changelog

Notable changes to Newsforge, newest first. The format follows [Keep a Changelog](https://keepachangelog.com), and versions follow [Semantic Versioning](https://semver.org) from 1.0.

## [Unreleased]

### Changed

- The demo newsroom follows the main language you install with: in English, its front page, planning board and shared accounts are in English and the Romanian edition is under `/ro`. Its events, classifieds, jobs, tags, topics, image descriptions and biographies are in both languages.

## [1.2.0] - 2026-12-23

Newsforge 1.2 opens events, classifieds and jobs to everyone the newsroom chooses, on free and paid plans it sets, also for people without an account. The admin menu is grouped by the work the pages are for.

**Updating from 1.1:** deploy as usual (`composer install --no-dev`, `npm ci --ignore-scripts`, `npm run build`, `php artisan migrate --force`), then restart the queue workers. There are no new packages or permissions. The posting and promotion fees in Listings → Settings become plans in Listings → Plans, and what was paid or is still due on each listing becomes an order. Check the new plans after updating. Who can post does not change: posting without an account stays off until you allow it in Listings → Settings.

### Added

- **Listing plans**: for events, classifieds and jobs you offer the plans you want, free or paid, each with its price, period, photos and days of promotion. A plan can have another price for members (also free), be only for accounts or members, and limit how many listings one person has at once.
- **Posting without an account**: for each kind of listing you choose who can post: the newsroom only, readers with an account, or everyone. People without an account confirm their e-mail address first, a moderator always approves their listing, and they edit, pay, renew and withdraw it from a private link.
- **Trusted authors**: readers with an account can skip moderation after a number of approved listings (off by default).

### Changed

- Paid listings ask the author for consent to start before the 14-day withdrawal period ends, and keep the time it was given.
- The admin menu is grouped by the work the pages are for: Newsroom, Site, Community, and Readership and revenue, with the dashboard above and Settings below. Groups open and close, and the browser remembers which. Podcasts, Listings, and Categories and tags have new icons, so no two entries share one.

### Fixed

- Renewing a paid listing no longer takes it off the site until the payment arrives; the new period is added to the days it has left.
- Listings that cost money can no longer be sent while no card processor is on, when nobody could pay for them.
- A job can no longer be renewed after its application deadline.
- Editing an ad or job as its time runs out no longer gives it a new period for free.
- The refusal e-mail no longer says nothing was charged when the listing had been paid for earlier.

### Security

- Staff sign-in attempts are counted against the account the typed e-mail belongs to (Fortify 1.45's key), not against the text that was typed.
- **pki-framework 1.6.5**, which sign-in with passkeys and security keys depends on: a crafted certificate chain could keep the server busy for seconds ([advisory](https://github.com/Spomky-Labs/pki-framework/security/advisories/GHSA-p4fv-3wh4-fgcj)).

## [1.1.1] - 2026-12-22

A security release: it updates the packages Newsforge is built on to versions without known advisories. **Update soon if your site is public.** No features, settings or migrations change.

**Updating from 1.1.0:** deploy as usual (`composer install --no-dev`, `npm ci --ignore-scripts`, `npm run build`), then restart the queue workers and Reverb so they load the new code.

### Security

- **Uploads**: Symfony 8.2.2 and Media Library 11.25.1 close a flaw where a crafted upload request could point at a file already on the server ([CVE-2026-149603](https://symfony.com/cve-2026-149603), [Media Library advisory](https://github.com/spatie/laravel-medialibrary/security/advisories/GHSA-3f3j-v7xc-j26j)). Newsforge accepts files from readers, for example photos on listings.
- **Symfony 8.2.2** also fixes advisories in request handling, routing, e-mail and serialization.
- **Fortify 1.45**: password confirmation is now limited to six attempts a minute, and the check against reusing a two-factor code is tied to each person's own secret.
- **Guzzle 8.8.1, phpseclib 4.0.5, CommonMark 2.11.1, Pulse 1.12 and jmespath.php 2.11**, each for published advisories.

### Changed

- Laravel 13.48, the Typesense client 6.1.1 and Tabler 1.8.4, with better contrast and keyboard focus in the admin. The build and test tools are updated too.

## [1.1.0] - 2026-12-15

Newsforge 1.1 brings the whole 1.x list: a wire desk, syndication, podcasts, storylines and a legal archive for the newsroom; browser alerts, a fediverse account per edition and posting to social accounts for reaching readers; reader questions, reader photos, gift links and group plans; AI editing aids, AI translation, interview transcripts and a spoken version of every story; Content Credentials for signed images; and the admin in each person's own language. Every outside service stays off until it is set up in Settings.

**Updating from 1.0:** deploy as usual (`composer install`, `php artisan migrate --force`, `php artisan permissions:sync`). One new package, `minishlink/web-push`, comes with `composer install`. The migrations add the tables and settings of the new features. Services that reach outside the site (fediverse, social accounts, browser alerts, text to speech, transcription, AI translation, team chat, wire sources, syndication partners) stay off until set up in Settings. **Reader questions and reader photos start on**, with links in the site footer: switch them off on their admin pages (*Where readers can ask*, *Where readers can send photos*) if you don't want them; reader photos also need reader accounts. Eleven new permissions (legal archive, wire, podcasts, storylines, reader questions, reader photos, syndication, transcripts, social posting) go to the system roles with `permissions:sync`. Browser alerts and the fediverse accounts make their own keys the first time they are used; nothing needs to go in `.env`. New reserved paths can no longer be slugs: `audio`, `push`, `activitypub`, `syndication`, `podcast`, `podcasts`, `intrebari`, `questions`, `trimite-foto`, `send-photos`, `cronologie`, `timeline`, `acces-grup`, `group-access`.

### Newsroom

- **Wire**: agency and partner feeds in RSS, Atom, ninjs or NewsML-G2, read on a schedule into a wire desk; write a story from an item with the wire copy beside it in the editor, or set it aside. Sources under Settings → Wire sources, with an encrypted key per feed.
- **Legal archive**: take a story down for a legal reason (court order, defamation, privacy, copyright) with a reference and a note; the address answers 410 with an optional notice, the original is kept in Stories → Legal archive, and the story stays locked until the takedown is lifted.
- **Storylines**: gather the stories on a developing subject into a timeline page (`/cronologie/…`), newest first and grouped by day, with a “What we know” summary the desk keeps current; each story in it ends with the latest others and a link to the timeline. In the sitemap, with an old address redirecting when it changes.
- **Interview transcripts** (Transcripts): upload a recording and get searchable text with timed passages and speakers, through a Transcription service (OpenAI, Gemini, Mistral, Groq, ElevenLabs, OpenRouter) under Settings → Integrations; click a time to listen from there, name the speakers and correct the text. Private to the reporter; the recording is deleted after 30 days, the text stays.
- **Team chat** (Settings → Integrations): staff notifications also go to a Slack or Microsoft Teams channel, one message per event in the newsroom's language, for the kinds the channel is set to get.
- **Account and security → Admin language**: each person chooses Romanian or English for the admin, and their e-mails and notifications follow. Without a choice, the admin uses the newsroom's main language, as before. Alerts the system writes (planning details, AI budget warnings, desk names) are written in each reader's language.

### Publishing and distribution

- **Key points**: an optional box of three to five short sentences at the top of a story, for readers in a hurry; also in the story's Markdown version.
- **Headline tests**: test a second headline for a published story on the front pages; the story editor shows views, opens and how sure the difference is, and keeps the headline you choose.
- **IPTC Media Topics**: categories and stories carry the subject codes news agencies use (the whole IPTC list, first two levels in Romanian); they go into structured data and the API.
- **Podcasts**: shows with episodes (MP3 or M4A), a page per show and per episode, and an RSS feed with the Apple Podcasts and Podcasting 2.0 tags; episodes can be drafts or scheduled, and their audio is unreachable until their time.
- **Listen to this story**: with a Text to speech service on (OpenAI, Gemini, Mistral, ElevenLabs or OpenRouter, under Settings → Integrations), every published story gets a spoken version of its headline, standfirst and text, remade when the text changes; the player sits under the byline, labelled *AI voice*, the MP3 carries the same note in its tags (AI Act Art. 50), and members-only stories keep their audio for members.
- **Syndication** (Settings → Syndication): partners take your stories from a ninjs 3.2 or full-text RSS feed with their own key, limited to the sections you choose; members-only stories stop at the paywall unless you allow the full text.
- **Browser alerts for readers**: with Web Push switched on under Settings → Integrations (the newsroom's own keys, no outside account), the site footer offers breaking-news alerts; the breaking-news banner can also go out as an alert, and signed-in readers get new stories on the authors, topics, tags and sections they follow (once per story, at most one every 15 minutes).
- **Fediverse**: under Settings → Fediverse, each edition gets an account (`@news@your-domain`) that people on Mastodon and other fediverse servers can follow; new stories appear there with their headline, standfirst and link (never the text), unpublished ones are deleted there, and nothing from other servers is shown on the site.
- **Social accounts**: connect the newsroom's Mastodon, Bluesky, Facebook Page and X accounts under Settings → Integrations; each account can post new stories by itself (once, at first publication, per edition), editors can use Post now with their own text in the story editor, and an unpublished story's posts are deleted.

### AI

- **AI editing aids** (Settings → AI): headline variants, key points, tag suggestions and a copy-edit against the house style in a new AI tab of the story editor, and alt text proposed from the picture on the media page; each is its own feature with its own switch and budget, proposes only, and records the headlines, key points and alt text you keep (AI Act Art. 50).
- **AI translation** (Settings → AI): *Translate into EN with AI* drafts a story's version for another edition in the background, with the newsroom's glossary of terms and names; formatting, links, images and embeds stay in place, and the draft waits for an editor to read it against the original, who is recorded as its reviewer (AI Act Art. 50).

### Images

- **Content Credentials (C2PA)**: images that arrive signed by a camera, an editing tool or an agency keep their original file exactly as uploaded; the image's page shows who signed it, the tool and the recorded steps, and images whose credentials say generative AI made them are marked as AI-generated.

### Readers and revenue

- **Reader questions**: readers ask what they want to know on a question page and at the end of stories; the desk sends a question to the planning board as an idea, or marks it answered by a story, and a reader who asked to be told gets one e-mail with the link. Addresses are erased once used, or after 180 days.
- **Reader photos**: signed-in readers send photos and video with a description, a credit of their choice and a plain-language non-exclusive licence they agree to; the photo desk sees what each file says about itself, adds a photo to the media library with the reader's credit, and leaves a note the reader reads under My photos. Files stay private; submissions not taken are deleted after 180 days. The site footer links to the question page and the photo page.
- **Gift links**: members send a link that opens one story behind the paywall in full, for 30 days and up to 100 opens; 10 links a month by default (Members → Paywall).
- **Group plans** (Members → Group plans): a company, school or library buys access for its people: seats for invited people (a one-use link, valid 30 days), anyone with a confirmed address at its e-mail domains, or everyone on its network (IP addresses or ranges, no sign-in); with dates, a seat limit and an off switch. Billing stays outside the checkout.
### Security

- Predis 3.8.1, for the RESP3 set-parsing advisory.

## [1.0.0] - 2026-12-13

Newsforge 1.0. The launch checks are done: [newsforge.eu](https://newsforge.eu) runs on it in production, with required two-factor authentication for staff and the scheduler running, and so does the [demo](https://demo.newsforge.eu). From 1.0, versions follow Semantic Versioning: database and settings migrations only move forward, and a breaking change waits for 2.0.

**Updating from 0.9:** deploy as usual (`composer install`, `php artisan migrate --force`, `php artisan permissions:sync`). The migrations rename the standard workflow's first stage and add the newsroom time zone and e-mail sender settings. `NEWSFORGE_REPORT_TARGET_HOURS` (default 24) is new and optional.

### Added

- The install wizard has every step of the plan: the newsroom (name, legal name, logo, main language, time zone), the owner, languages and editions, e-mail (sender and a test message), services (Redis, search and storage, each tested), AI crawlers and the TDM reservation, and background work (the scheduler's heartbeat and a test job for the queue worker), then an empty or demo start. `newsforge:install` takes the same choices as options.
- **Settings → Languages** switches language editions on and off.
- **Settings → Newsroom** sets the time zone and the e-mail sender over `.env`.
- **Account and security → Set up a new phone or app** moves two-factor authentication to another phone or app. The current app keeps working until the new one gives a correct code; the move brings new recovery codes. Before, an account that had to use two-factor authentication could not change its app at all.
- The dashboard shows the day: stories published, page views, members and the moderation queue, each with its last days; alerts for reports past the 24-hour target, webhooks switched off, embargoes about to lift, listings waiting for review, live coverage running and a stopped scheduler; and the lists each person works from (waiting for you, your stories in progress, today's budget, most read, scheduled). Each person sees only what their permissions reach.

### Changed

- The web fonts are 27% smaller (262 KB to 192 KB): they keep Latin, Latin Extended-A, Romanian ș ț and punctuation, and only the typographic features the pages use. `composer check` fails if a font loses a Romanian or EU Latin character.
- The standard workflow's first stage is called *Writing* (*Redactare*) instead of *Filed* (*Depus*), which read as handed in while the story was still being written. Existing installs are renamed on update, unless the newsroom had already renamed that stage.
- The *Published with Newsforge* credit in the footer (and on the holding page) links to newsforge.eu.
- The demo newsroom fills the day's planning board: its reporters as staff, ideas, assignments, stories being written and edited, two waiting for sign-off, one already published, and ideas for tomorrow. It needs an owner account, as on the demo install.
- The demo newsroom's English edition carries all sixteen stories, at English addresses, with English corrections and clarifications on the corrections page and its own breaking banner.
- Dependencies updated: laravel/ai 1.6, Sanctum 4.5, Tinker 3.2, laravel-permission 8.6.1, laravel-settings 3.10.3, Tabler 1.8.2, Tabler Icons 3.57 and Vite 8.4.2.

### Fixed

- The search, corrections and tip pages of every edition but the main one (`/en/search`, `/en/corrections`, `/ro/corecturi` on an English-first site) answered "not found": the three modules registered the same `{edition}/{word}` address and only the last one counted. Each page now has its own address, and a test fails when two routes share a method and URI.

## [0.9.0] - 2026-12-11

The first public release. Everything planned for 1.0 is built and runs in production on [newsforge.eu](https://newsforge.eu) and on the [demo](https://demo.newsforge.eu). 0.9 is for trying it out and for early feedback; 1.0 follows once the remaining launch checks are done.

### Newsroom workflow

- Desks with their own workflow: configurable stages (filed, editing, sign-off, ready), sign-off checks, send-back with a note, internal notes and a logged history of every transition.
- A planning board per day and desk: ideas and pitches, assignments for writers and photographers, deadlines and lengths, *Start the story*, and coverage linked to listed events.
- A block editor (Tiptap) with factboxes, pull quotes, embeds, galleries and polls; revisions with a paragraph-then-word diff and restore; editing locks and presence over Reverb, which keep working when Reverb is down.
- Embargoes, scheduled publishing and unpublishing; embargoed stories and their images stay unreachable until released.
- Typed changes after publication (correction, clarification, update) with a public note, plus a corrections page.
- Live coverage: a console, summary, key moments, a pinned post, updates over Reverb and `LiveBlogPosting` markup.
- Confidential tips (no IP or user agent logged, encrypted at rest, no third-party scripts) and a contacts directory with protected sources and logged views.
- Staff notifications in the app, by e-mail and in the browser; staff sign-in with required two-factor authentication; twelve newsroom roles over a fixed permission catalog.

### Publishing

- A server-rendered Bootstrap 5.3 public theme: home, sections, tags, topics and series, stories, authors, search, trust pages and branded error pages, in light and dark.
- Fronts built from slots: pinned stories, auto-fill rules, a breaking banner, and menus the editors arrange.
- Language editions with translation groups, `hreflang` and a tagline per edition.
- A media library with AVIF/WebP conversions, IPTC metadata, crops, galleries and a private disk.
- Archive search behind a driver contract: PostgreSQL full-text, or Typesense with an outbox, alias-swap reindexing and failover to PostgreSQL.
- Structured data from real values only, sitemaps and a Google News sitemap, IndexNow, RSS, a Markdown copy of every story, and a policy for AI crawlers.
- Slug registry: every public path resolves through it, reserved paths can never be slugs, and a changed slug writes a 301.
- Import from WordPress (export file or REST API): posts, pages, authors, categories, tags, images, galleries, embeds and comments, with the original dates and 301s from the old addresses.

### Reader revenue

- Reader accounts with social sign-in, follows, saved stories, opt-in reading history and preferences; a site can switch reader accounts off entirely.
- Memberships with plans, a metered paywall and a registration wall, all decided by one access policy for pages, the API, feeds, search snippets and newsletters; `isAccessibleForFree` markup, never cloaking.
- Donations once or monthly (with or without an account), invoices, and end-of-story prompts.
- Newsletters per edition with double opt-in, digests, scheduling, one-click unsubscribe and ESP drivers.
- Ad slots and direct campaigns that load only after consent, and a sponsored genre.
- Comments with pre-moderation, polls, and listings for events, classifieds and jobs (submission, approval, payment, promotion, expiry, `Event` and `JobPosting` markup).
- Cookieless analytics: per-story counts, most read, author and section reports.

### API and integrations

- REST API v1 with keys that act as the person who made them and rights per resource; generated OpenAPI 3.1 and Postman collection.
- Signed webhooks (`article.published`, `.updated`, `.corrected`, `.unpublished`) with retries, a delivery log, a test ping and automatic switch-off.
- AI features on the newsroom's own provider keys (OpenAI, Anthropic, Gemini, Mistral, Groq, DeepSeek, xAI, OpenRouter or any OpenAI-compatible endpoint): off until switched on, with budgets, a test bench and metadata-only logs. First feature: search title, description and standfirst suggestions that an editor picks or ignores.
- Every external service sits behind a driver contract (search, storage, mail, payments, invoices, AI and more), each with a fake and a demo driver.

### Compliance

- EMFA: an ownership and funding page, a masthead and editorial policies.
- DSA: a report button on every comment and listing for everyone, statements of reasons for removals, and a transparency report.
- AI Act Article 50: AI-assisted fields record the feature, model and reviewing editor; automated public output carries the label.
- A TDM rights reservation, an accessibility statement with axe checks on every public page type (EAA), and GDPR consent before any non-essential cookie or third-party script.
- Security review before release (`docs/development/security.md`): remote fetches pinned to checked public addresses, security headers on every response, two-factor authentication for Horizon, secure session cookies.

### Infrastructure

- Laravel 13 on PHP 8.5 and PostgreSQL 16+ (18 recommended), Redis with Horizon, Reverb.
- A modular monolith of 23 modules whose boundaries are enforced by architecture tests; one Action per use case.
- The install wizard at `/install` and `php artisan newsforge:install`, with `--demo` for Gazeta Deltei, the invented demo newsroom; `newsforge:check` and `app:preflight` for the server.
- Settings → Scheduled tasks: every recurring task with its history, run now, pause and custom schedules; the admin warns when the scheduler is not running.
- Quality gates in one command, `composer check` (Pint, Larastan at max level, Rector, Pest with architecture tests and 100% type coverage, axe, Composer and npm audits), run before every push and every release; Deployer releases test a `git archive` export first.
- Dependencies updated: Livewire 4.4.12, Fortify 1.44, Socialite 5.33, Reverb 1.14, Bootstrap 5.3.9, Tabler Icons 3.53 and every Tiptap package at 3.35.2. Dependabot groups Tiptap updates into one pull request.

### Fixed

- The story editor told every editor that they themselves were "editing the story now", and the media picker showed its multi-select footer in single-select mode: Bootstrap's `!important` display utilities beat Alpine's `x-show`. An architecture test now keeps them apart.
- Editing a menu failed with a server error; the scheduler warning misread the heartbeat Redis returns.

[Unreleased]: https://github.com/liviu-hariton/newsforge/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/liviu-hariton/newsforge/compare/v1.1.1...v1.2.0
[1.1.1]: https://github.com/liviu-hariton/newsforge/compare/v1.1.0...v1.1.1
[1.1.0]: https://github.com/liviu-hariton/newsforge/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/liviu-hariton/newsforge/compare/v0.9.0...v1.0.0
[0.9.0]: https://github.com/liviu-hariton/newsforge/releases/tag/v0.9.0
