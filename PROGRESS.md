# Newsforge — Progress

Plan: `_docs/PLAN.md` (Roadmap and Claude Code handoff sections). Tick items as they land; a phase is done only when its gate runs on a fresh install from `main`.

**Release 1.1 done — v1.1.0 released 2026-12-15** with every 1.x item below, deployed to newsforge.eu and the demo. v1.1.1, a security release of dependency updates, 2026-12-22. **v1.2.0 released 2026-12-23**: listing plans, posting without an account, the grouped admin menu. v1.0.0 released 2026-12-13, v0.9.0 2026-12-11; newsforge.eu live since 2026-12-10 and demo.newsforge.eu since 2026-12-11. Next: the Later list in `_docs/PLAN.md`, when chosen.

## Before the first session

Done 2026-11-17.

This folder already holds `CLAUDE.md`, `CLAUDE.local.md`, `PROGRESS.md`, `_docs/` and `.gitignore`, so the Laravel installer cannot create the app in place. Create it in a temporary folder and move its files in, keeping these. Then merge Laravel's `.gitignore` with ours (keep the `CLAUDE.local.md` line).

The GitHub repository `liviu-hariton/newsforge` already exists with a README: `git init`, `git remote add origin git@github.com:liviu-hariton/newsforge.git`, `git pull origin main`, then commit and push.

Design: the brief for Claude Design is in `_docs/DESIGN-BRIEF.md`; the approved result is in `_docs/design/` (start with its README). Its tokens (`_docs/design/tokens/`) feed the Tabler admin variables and the public theme in Phase 0–1.

## Phase 0 — Foundation

- [x] Laravel 13 / PHP 8.5 app with Pest, no starter kit; PostgreSQL 18 with `citext`, `unaccent`, `pg_trgm`, `ltree`; repo pushed to `liviu-hariton/newsforge` (`main`) — done 2026-11-17 (Laravel 13.42; PG 18 locally on port 5433, databases `newsforge` and `newsforge_test`; Redis DBs 6/7)
- [x] Packages: Fortify, Livewire 4, Horizon, Scout, Sanctum, Socialite, Reverb, laravel/ai, Spatie (permission, medialibrary, activitylog, translatable, sluggable, settings, model-states, data), `brick/money`, Deployer, CaptainHook — done 2026-11-17, plus `predis/predis` (approved 2026-11-17: no phpredis on the Mac) and the quality tooling SyncSHOP uses (Larastan, Rector + rector-laravel, Pest type coverage; axe, Lighthouse, Playwright in npm). Pest is 5.x
- [x] Vite with Bootstrap 5.3 SCSS and Alpine; Tabler admin layout compiled from its Sass sources; `x-form.*` component kit modelled on Harmoniq's — done 2026-11-17, ported from SyncSHOP and re-skinned from `_docs/design/tokens` (copied byte for byte, a test checks it): Tabler 1.7.5, light sidebar per AdminKit, `<x-wordmark>`, `<x-stage-badge>`, editorial labels, kit at `/admin/kit` (local only) with newsroom samples; public theme entry `resources/scss/public/public.scss` (only the Bootstrap parts in use) with a holding page at `/` (Fronts, noindex) until Phase 1. Fonts self-hosted and subset (Plex Sans, Plex Mono, Source Serif 4 roman + italic; opsz/wdth pinned), favicons and web-app icons rendered by `npm run assets`
- [x] `app/Modules/{Platform,Content,Taxonomy,Media,Editorial,Planning,Live,Fronts,Audience,Membership,Newsletters,Comments,Engagement,Listings,Ads,Search,Distribution,Trust,Tips,Contacts,Ai,Analytics,Import}` with a service provider each, plus `Contracts/` and `Data/`; arch tests for module boundaries — done 2026-11-17
- [x] Quality gates: Pint, Larastan, Rector, Pest + arch tests, `composer check`, CaptainHook pre-commit and pre-push hooks, `deploy.php` with the check-first task — done 2026-11-17 (`composer check` also runs type coverage, axe on `/` and the admin sign-in, and the audits; it needs the site at `APP_URL` or `QUALITY_URL`)
- [x] `CONTRIBUTING.md`, `SECURITY.md` (security@newsforge.eu), `LICENSE` (MIT), code of conduct; `docs/` started — done 2026-11-17, plus README, CHANGELOG, issue/PR templates and Dependabot. security@newsforge.eu receives mail since 2026-12-10
- [x] Platform: install wizard skeleton (setup token, environment check, database steps; `newsforge:check`) — done 2026-11-17 with the owner step and `newsforge:install`; newsroom identity, languages, email, services, AI crawler/TDM and background-work steps come later
- [x] Platform: settings, roles and permissions (`Permission` enum, `permissions:sync`, `RoleGuard`), admin layout — done 2026-11-17: the 12 newsroom roles from the plan; Phase 0 permissions only (users, roles, settings, scheduler, system); modules add theirs with default roles
- [x] Platform: scheduler manager ported from Harmoniq (`ScheduledTaskRegistry` + `ScheduledRuns`, run history, heartbeat) — done 2026-11-17 (via SyncSHOP)
- [x] **Gate:** `composer check` green; the wizard installs a demo newsroom end to end — `composer check` green 2026-11-17 and the wizard installs an empty newsroom; the demo newsroom and the wizard's "empty or demo" step landed with Phase 1 (2026-11-17, `tests/Feature/Platform/InstallWizardTest.php`)
- [x] Ported from SyncSHOP with the features that needed them: driver registry with encrypted credentials and the integration log, webhooks in (store raw, process on queue), S3 storage settings and `media:move`. No shared Money cast: amounts are integer minor units plus a currency column, read as `Brick\Money` by each model

## Phase 1 — Publishing

- [x] Taxonomy: categories (`ltree`), tags, slug registry with reserved paths and 301 history
- [x] Content: articles with genres, block editor (choose in this phase), authors, revisions, corrections; pages
- [x] Language editions: translation groups for articles, translatable menus/categories/tags/pages, hreflang
- [x] Media library: conversions (AVIF/WebP), IPTC metadata, crops, galleries, private disk
- [x] Fronts: slots, pinned items, auto-fill rules, breaking banner; topic pages
- [x] Public theme: home, category, tag, article, author, search, trust pages (design tokens from Claude Design)
- [x] Search contract: PostgreSQL driver first, then Typesense; outbox, alias-swap reindex, reconciliation — done 2026-11-17 with the public search page, failover and Settings → Search; the Meilisearch driver follows in 1.x
- [x] Distribution: StructuredData builder (NewsArticle, Person, Organization trust properties), Google News sitemap, sitemaps, IndexNow, RSS, Preferred Sources button, AI crawler policy, llms.txt, Markdown pages, TDMRep — done 2026-11-17 (Settings → SEO and AI; the wizard step comes with the wizard's newsroom steps)
- [x] Trust: ownership and funding page (EMFA), policies, masthead, accessibility statement, corrections page — done 2026-11-17 (policies and the accessibility statement are standing pages with a trust role; starter texts come with the demo newsroom)
- [x] Demo newsroom (Gazeta Deltei) and the wizard's "empty or demo" step — done 2026-11-17 (`newsforge:demo`, `--reset` nightly on the demo install)
- [x] Follow-up: translatable newsroom identity (the tagline shows in the default language in every edition) — 2026-12-11: tagline per edition, and Settings → Newsroom edits the whole identity (name, logos, publisher)
- [x] **Gate:** demo site browsable; Lighthouse and axe budgets pass — passed 2026-11-17 on the demo newsroom: axe clean on every public page type (light, dark, phone); Lighthouse mobile LCP 1.6–1.9 s, CLS ≤ 0.002, TBT ≤ 19 ms, performance 100, SEO 100

## Phase 2 — Newsroom

- [x] Editorial: desks, configurable stages and transitions, sign-off, notes, state machine — done 2026-11-17 (data-driven workflow, see PLAN › Settled; Content's PublishGate and EditorPanels)
- [x] Locks and presence over Reverb; revision diff and restore — done 2026-11-17 (heartbeat + Reverb presence channel; paragraph-then-word diff)
- [x] Planning: ideas, daily budget, assignments, coverage linked to events — done 2026-11-17 (board, pitches, assignments, start the story; linking to events done 2026-12-09 with Listings)
- [x] Embargo and scheduled publish/unpublish — done 2026-11-17 (embargo flag, public-image warning, unpublish_at)
- [x] Live articles with Reverb updates and LiveBlogPosting markup — done 2026-11-18 (console, summary, key moments, pinned post, new-updates pill; 20 s poll + Reverb)
- [x] Staff notifications (in-app, email, browser) — done 2026-11-18 (bell, e-mail, browser alerts over Reverb while the admin is open; Web Push stays in 1.x)
- [x] Contacts directory; tip line — done 2026-11-18 (encrypted details with logged views, protected sources, export and erasure; tip page without session or IP, encrypted storage, retention)
- [x] **Gate:** a story runs from idea to assignment, review, publish and correction — passed 2026-11-18 (`tests/Feature/Gates/NewsroomGateTest.php`: pitch → assignment with alert → story on the planned desk → editing → sign-off refused to the writer, publish refused before it → signed → published with text and byline in the HTML → correction on the story and /corecturi; every transition logged)

## Phase 3 — Readers and revenue

- [x] Accounts, social login, registration wall, follows, saved, reading history (opt-in), preferences, user groups — accounts, social login, follows, saved, history, preferences and groups done 2026-11-19; the registration wall done with the meter (Membership) 2026-11-20
- [x] Newsletters: lists, digests, scheduling, double opt-in, ESP drivers — done 2026-11-19 (lists per edition, double opt-in with consent records, one-click unsubscribe, issues and automatic digests sent once per subscriber; Laravel mail, Brevo, Mailgun with bounce and complaint webhooks; SES through Laravel mail)
- [x] Membership: plans, AccessPolicy, meter, paywall rules and markup, subscription engine (from SyncSHOP), payment and invoice drivers, donations, prompts — done 2026-11-20 (SyncSHOP's payment and invoicing drivers adapted to anything payable; plus the Newsforge PDF invoice for newsrooms outside Romania, added 2026-11-22 with dompdf: gapless series, frozen copies, credit notes)
- [x] Comments with moderation and DSA notice-and-action, statements of reasons, transparency report — done 2026-11-21 (pre-moderation, banned and suspect words with stems, repeat offenders, picks, staff replies, reactions, closing; reports from anyone with receipts and decisions; statements of reasons; yearly report with CSV)
- [x] Polls — done 2026-11-22 (single or multiple choice with a limit, results after voting or at close, story body block, one vote per account, closing, wording fixes after votes)
- [x] Ad slots and campaigns with consent-aware loading; sponsored genre — done 2026-11-22 (cookie consent with registered purposes; article and front slots; direct campaigns, Google Ad Manager, newsroom notices; DSA Art. 26 labels and why-this-ad; ad-free members; sponsored genre tested)
- [x] Analytics: page counts, most read, author and section reports — done 2026-11-22 (cookieless per-story daily counts, robots and prefetches skipped; most read rolled up every 5 min; reports by day, story, section and author with CSV)
- [x] **Gate:** a reader registers, subscribes, pays, comments and reports a comment — passed 2026-11-22 (`tests/Feature/Gates/ReadersGateTest.php`: paywall, registration, demo card payment, Newsforge PDF invoice, member comment with badge, report, removal with statement of reasons and decision e-mail)

## Phase 4 — Listings and launch

- [x] Listings: events, classifieds, jobs; submission, payment, moderation, expiry, markup — done 2026-12-09 (reader submissions from the account, approval before publishing, payment after approval with invoices, promotion, renewal, hourly expiry with reminders, e-mail contact relay with CV, events calendar and `.ics`, Event and JobPosting markup, listings sitemap, reports and statements of reasons, transparency figures; Gazeta Deltei demo listings; planning items linked to events)
- [x] WordPress importer (WXR and REST) — done 2026-12-09 (export file or public REST API; posts, pages, authors, categories, tags, images, galleries, embeds, comments; original dates; 301s from old addresses; queued in batches with progress and stop; re-runs bring only what is new; console command)
- [x] REST API v1 and webhooks — done 2026-12-10 (Sanctum keys acting as their maker, scopes per resource; articles, sections, tags, topics, authors, pages, listings, media; draft and image writes; paywall through AccessPolicy::forApi; generated OpenAPI 3.1 + Postman; signed webhooks with retries, delivery log and auto switch-off)
- [x] `Ai\Assistant` gate, Article 50 records and labels (first feature: search title, description and standfirst suggestions)
- [x] Security review (10 December 2026; findings and accepted risks in `docs/development/security.md`)
- [x] newsforge.eu live on Newsforge (theme and seed content in this repo), docs under /docs; demo.newsforge.eu nightly reset — site code done 2026-12-10 (`app/Website`: /docs from `docs/*.md`, `website:build` with English and Romanian content, dark-theme logo, tip page switch, outlined lockup); **newsforge.eu live since 2026-12-10** (first release `238e836`, mail with SPF/DKIM/DMARC, deployment notes in `docs/deployment.md`); **demo.newsforge.eu live since 2026-12-11** (`51b1f94`: shared owner and reader, one-click sign-in, a banner on every page, locked credentials and shared settings, nightly rebuild at 03:00), showcased on newsforge.eu's front page (`7322296`)
- [x] **Release 1.0:** the first newsroom runs on Newsforge — newsforge.eu and the demo run on it; v1.0.0 tagged 2026-12-13:
  - [x] Install wizard: newsroom identity, languages and editions, email, services (Redis, search, storage, each tested), AI crawlers and TDM, background work (crontab, queue worker, first heartbeat); `newsforge:install` takes the same choices — done 2026-12-13, plus Settings → Languages and the time zone and e-mail sender on Settings → Newsroom
  - [x] Admin dashboard: figures, alerts and lists contributed by the modules through `Platform\Contracts\Dashboard`, each filtered by permission
  - [x] Launch checks — done 2026-12-13: `/admin` sign-in with 2FA on newsforge.eu, no scheduler warning, web font subsetting (262 → 192 KB, `scripts/fonts/subset.sh`, checked by `composer check`)
  - [x] Unused packages (scout, meilisearch-php, model-states, sluggable, laravel-data): kept for now (decided 2026-12-13)

## 1.x — released as v1.1.0 (2026-12-15)

- [x] Admin language per person (Account and security; e-mails and staff alerts follow it) — done 2026-12-13
- [x] Web push — browser alerts for readers (new Push module: VAPID Web Push driver, footer button, breaking news from the banner, new stories on what readers follow)
- [x] ActivityPub — Fediverse module: one followable account per edition (WebFinger, actor, outbox, signed inbox), new stories posted as headline + standfirst + link, unpublished ones deleted
- [x] UGC submissions — done 2026-12-15 (new Submissions module: /trimite-foto for signed-in readers, up to 5 files / 60 MB, licence version + time recorded, people-consent answer, credit choice; private disk; EXIF facts (camera, time, software, has-location) for verification; add to media library with credit; reader note under My photos; switch; prune 180 days; deleted with the reader account; `submissions.manage`)
- [x] Developing-story timeline — done 2026-12-15 (new Storylines module: storyline with summary and active/closed state, stories added by number or headline search (published only), public /cronologie/{slug} grouped by day with CollectionPage, box on each story with the latest others, /cronologie index, sitemap file, old slugs 301; `storylines.manage`)
- [x] Reader questions — done 2026-12-15 (question page /intrebari and a form at the end of stories; inbox under Reader questions with send-to-planning (Planning `Pitches` contract), answered-by-story with one e-mail then the address erased, set aside; addresses erased after 180 days; `questions.manage`)
- [x] Podcasts — done 2026-12-15 (shows and episodes; Apple/Spotify RSS with itunes:* and podcast:guid/locked; audio on the private disk with byte ranges, only from the episode's time; PodcastSeries/PodcastEpisode JSON-LD; sitemap; `podcasts.manage`)
- [x] Wire and feed ingest — done 2026-12-15 (RSS/Atom, ninjs 1–3, NewsML-G2 text items, demo source; plain text only; wire desk; rewrite into a draft with the copy in a side panel; 30-day retention; `wire.view`, `wire.manage`)
- [x] Legal archive — done 2026-12-15 (takedown with reason, reference and note; frozen copy; 410 with optional notice; story locked until lifted; `legal.manage`)
- [x] Syndication out — done 2026-12-15 (partners with their own keys in Settings → Syndication; ninjs 3.2 JSON and full-text RSS; sections, since, limit; members-only text only when allowed)
- [x] IPTC Media Topics — done 2026-12-15 (full vocabulary shipped with Romanian labels for levels 1–2; one per category, up to three per story; JSON-LD `about`, API `media_topics`)
- [x] AI editing aids: headlines, key points (new story field), tags, copy-edit, alt text from the picture
- [x] AI translation with a glossary (Translate with AI in the story's Translations box; background job; reviewed on first save)
- [x] Interview transcripts (new Transcripts module, Transcription driver family, private to the reporter, recordings deleted after 30 days)
- [x] Listen to this story (TextToSpeech driver family, narrated on publish and text changes, AI voice label and ID3 marking, behind the access policy)
- [x] Group plans: seats by invitation, e-mail domains and IP ranges, checked in the access policy (Members → Group plans)
- [x] Social posting (new Social module: Mastodon, Bluesky, Facebook Page and X drivers; automatic per account and edition, or Post now in the story editor; posts deleted on unpublish)
- [x] C2PA preservation (originals kept byte for byte; manifest facts read natively and shown on the image's page; AI credentials mark the image as AI-generated)
- [x] Gift links — done 2026-12-15 (members, N a month from Paywall settings, 30 days and 100 opens per link, outside the meter)
- [x] Headline tests — done 2026-12-15 (story editor panel, A/B drawn per front view, clicks via `?ht=`, z-test confidence, keep B retitles without an update note)
- [x] Slack/Teams notifications — done 2026-12-15 (Team chat driver family: Slack incoming webhook, Teams Workflows webhook with an Adaptive Card; each chat chooses its alert kinds)

## After 1.1 — not released yet

- [x] Listing plans and posting without an account — done 2026-12-23 (per type: nobody, accounts or everyone; free and paid plans with member prices, audience and limits; orders per posting and renewal; confirmation and private page by e-mail; invoices without an account; trusted authors; `listings.manage`)
