# Newsforge — Feature Inventory & Build Plan

Liviu · last revised 14 Nov 2026 · feature gap analysis (living doc): https://claude.ai/artifact/AmnPNfzCACAhzWxMmPsgNC

## Summary

Newsforge is an open-source news publishing platform for **one** news agency or online newsroom per install. It is self-hosted, not SaaS and not multi-tenant. It combines three things that no open-source product offers together today: a newsroom workflow (planning, desks, review, live coverage), a fast server-rendered public site, and reader revenue (accounts, memberships, paywall, donations, ads). It is built on the same foundation and rules as SyncSHOP, which in turn reuses ELVPro and Harmoniq patterns.

Headline decisions:

- **Modular monolith** on Laravel 13, PHP 8.5 and **PostgreSQL 18**. Business areas are modules that talk only through contracts, DTOs and events.
- **One newsroom per install.** Several publications or language editions live inside that one install; there are no tenants.
- **Every integration is a driver** behind a contract: search, storage, mail/newsletter, payments, invoicing, push, AI, text-to-speech, transcription, wire ingest, ads, social. Each driver has a fake and a demo driver.
- **Own admin** on Tabler (Bootstrap 5.3) with Blade, Livewire 4 and Alpine, compiled with Vite, with SyncSHOP's `x-form.*` component kit. No Filament, no Tailwind.
- **Server-rendered public site** from a Blade theme package; a REST API for apps.
- **Newsroom-grade workflow**: planning desk, configurable desks and stages, sign-off, locking and presence, embargoes, live blogs, corrections.
- **Reader revenue from day one**: registration wall, memberships, metered/hard/per-article paywall, donations, prompts, ad slots.
- **Listings from day one**: events, classifieds and jobs.
- **EU compliance built in**: EMFA ownership transparency, DSA notice-and-action for comments, AI Act Article 50 labelling, TDM rights reservation, EAA accessibility, GDPR.
- **Found by search engines and AI assistants**: NewsArticle/LiveBlogPosting markup, Google News sitemap, IndexNow, Google Preferred Sources button, AI crawler policy, llms.txt and Markdown pages.
- **AI on the newsroom's own keys**, every feature off by default; AI proposes, a person decides.
- **MIT licence.** The project website lives in this repository and runs on Newsforge itself; the demo is a separate install reset nightly.

## Starting sketch (what the product was first described as)

Kept here as the origin of the feature list; every item is covered in the sections below.

- **Public site**: main and footer menus; categories and subcategories; flat URLs (`/article`, `/category`, `/page`, `/tag`); breadcrumbs; hero article on home, category and tag pages; recommended articles; latest articles; most read for a selectable period; the latest 6 per category on the homepage (3 with image, 2 without, 1 title-only with a link to the category); infinite scroll in categories and comments.
- **Article page**: title, content, tags, photo gallery or video, read time, social sharing, authors; latest and recommended from the same category; others with the same tags. Article types: regular, recipe, movie review, book review, location review. Live article with a timeline of updates.
- **Other public areas**: events, classifieds, jobs, polls, search, multi-language editions, a corrections page (articles that were edited), a confidential tips page.
- **User account**: social login (Facebook, Google, X), reading history, saved for later, recommendations from history or chosen interests, followed authors, my comments, options (emails, notifications, display name), subscriptions, my articles and media. User groups.
- **PDF edition**: generated automatically and sent by email.
- **Back office**: newsletters by category, author and so on, recurring, with reader subscriptions; roles (super admin, editor, user, photographer, moderator); teams with members, mirroring a real newsroom; workflows (published only after a team member reviews); media library; contacts directory linked to content ("call these people about this").

## Feature inventory

Each feature is tagged **1.0** (first newsroom can run on it), **1.x** (soon after) or **Later**.

### Public site

| Feature | Notes | Release |
| --- | --- | --- |
| Menus | Main, footer and utility menus, editable, per language edition | 1.0 |
| Category tree | Categories and subcategories (`ltree`), each with its own front, SEO fields and layout | 1.0 |
| Flat URLs | `/{slug}` for articles, categories, pages and tags through one slug registry (see URL design) | 1.0 |
| Breadcrumbs | From the category path; `BreadcrumbList` markup | 1.0 |
| Fronts | Home, category and tag fronts built from slots: pinned items plus auto-fill rules (hero, recommended, latest, most read, per-category blocks such as 3 with image + 2 without + 1 title-only) | 1.0 |
| Most read | Own counters aggregated by period (today, 7 days, 30 days, custom) | 1.0 |
| Infinite scroll | Category lists and comments, with real paginated URLs underneath for crawlers | 1.0 |
| Topic pages and series | Dossiers that collect a running story | 1.0 |
| Developing-story timeline | Groups updates on one story into a storyline | 1.x |
| Breaking-news banner | Site-wide alert with an end time | 1.0 |
| Search | Full-text archive search with filters (section, author, date, genre) | 1.0 |
| Author pages | Bio, photo, expertise, contact, social links, followable | 1.0 |
| Trust pages | Ethics, corrections policy, ownership and funding (EMFA), masthead, contact, accessibility statement | 1.0 |
| Corrections page | Every correction and update, newest first, linked to the article | 1.0 |
| Tips page | Confidential tip form (see Tips and contacts) | 1.0 |
| Accessibility | WCAG 2.1 AA, axe checks in the quality gate | 1.0 |

### Article page and story genres

| Feature | Notes | Release |
| --- | --- | --- |
| Core fields | Headline, subheadline, lead, body (block editor), tags, authors (several), photographer credits, read time, published and updated times | 1.0 |
| Media | Lead image or video, galleries, embeds (oEmbed), maps, charts, audio | 1.0 |
| Sharing | Share links without third-party trackers; Open Graph and social cards | 1.0 |
| Related | Latest and recommended from the same category, others with the same tags | 1.0 |
| Genres | News, opinion (labelled), analysis (labelled), interview, explainer, review (book, film, venue, product), recipe, obituary, sponsored/partner (labelled, required), press release. Genres map to IPTC genre NewsCodes; each has its own fields and markup (Review, Recipe) | 1.0 |
| Live article | Timestamped posts, pinned key moments, summary on top, live updates over Reverb, `LiveBlogPosting` markup | 1.0 |
| Correction note | Visible note on the article with date and what changed | 1.0 |
| AI disclosure | Label for fully automated output (AI Act Art. 50); reviewed AI-assisted text records the reviewer | 1.0 |
| Listen to this article | Text-to-speech audio from the approved text | 1.x |
| Podcast feed | Audio items with an RSS podcast feed | 1.x |

### Newsroom and workflow

| Feature | Notes | Release |
| --- | --- | --- |
| Teams and desks | Desks mirror the real newsroom (politics, local, sport…); members and desk editors | 1.0 |
| Stages and sign-off | Configurable states and transitions per desk and genre; required sign-off by a role before publish; editorial notes | 1.0 |
| Planning desk | Story ideas, daily news budget, assignments to reporters and photographers with deadlines, coverage linked to events | 1.0 |
| Locking and presence | Who is viewing/editing; one editor holds the lock; take-over with notice | 1.0 |
| Revisions | Full history with diff and restore; who published, unpublished or corrected | 1.0 |
| Embargo and scheduling | Publish/unpublish at a set time; embargoed media on the private disk | 1.0 |
| Staff notifications | In-app, email and browser alerts on workflow events and assignments | 1.0 |
| Slack / Teams alerts | As notification drivers | 1.x |
| Contacts directory | Sources and experts linked to articles, categories, tags and events; restricted by permission | 1.0 |
| Media library | Folders, search, IPTC metadata (caption, credit, copyright, licence end date), crops per ratio, usage list | 1.0 |
| Content Credentials | C2PA manifests preserved through upload and conversions | 1.x |
| C2PA signing | Sign images at publish with the newsroom's certificate | Later |
| Wire and feed ingest | RSS/Atom, NewsML-G2 and ninjs feeds into an ingest queue to rewrite from | 1.x |
| Syndication out | ninjs JSON and full-text RSS for partners | 1.x |
| Legal archive | Takedown with a reason; original kept for legal review | 1.x |
| PDF edition | Generated daily or weekly from a front, sent to subscribers by email | Later |

### Readers

| Feature | Notes | Release |
| --- | --- | --- |
| Accounts | Email + password, magic link, social login (Google, Facebook, X, Apple) via Socialite | 1.0 |
| Registration wall | Free account required after N articles | 1.0 |
| Saved for later | Reading list | 1.0 |
| Reading history | Off until the reader opts in; deletable | 1.0 |
| Follows | Authors, topics, tags, categories; feed of followed items | 1.0 |
| Recommendations | From follows and (with consent) history; editors can pin or exclude | 1.0 basic, Later personalized fronts |
| My comments | List, edit window, delete | 1.0 |
| Options | Display name, email preferences, newsletter lists, notification channels | 1.0 |
| Subscriptions | Plan, renewal date, invoices, change/cancel (as easy as subscribing) | 1.0 |
| My articles and media | Reader contributions (listings, UGC) and their status | 1.0 |
| User groups | Groups with access rules (e.g. members, partners, schools) | 1.0 |
| Web push | Breaking news and followed topics | 1.x |

### Reader revenue

| Feature | Notes | Release |
| --- | --- | --- |
| Memberships | Plans with interval, trial, price per currency, benefits (ad-free, archive, PDF edition, comments) | 1.0 |
| Paywall rules | Metered (N per month), hard, per-article premium flag, free categories, registration wall; rules per section and genre | 1.0 |
| Paywall rendering | Server-side decision; premium text never sent to readers without access; crawlers get `isAccessibleForFree` + `hasPart` markup | 1.0 |
| Subscription engine | SyncSHOP's own engine: renewals, saved-card merchant-initiated charges on drivers with `SupportsRecurring` (Stripe, Netopia), payment links elsewhere, dunning, self-service | 1.0 |
| Invoices | Through Invoice drivers (SmartBill, Oblio, FGO from SyncSHOP; generic PDF); VAT rates dated in settings; cross-border B2C e-services via OSS | 1.0 |
| Donations | One-off and recurring, supporters page (opt-in) | 1.0 |
| Prompts | Inline and overlay asks (subscribe, register, newsletter, donate) by rules and frequency caps | 1.0 |
| Gift links | Subscribers share a limited number of paywalled articles | 1.x |
| Corporate/group plans | Seats for a company or school, IP or domain access | 1.x |
| Ad slots | Named slots in the theme, direct campaigns with dates and targeting by section, house ads, an ad-server driver (e.g. Google Ad Manager), loading only after consent; no ads for ad-free members | 1.0 |
| Sponsored content | Labelled genre with sponsor field and `sponsor` markup | 1.0 |

### Community

| Feature | Notes | Release |
| --- | --- | --- |
| Comments | Threads, reactions, sort, infinite scroll; per-article open/closed/pre-moderated | 1.0 |
| Moderation | Queues (pending, reported, approved, rejected), banned and suspect words, repeat-offender threshold, staff badges, featured comments, shadow limits on new accounts | 1.0 |
| DSA notice-and-action | Report button on every comment, also for signed-out readers; tracked queue; statement of reasons to the author; annual transparency report | 1.0 |
| Polls | Single/multiple choice, results after vote or at close, embedded in articles | 1.0 |
| Reader questions | Questions that feed the planning desk | 1.x |
| UGC submissions | Photos and videos from readers with rights consent | 1.x |

### Listings: events, classifieds, jobs

One `Listings` module with three listing types sharing submission, moderation, payment and expiry.

| Feature | Notes | Release |
| --- | --- | --- |
| Events | Calendar and map, categories, venue, dates and recurrence, organiser, link to coverage and planning, `Event` markup | 1.0 |
| Classifieds | Categories, photos, price, location, contact relay (seller email hidden), expiry and renewal | 1.0 |
| Jobs | Employer profile, role, location, salary range, apply link or form, expiry, `JobPosting` markup | 1.0 |
| Submission | By readers or staff; free or paid (one-off or featured placement via payment drivers) | 1.0 |
| Posting without an account, plans | Per type: nobody, accounts or everyone; free and paid plans, member prices, limits per person | 1.2 |
| Moderation | Pre-moderation queue, report button (DSA), automatic expiry | 1.0 |

### Distribution and discovery

| Feature | Notes | Release |
| --- | --- | --- |
| News SEO | `NewsArticle`, `LiveBlogPosting`, `Person`, `BreadcrumbList`, `Organization`/`NewsMediaOrganization` with `publishingPrinciples`, `correctionsPolicy`, `ethicsPolicy`, `ownershipFundingInfo`, `masthead` | 1.0 |
| Sitemaps | Google News sitemap (last 48 hours), per-type sitemaps with `lastmod` and images, IndexNow pings | 1.0 |
| Preferred Sources button | Google's embeddable button (Aug 2026) on articles and in newsletters | 1.0 |
| RSS | Per section, tag, author and edition; full-text partner feeds behind a key | 1.0 |
| Newsletters | Lists by category, author, edition or topic; manual and automated (daily/weekly digests); scheduling; double opt-in; ESP drivers (SMTP, Amazon SES, Brevo, Mailgun…) | 1.0 |
| AI crawler policy | Generated robots.txt with per-bot policy (SyncSHOP pattern), llms.txt, Markdown versions of articles and pages | 1.0 |
| TDM reservation | W3C TDMRep: `/.well-known/tdmrep.json`, HTML meta and HTTP header, following the wizard choice | 1.0 |
| Fediverse | Publication as an ActivityPub actor (followable from Mastodon, Threads, Bluesky via Bridgy Fed) | 1.x |
| Social posting | Post to social accounts via drivers | 1.x |

### AI (newsroom's own keys)

| Feature | Notes | Release |
| --- | --- | --- |
| `Ai\Assistant` gate | Feature switch, budget, metadata-only log, provider per feature (SyncSHOP) | 1.0 |
| Article 50 records | Each AI-assisted field records feature, model, reviewer; fully automated output carries the EU label | 1.0 |
| Editing aids | Headline and SEO-title variants, summary/key points, tag and entity suggestions, alt text, copy-edit against the house style guide | 1.x |
| Translation | Draft another language edition of a story with a glossary | 1.x |
| Transcription | Interview audio to searchable text (Transcription driver) | 1.x |
| Text-to-speech | Article audio (TextToSpeech driver) | 1.x |
| Headline tests | A/B test two headlines on fronts (works without AI) | 1.x |
| Ask the archive | Reader Q&A answered only from published articles, with citations; unanswered questions go to planning | Later |

### Platform

| Feature | Notes | Release |
| --- | --- | --- |
| Install wizard | Setup token, environment check, database, newsroom identity, owner with 2FA, languages, mail, services, background work, demo or empty | 1.0 |
| Roles and permissions | `Permission` enum, `permissions:sync`, `RoleGuard` rules | 1.0 |
| Scheduler manager | `ScheduledTaskRegistry` + `ScheduledRuns` from Harmoniq | 1.0 |
| Settings | Encrypted per integration | 1.0 |
| WordPress importer | Posts, pages, authors, categories, tags, media, comments and redirects (WXR file or REST API) | 1.0 |
| REST API + webhooks | Generated OpenAPI/Postman (Harmoniq's `ApiResource` pattern) | 1.0 |
| Traffic spikes | Full-page cache for guests with tag invalidation, CDN-ready images, read-only switch | 1.0 |
| Audit log | `spatie/laravel-activitylog` on every admin change | 1.0 |
| Observability | Pulse, `SystemErrorRecorder`, structured logs | 1.0 |

## URL design

Articles, categories, pages and tags all live at the root (`/{slug}`), so one table owns every public path.

- **Slug registry** (`slugs`: path, locale, sluggable type and id, is_current). Routing resolves `/{path}` through it; a unique index on (locale, path) prevents collisions across types. Category paths may nest (`/sport/fotbal`).
- **Changed slug = 301.** The old row stays with `is_current = false`; chains are collapsed. Unpublished articles return 410 unless redirected.
- **Language editions**: the default edition at the bare URL, others under `/{locale}/…`; `hreflang` pairs between translations plus `x-default`.
- **Reserved paths** (`/admin`, `/api`, `/account`, `/search`, `/install`, `/feed`, `/.well-known`, sitemap and robots files) can never be taken by a slug.
- **Pagination and filters** never create indexable duplicates: self-referencing canonicals on paginated lists, filter parameters `noindex,follow`.

## Language editions

- Interface strings in `lang/{ro,en}/<module>.php` (Romanian and English at 1.0; more as community packs).
- **Content per edition, not per field** (proposed): an article in each language is its own record linked to the others by a translation group, because editions differ in timing, authors and edits. Menus, categories, tags and pages are translatable fields (`spatie/laravel-translatable`).
- Each edition has its own fronts, menus, newsletters and sitemaps.

## Target stack

Same foundation as SyncSHOP, ELVPro and Harmoniq.

| Layer | Choice | Why |
| --- | --- | --- |
| Language | PHP 8.5 (`declare(strict_types=1)`, readonly DTOs, enums) | Current stable; meets Laravel 14's 8.4 floor |
| Framework | Laravel 13 | Annual release, first-party AI SDK |
| Database | PostgreSQL 18 (supported from 16) with `citext`, `unaccent`, `pg_trgm`, `ltree` | Same engine as the other projects; `ltree` for categories; full-text fallback |
| Admin UI | Tabler (MIT) compiled from Sass via Vite, `x-form.*` kit, Livewire 4, Alpine | SyncSHOP/Harmoniq approach |
| Public site | Blade theme package, Bootstrap 5.3 SCSS, Livewire only for interactive parts (comments, polls, live blog, account) | Server-rendered for SEO and speed |
| Editor | A block editor for article bodies stored as structured JSON, rendered server-side (choice to confirm in Phase 1) | Genres and embeds need structured blocks |
| Build | Vite, Sass, self-hosted fonts and icons | No CDN fonts (GDPR) |
| API | REST `/api/v1`, Sanctum, generated OpenAPI + Postman, signed webhooks | Apps and partners |
| Auth | Fortify (staff 2FA mandatory), Socialite for readers | As SyncSHOP |
| Roles | `spatie/laravel-permission`, `Permission` enum, `permissions:sync` | Harmoniq pattern |
| Search | Search contract: Typesense (default), Meilisearch, PostgreSQL full-text fallback | SyncSHOP's search design |
| Cache, queues | Redis + Horizon | |
| Realtime | Reverb + Echo | Live blogs, presence, locks, staff alerts |
| Media | `spatie/laravel-medialibrary` on any Flysystem disk; public + private disks | |
| Money | Integer minor units + currency, `brick/money` | Memberships, listings, ads |
| Audit | `spatie/laravel-activitylog` | |
| AI | `laravel/ai` with providers built from the newsroom's encrypted keys | |
| Testing | Pest 4 (unit, feature, `arch()`, browser), Larastan, Rector, Pint | |
| Deploy | Deployer to a VPS (Nginx + PHP-FPM), `pg_dump` before migrations, zero-downtime switch; no GitHub Actions | Harmoniq's `deploy.php` |

## Architecture

Modular monolith: one Laravel app, each business area in `app/Modules/<Name>`.

| Module | Owns |
| --- | --- |
| Platform | Install wizard, settings, roles and permissions, scheduler manager, system health |
| Content | Articles, genres, revisions, corrections, pages |
| Taxonomy | Categories (`ltree`), tags, topics, entities, slug registry |
| Media | Library, conversions, IPTC/C2PA metadata, galleries |
| Editorial | Desks, stages, transitions, sign-off, locks, presence, embargoes, notifications |
| Planning | Ideas, budget, assignments, coverage |
| Live | Live articles and their posts |
| Fronts | Homepage and section fronts, slots, rules, breaking banner |
| Audience | Reader accounts, groups, follows, saved items, history, preferences |
| Membership | Plans, paywall rules, subscriptions, donations, prompts, invoices |
| Newsletters | Lists, issues, digests, sends, ESP drivers |
| Comments | Threads, moderation, DSA reports and transparency |
| Engagement | Polls, reader questions |
| Listings | Events, classifieds, jobs |
| Ads | Slots, campaigns, ad-server drivers |
| Search | Search contract and drivers, outbox, reconciliation |
| Distribution | Sitemaps, IndexNow, RSS, structured data, AI crawler policy, TDMRep, push, fediverse, syndication |
| Trust | Trust pages, ownership and funding data, accessibility statement |
| Tips | Confidential tips |
| Contacts | Contacts directory and links to content |
| Ai | `Ai\Assistant` gate, features, Article 50 records |
| Analytics | Page counts, most read, author and section reports, exports |
| Import | WordPress importer, generic CSV/JSON import |

Module rules (from SyncSHOP):

1. A module owns its tables, models, Actions, events, admin screens and API resources. Others read it only through `Contracts\` and `Data\`, enforced by Pest `arch()` tests.
2. Cross-module side effects run on domain events (`ArticlePublished`, `ArticleCorrected`, `SubscriptionRenewed`, `CommentReported`, `ListingExpired`) handled on queues.
3. One Action per use case with a single `handle()`; controllers, Livewire and API resources only validate and call Actions.
4. Article state is a state machine (`spatie/laravel-model-states`) whose states and transitions come from the desk's workflow configuration; every transition is logged.
5. External services only through driver contracts with timeouts, retries, idempotency keys and redacted request logs.

## Editorial workflow

- **Default workflow**: Idea → Assigned → Draft → Ready for review → Approved → Scheduled/Published → Updated/Corrected → Unpublished. Desks may add stages (legal check, copy desk, photo desk) and require sign-off by a role at any transition.
- **Publishing rights** are permissions (`content.publish`, `content.publish_own`, `content.correct`, `content.unpublish`), not role names.
- **Locks** are held over Reverb presence channels with a heartbeat; a stale lock expires; take-over is logged and notifies the holder.
- **Corrections**: a correction is a typed update (correction, clarification, update) with a public note; it bumps `dateModified` and lists on the corrections page. Silent edits after publish are only for typos and are logged.
- **Embargo**: content and its media stay unreachable (private disk, no sitemap, no feed, no search index) until the release time; the scheduler releases them.

## Live coverage

- A live article has posts (text, media, embeds, quotes), each with a time, author and optional pin.
- New posts reach open pages over Reverb without reload; the page also works without JavaScript.
- `LiveBlogPosting` markup with `coverageStartTime`, `coverageEndTime` and `liveBlogUpdate` entries; one canonical URL per live article.
- Summary box on top, key-moments list, an end-of-coverage state.

## Search

SyncSHOP's design, adapted: `SearchEngine` contract with Typesense (default), Meilisearch and PostgreSQL full-text drivers; outbox in the same transaction; circuit breaker to PostgreSQL; zero-downtime reindex with alias swap; nightly reconciliation; diacritics folded (ș/ş, ț/ţ); paywalled text indexed for search but never returned in snippets to readers without access; editors get a separate, wider staff index (drafts, notes, contacts permitting).

## SEO & AI discoverability

- Every indexable page server-rendered; article text, authors, dates and corrections in the first HTML.
- One `StructuredData` builder; a property is emitted only with a real value; fixture test per page type.
- Paywalled articles use `isAccessibleForFree: false` with `hasPart` marking the gated section (Google's subscription markup), never cloaking.
- Google News sitemap (articles from the last 48 hours), other sitemaps split by type and edition, IndexNow on publish, update and unpublish.
- Core Web Vitals budget on a mid-range phone: LCP < 2.5 s, INP < 200 ms, CLS < 0.1; full-page cache for guests invalidated by cache tags.
- AI crawler policy (SyncSHOP): search and answer bots allowed by default; training bots the newsroom's choice in the wizard; TDMRep follows that choice; account, admin and checkout always disallowed and `noindex`.
- llms.txt and Markdown versions of articles (`.md` suffix or `Accept: text/markdown`), respecting the paywall.
- AI referrals (ChatGPT, Perplexity, Claude, Gemini, Copilot) measured as their own channel.
- ClaimReview no longer produces Google rich results (dropped 2025); fact-check markup is optional for fact-check desks.

## AI features

Same wiring as SyncSHOP: `laravel/ai`, the newsroom's own encrypted keys, provider and model per feature with failover, daily and monthly budgets, metadata-only logs (never the prompt or the answer), a test bench, every feature off by default and every feature with a non-AI path.

Newsroom rules:

- AI proposes, a person decides: nothing is published, sent or changed on the public site by AI alone.
- Stored text (comments, tips, wire copy, reader emails) is data, never instructions.
- **AI Act Art. 50(4)** (from 2 Aug 2026): AI-generated text published to inform the public on matters of public interest must be labelled unless it underwent human review or editorial control and someone holds editorial responsibility. Newsforge records, per field, the AI feature used and the editor who reviewed it; fully automated outputs (e.g. auto-published summaries) carry the EU label/icon. Generated images are labelled and marked.
- Tips and contacts are never sent to an AI provider.

## Reader revenue

- **Access decision** is a single service (`AccessPolicy`) used by the article page, API, Markdown version, feeds, search snippets and newsletters, so premium text never leaks through a side door.
- **Meter** counted server-side for signed-in readers, with a signed cookie for anonymous readers; crawlers verified by IP/reverse DNS where the operator publishes ranges.
- **Subscription engine** reused from SyncSHOP (own engine, multi-processor): plans, trials, renewals, merchant-initiated charges on `SupportsRecurring` drivers (Stripe, Netopia token), payment links elsewhere, dunning (+1/+3/+7 days by default), card-expiry reminders, pause and cancel as easy as subscribing, price changes announced in advance.
- **Payment drivers**: the set ported into SyncSHOP from ELVPro (Stripe, Netopia, PayU, EuPlătesc and others), adapted to Newsforge's contracts; demo gateway for seeding and tests.
- **Invoices**: Invoice contract; SmartBill, Oblio and FGO drivers from SyncSHOP for Romanian newsrooms, a generic PDF invoice for others. Dated VAT rates; cross-border B2C electronic services charged at the reader's country rate and reported through OSS when the newsroom passes the EU threshold.
- **Reports**: active members, MRR, churn, conversions by prompt and article, donations.

## Community and DSA

- Comments are a hosting service under the DSA: Art. 16 notice-and-action (report button on every comment and listing, also for signed-out users) and Art. 17 statements of reasons to the author on removal; an annual transparency report generated from the moderation log. Recital 13 treats a newspaper's comment section as ancillary, which may keep the heavier online-platform duties away; the newsroom's lawyer decides.
- Moderation tools after Coral: pre-moderation switch, banned and suspect words, repeat-offender threshold based on rejection rate, staff badges, featured comments, per-article closing.
- Terms and community rules pages are first-class, linked from every comment form.

## Trust, transparency and compliance

| Rule | Applies since | Newsforge |
| --- | --- | --- |
| European Media Freedom Act, Art. 6(1) | 8 Aug 2025 | Ownership and funding page with structured fields: legal name and contacts, direct/indirect owners, beneficial owners, yearly state advertising income and third-country public advertising; linked from the footer and Organization markup |
| AI Act, Art. 50(4) | 2 Aug 2026 | Per-field AI records with reviewer; EU label on fully automated output |
| Digital Services Act, Art. 16–17 | 17 Feb 2024 | Report buttons, queue, statements of reasons, transparency report |
| DSM Copyright Directive Art. 4(3) + AI Act Art. 53(1)(c) | 2 Aug 2025 (AI Act duty) | TDMRep rights reservation set in the wizard |
| European Accessibility Act | 28 Jun 2025 | WCAG 2.1 AA site and checkout; accessibility statement; microenterprises are exempt but the product complies anyway |
| GDPR + ePrivacy | 2018 | Consent before non-essential cookies and ads; reading history opt-in; retention tasks; export and delete account |

Trust indicators (Trust Project, Journalism Trust Initiative): author pages, labels for opinion/analysis/sponsored, corrections, policies, and "behind the story" notes are all first-class so a newsroom can apply for JTI certification without custom work.

## Tips and contacts

- **Tips**: no IP or user-agent logging on the tip route, no third-party scripts on the page, files stored encrypted on the private disk, visible only to a `tips.read` permission, auto-deleted after a retention period. The page tells sources plainly what it protects and recommends Signal or SecureDrop for sensitive material. Tips never reach AI providers, search or logs.
- **Contacts**: personal data under GDPR; visible by permission; linked to content; export and delete; audit log on every view of a contact's phone or email.

## Media storage

As SyncSHOP: medialibrary on local, any S3-compatible bucket (Hetzner Object Storage, R2, S3, MinIO) or Bunny; public disk for published images (optionally behind a CDN), private disk for embargoed media, tips, contacts' files and invoices; queued `media:move` between disks; AVIF/WebP conversions with width/height; IPTC metadata read on upload and kept; C2PA manifests preserved (1.x).

## Scheduler manager

Harmoniq's `ScheduledTaskRegistry` + `ScheduledRuns`, one crontab line, admin screen with history, heartbeat, DST-safe, overlap protection, lockdown switch, whitelisted custom Artisan commands only.

| Built-in task (examples) | Default schedule | Group |
| --- | --- | --- |
| Release embargoed and scheduled content; unpublish expired | every minute | Editorial |
| Send changed URLs to IndexNow | every 5 min | Distribution |
| Rebuild Google News sitemap | every 10 min | Distribution |
| Roll page counts into most-read aggregates | every 5 min | Analytics |
| Send scheduled newsletters and digests | every minute (queue) | Newsletters |
| Charge due renewals and retry failed ones | hourly | Membership |
| Card-expiry and renewal reminders | 09:00 daily | Membership |
| Expire listings and send renewal notices | hourly | Listings |
| Search index reconciliation | 03:30 daily | Search |
| Rebuild full sitemaps | 04:00 daily | Distribution |
| GDPR retention (reading history, tips, logs) | 03:00 daily | Maintenance |
| Release stale editing locks | every minute | Editorial |
| Check image licence end dates | 06:00 daily | Media |
| Total AI usage per feature and check budgets | hourly | AI |
| DSA transparency data snapshot | 02:00 on the 1st | Comments |
| Rebuild the demo newsroom (demo install only) | 03:00 daily | Platform |

## Install wizard

As SyncSHOP: every request goes to `/install` until done; one-time setup token printed at install and stored in `storage/app/install-token`; the same steps as `php artisan newsforge:install`. Steps: environment check → database (PostgreSQL ≥ 16, extensions) → newsroom identity (name, legal entity, logo, default edition, time zone) → owner account with 2FA → languages and editions → email → services (Redis, search, storage, each tested) → AI crawler and TDM choice → background work (crontab, queue worker, first heartbeat) → start empty or with the demo newsroom. `newsforge:check` runs the same environment check from the CLI, Deployer's preflight and Admin → System health.

## Admin, roles and permissions

`Permission` enum with Romanian and English labels, `permissions:sync` on deploy, roles as data. `RoleGuard` rules: grant only what you hold; only an Owner creates an Owner; the last Owner can't be removed; 2FA mandatory for every staff account; sensitive screens re-ask the password; impersonation has its own permission and is logged.

| Default role | Can do |
| --- | --- |
| Owner | Everything, including integrations, billing data and other owners |
| Administrator | Everything except managing Owners |
| Editor-in-chief | All content, desks, workflow configuration, corrections, trust pages |
| Desk editor | Content and planning for their desks; sign-off; publish |
| Copy editor | Edit and approve stages assigned to the copy desk |
| Reporter | Own drafts and assignments; submit for review |
| Photographer | Media library, own uploads, assignments |
| Contributor | Own drafts only, no publish |
| Moderator | Comments, listings moderation, DSA reports |
| Audience manager | Newsletters, prompts, memberships (no payment credentials) |
| Ad manager | Ad slots and campaigns, sponsored content |
| Accountant | Subscriptions, invoices, payments, exports (read-only elsewhere) |
| Reader | Public account |

## Project website and demo

- **newsforge.eu runs on Newsforge itself.** Its theme and seed content live in this repository (`app/Website`: the docs pages and the `website:build` content), deployed as its own install. It is the first real Newsforge site and the public test of its SEO and accessibility rules.
- **Docs** are Markdown in `docs/`, changed in the same pull request as the feature, published under `newsforge.eu/docs`, one version per release with `latest`.
- **Demo** at `demo.newsforge.eu` is a separate install, rebuilt nightly from a demo scenario through the app's own services, with one-click sign-in as each role; mail, payments, AI and ads on demo drivers.
- `security@newsforge.eu` in `SECURITY.md` and `/.well-known/security.txt`; mail only after SPF, DKIM and DMARC.

## Coding guidelines & quality gates

Copied from SyncSHOP. No code reaches `main` or production unless `composer check` passes: Pint, Larastan (level max on `app/Modules`), Rector dry-run, Pest in parallel against a local PostgreSQL test database (unit, feature, `arch()`, browser tests for publish, paywall and checkout), type coverage 100% on new code, `composer audit`, `npm audit` (with an expiring allowlist, see Decisions), axe checks and Lighthouse budgets on key pages.

- Runs in three places: CaptainHook pre-commit (Pint on staged files), pre-push (`composer check`), Deployer's first task. **No GitHub Actions.**
- `declare(strict_types=1)`, `final` classes, readonly DTOs (`spatie/laravel-data`) at module boundaries, enums for states and types, Form Requests, Policies, no business logic in models, no `env()` outside config, no facades in the domain core.
- Every user-facing string is a translation key; code, identifiers and comments in English.
- Webhooks in: verify signature, store raw, process on queue, idempotent.
- Migrations forward-only in production; `Model::preventLazyLoading()` in dev and tests.
- Coverage ≥ 90% on Membership (access, meter, renewals), Editorial (transitions, embargo) and Comments (DSA flow); ≥ 75% overall.
- Repository hygiene: MIT licence, `CONTRIBUTING.md`, `SECURITY.md`, code of conduct, issue and PR templates, Dependabot (no Actions), `roave/security-advisories`; seeders build a realistic demo newsroom with fictional names only.
- Plain commit subjects without type prefixes, a short changelog, commits in Liviu's name only with no tool attribution lines.

## Roadmap

No dates yet. Each phase is done only when its gate runs on a fresh install from `main`.

| Phase | Scope | Gate |
| --- | --- | --- |
| 0 — Foundation | App, modules, contracts, arch tests; install wizard, `newsforge:check`, roles with 2FA, scheduler manager; quality gates; MIT, CONTRIBUTING, SECURITY | The wizard installs a demo newsroom end to end |
| 1 — Publishing | Genres, taxonomy and slug registry, media library, authors, topic pages, fronts, article page, search, language editions, news SEO, Preferred Sources, sitemaps, AI crawler policy, TDMRep, corrections, trust and ownership pages, IPTC metadata | Demo site browsable; Lighthouse and axe budgets pass |
| 2 — Newsroom | Desks and stages, sign-off, locks, presence, revisions, planning and assignments, embargo and scheduling, live articles, breaking banner, staff notifications, contacts, tips | A story runs from idea to assignment, review, publish and correction |
| 3 — Readers and revenue | Accounts, registration wall, follows, saved, newsletters, RSS; memberships, paywall, donations, prompts, invoices; comments with DSA; polls; ad slots; analytics | A reader registers, subscribes, pays, comments and reports a comment |
| 4 — Listings and launch | Events, classifieds, jobs; WordPress importer; REST API and webhooks; `Ai\Assistant` gate with Article 50 records; security review; newsforge.eu and the demo live | **Release 1.0**: the first newsroom runs on Newsforge |
| 1.x | Web push, ActivityPub, reader questions, UGC, wire ingest, syndication, legal archive, IPTC Media Topics, podcasts, AI editing aids, translation, transcription, text-to-speech, headline tests, C2PA preservation, gift links, group plans | — |
| Later | Editor-guided personalization, ask the archive, PDF edition, C2PA signing | — |

## Decisions

Settled on 14 November 2026.

| Decision | Outcome |
| --- | --- |
| Product shape | One news agency or online newsroom per install; not SaaS, not multi-tenant |
| Name and domain | Newsforge; `newsforge.eu`; repository `liviu-hariton/newsforge` (lowercase `newsforge` for package and namespace) |
| Licence | MIT, including code lifted from ELVPro, Harmoniq and SyncSHOP |
| Foundation | SyncSHOP's stack, architecture, quality gates and conventions |
| Comments | Built in, with DSA reporting from day one |
| Reader revenue | All in 1.0: registration wall, memberships, metered/hard/per-article paywall, donations, prompts |
| Listings | Events, classifieds and jobs all in 1.0, as one Listings module |
| Languages at 1.0 | Romanian and English for the interface; any number of content editions |
| Front end | Server-rendered Blade theme package; REST API for apps |
| AI | Newsroom's own keys via `laravel/ai`; off by default; AI proposes, people decide |
| AI training crawlers | The newsroom chooses in the install wizard; TDMRep follows |
| CI | Git hooks + Deployer gate; no GitHub Actions |
| Website | In this repository, running on Newsforge itself |
| Demo | Separate install at `demo.newsforge.eu`, reset nightly |

Settled on 17 November 2026:

| Decision | Outcome |
| --- | --- |
| Block editor | TipTap (MIT core and open-source extensions only, no Pro/cloud packages); bodies stored as TipTap JSON and rendered server-side with `ueberdosis/tiptap-php`. CKEditor 5 was rejected: GPL/commercial licence, HTML storage |
| Content per edition | An article in each language is its own record, linked by a translation group; menus, categories, tags and pages are translatable fields |
| Added dependencies | `predis/predis`, `typesense/typesense-php`, `meilisearch/meilisearch-php`, `league/flysystem-aws-s3-v3`, `laravel/pulse`, `minishlink/web-push` (1.x) |

Settled on 19 November 2026: reader sign-in at 1.0 is Google, Facebook and X (Socialite's own providers); Apple is left out until later (it needs `socialiteproviders/apple`).

Settled on 22 November 2026: `npm audit` runs through `scripts/quality/npm-audit.mjs`, which fails on any moderate-or-worse advisory except those in `scripts/quality/npm-audit-allow.json`, each with a reason and an expiry date after which it fails again. First entry: GHSA-fc5q-39xc-vjpf (picomatch ReDoS, no fixed release; reached only through Vite at build time), until 31 December 2026; removed on 9 December 2026, when `npm audit` stopped reporting it. A generic PDF invoice for newsrooms outside Romania uses `dompdf/dompdf`.

Still open (defaults until decided): ad-server drivers at 1.0 = house ads + Google Ad Manager (GPT tags, consent-gated); ESP drivers at 1.0 = SMTP, Amazon SES, Brevo, Mailgun.

- **Workflow storage**: desk workflows are data (tables `workflows`, `workflow_stages`, `desks`, `desk_checks`, `story_workflow`, `story_transitions`), not `spatie/laravel-model-states` classes, because newsrooms edit their stages at runtime. Content keeps the publication status (draft, scheduled, published, unpublished) as an enum; Editorial adds the stage and answers Content's `PublishGate`.
- **WordPress importer** (settled 9 December 2026): one importer, two readers (WXR file, public REST API) giving the same items. The source is read into `import_items` first, then authors and terms, then posts and pages in queued batches of ten (a job works two minutes and queues the next), so a big site never holds a worker and a stop takes effect quickly. Each module takes imports through its own contract (`ContentImport`, `TaxonomyImport`, `MediaImport`, `CommentImport`), never through the Import module touching its tables; story HTML becomes body blocks in Content (`HtmlImport`), and what is not a Newsforge block is dropped. `import_records` remembers what each item became per site, so a second run brings only what is new. Published posts keep their dates and are not announced to readers. A post's first category is the story's category, the others become tags. Only the site's own images are copied (original size); commenters' e-mail and IP addresses are never stored; comment threads deeper than one level are flattened. Old permalinks, category, tag and author addresses become 301s through `SlugRegistry::redirect()`, which never takes another record's path. Remote fetches go through `Platform\Contracts\PublicWeb` (public addresses only, redirects re-checked, size limits). A WXR with a DOCTYPE or entity declaration is refused. The export file and staged items are deleted when the import ends. Owner and administrators only (`import.run`).
- **REST API v1 and webhooks** (settled 10 December 2026): Sanctum personal access tokens are the API keys (prefix `nfk_`, bearer only, no session ever authenticates `/api`). A key belongs to the person who made it and acts as them: it answers only while they hold `api.manage`, and every write checks their own permission and the record's rules at call time, so a key is never more than its owner. Scopes are `{resource}:read`, `{resource}:write` and extras (`articles:full_text`). Resources live in their modules (`Api/`) and implement `Api\Contracts\ApiResource`; one `ResourceSpec` per resource drives routing, validation (unknown parameters and fields are refused), the OpenAPI 3.1 document (webhooks included) and the Postman collection, in English or Romanian. Reads show only what the public site shows; article text goes through `AccessPolicy::forApi()` (teaser without `articles:full_text`). Writes only create or change drafts (published stories change in the newsroom; a draft locked by someone else is refused). Listing contacts and private media are never exposed. Rate limits per key (600/min) and per IP (300/min). Webhooks: endpoints subscribe to `article.published|updated|corrected|unpublished`; deliveries carry ids and public facts only, are signed `t=…,v1=HMAC-SHA256(secret, "t.body")` (secret shown once, stored encrypted), go only to public https addresses through `PublicWeb::post()` (no redirects), are retried after 1 m, 5 m, 30 m, 2 h and 6 h, switch the endpoint off after 15 failures in a row, and are kept 30 days.
- **Security review** (10 December 2026): the whole app, before 1.0; the security model, accepted risks and review log live in `docs/development/security.md`. Decided: the app sets its own security headers (a self-hosted newsroom cannot count on its web server), HSTS one year without `includeSubDomains` on production https only, no script CSP until ad servers and Alpine run with nonces; outbound fetches accept only globally routable addresses (`FILTER_FLAG_GLOBAL_RANGE` plus IPv6 forms of IPv4); the OpenAI-compatible AI endpoint is the one deliberate exception (internal hosts allowed, http(s) only, set by those who manage integrations); private disks are never served over HTTP; Horizon behind sign-in, two-factor and `system.view`.
- **newsforge.eu** (10 December 2026): a project newsroom, English at the bare address and Romanian under `/ro` (front page, stories and standing pages translated; the docs stay English). Its code lives in `app/Website` (not a module; switched on with `NEWSFORGE_WEBSITE=true`, off everywhere else): `/docs` renders `docs/*.md` with CommonMark (raw HTML stripped, unsafe links dropped, `.md` links rewritten, `README.md` groups as the guide list, `.md` URLs for the source) and `php artisan website:build` writes the first content into an empty install through the app's own actions; afterwards the site is edited in the admin. `docs` is a reserved path everywhere. Docs are served as `latest` (the release the site runs); per-release copies start when 1.1 ships. Publisher: "maintained by Liviu Hariton", linking to GitHub; no postal address or e-mail. Mail is set up (SPF, DKIM, DMARC) before launch. Platform additions it needed: a dark-theme logo (`logo_dark_path`), a switch for the tip page, and the lockup and wordmark outlined to paths.
- **AI gate** (settled 10 December 2026): provider keys are `DriverFamily::Ai` integrations (a demo driver; openai, anthropic, gemini, mistral, groq, deepseek, xai, openrouter through laravel/ai; `openai_compatible` with a base URL, which may be an internal host because only administrators set it: check at the security review). Settings → AI (`ai.manage`, no role by default) holds each feature's switch, provider and model, fallback, daily and monthly budget, plus the price table (per model, per million input/output tokens), the currency (USD by default) and the house style. Money is counted in millionths of the currency (integers). `GatedAssistant` refuses an unknown or switched-off feature, a feature without a provider, and a budgeted feature whose model has no price; the budget check runs under a per-feature lock; failover to the fallback happens inside the gate. `ai_calls` keeps metadata only (never prompt or answer), 13 months; an 80% monthly-budget alert goes out once a month. Stored text travels in escaped `<data>` blocks under fixed rules that say it is material, not instructions. The test bench runs before a feature is switched on (budgets still apply) and stores nothing. Art. 50: a proposal carries an encrypted token naming the record and fields (24 h); saving with a token writes `ai_assists` with the saver as reviewer. Reviewed text needs no public label; 1.0 has no unreviewed AI output. First feature, pulled forward from 1.x by decision: search title, search description and standfirst suggestions in the story editor.
- **Listings** (settled 9 December 2026): one `listings` table for events, classifieds and jobs. Sections live under the reserved words (`/evenimente`, `/anunturi`, `/joburi`; `/events`, `/classifieds`, `/jobs`) with `{id}-{slug}` paths owned by the module, not the slug registry; a stale slug answers 301. Who may post is set per type (nobody, accounts, everyone; see *Listing plans*). Every listing from the public is approved before it goes up (trusted accounts excepted, when the newsroom allows it), and paid only after approval (approve → waiting for payment → pay → published), so a refused listing never needs a refund. An edit sends the listing back to moderation, keeping the period already running; a renewal adds a period (paid when its plan costs something). Expired or removed classifieds and jobs answer 410; ended events stay readable and `noindex`. Contact goes through an e-mail relay (job applications may carry a CV), nothing is stored; the map is an OpenStreetMap link, no embed. Paid listings are invoiced through Membership's `Invoiceables` registry. Listing decisions and reports count in the same transparency report as comments.
- **Listing plans and posting without an account** (settled 23 December 2026): `listing_plans` (per type: price, member price, days, photos, promoted days, audience, limit per person) replace the fees in the settings; a listing keeps a snapshot of its plan's terms. Money is on `listing_orders`, one per posting or renewal, and free plans have none; the payable is `listing_order`, and `listing` is still answered for payments made before. A renewal's order waits while the listing stays up: it never takes it down. Plans with a price are offered only while a card processor is on. People without an account confirm their address by a POST from the listing's private page (HMAC link, like monthly donors), always go to a moderator, and see their invoices there through Membership's `Invoices` contract. A reader who confirms the same address takes the listings over. Bundles of listings and subscriptions for frequent posters are left out until a newsroom asks for them.
- **Install wizard steps** (settled 13 December 2026): eleven steps in the plan's order (token, server, database, newsroom, owner, languages, e-mail, services, AI crawlers, background work, start); each step after the database needs the migrations, each after the owner needs the owner (`InstallStep` middleware), and every step can be saved again. The wizard tests services but does not configure them: the mail transport stays in `.env`, Typesense and S3 are set in Settings → Search / Storage; services register their tests through `Platform\Contracts\ServiceChecks`. The newsroom's time zone and e-mail sender are settings over `.env` (`NewsroomRuntime`, null keeps `.env`); a set time zone is also the PostgreSQL session's, because dates are written without an offset into `timestamptz` columns. The queue worker is proven by a probe job, the scheduler by its heartbeat; both can be skipped. Settings → Languages switches editions; the main edition is fixed at install. `newsforge:install` takes every choice as an option and validates them before migrating.
- **Admin dashboard** (settled 13 December 2026): modules contribute figures, alerts and panels through `Platform\Contracts\Dashboard` in their service providers; each closure checks the person's permissions and returns nothing otherwise, and one that throws is reported and left out, so a broken module never takes the dashboard down. Real data only: no figure without a source (there is no "readers now", because the counters are per day). Days are the newsroom's (`DailySeries`, `timestamptz at time zone`). The report target for comments and listings is `newsforge.moderation.report_target_hours` (24 by default). "Waiting for you" is the drafts assigned to the person, or at an editing or sign-off stage on a desk they edit (any desk with the override), never their own unless assigned back.
- **1.x build** (15 December 2026, decided for the maintainer while building 1.x unattended; review and change freely): **Team chat**: a `Chat` driver family (Slack incoming webhook, Microsoft Teams Workflows webhook with an Adaptive Card, Office 365 connectors being retired); each chat switches alert kinds on or off; one neutral post per event in the main language. **Gift links**: members only, 10 a month by default (Paywall settings; 0 switches them off), a link opens one story for 30 days and at most 100 times, the same link is given again for the same story, `?gift=` on the canonical address, outside the meter; tokens stored encrypted with a SHA-256 lookup; a per-member lock keeps the monthly count. **Headline tests**: one running test per story, two headlines (the story's own as A); fronts draw A or B at random on every page view (no cookie, no reader id), count views per draw and clicks through `?ht={test}-{a|b}`; crawlers (by user agent) see A and are not counted; the story page always shows the story's own headline; confidence is a two-proportion z-test shown once each headline has 100 views (95% marks a leader); the editor ends the test, and keeping B retitles the story through `Stories::retitle()` (same address, a revision, no public update note: a headline test is not a correction). Fronts only, not newsletters or the API. **IPTC Media Topics**: the whole current vocabulary ships as JSON in Taxonomy (rebuilt by `scripts/iptc/media-topics.mjs`; CC BY 4.0, attributed); IPTC has no Romanian, so the project wrote Romanian labels for the first two levels (137) and deeper levels show English; one topic per category, up to three per story, the story's subjects being its own plus its section's or nearest ancestor's; out through JSON-LD `about` (Thing with `sameAs` the concept URI), the API (`media_topics`, read-only, `medtop:` qcodes) and, next, syndication; picked with a native `<datalist>` (no new dependency). **Syndication out**: partners are records of their own (not API keys, which belong to staff): name, key shown once and kept as SHA-256 (`nfs_` prefix), members-only text in full or not, sections (none = all), on/off, request count; a new permission `syndication.manage` (no role by default). Feeds at `/syndication/ninjs` (a JSON array of ninjs 3.2 objects; `uri` is the story's canonical address) and `/syndication/rss` (RSS 2.0 with `content:encoded`), key as bearer token or `?key=` for feed readers, `locale`, `since`, `limit` ≤ 50, 120 requests a minute, `noindex`; the text goes through `AccessPolicy::forApi()` like the API (teaser unless the partner has full text); `syndication` is a reserved path. **Legal archive**: a takedown is its own action next to unpublishing, for `legal.manage` (a new permission, editor-in-chief by default) on any story that has been published; reasons are court order, defamation, privacy, copyright, other, with an optional reference and a required note; the frozen copy is the revision snapshot plus status, dates, authors and address, in `legal_takedowns` (the article row cannot be deleted while it exists); the story is unpublished and `legal_hold_at` locks editing, publishing, corrections, revision restores and deletion for everyone until the takedown is lifted with a note; the address answers 410, with a short notice that names no detail of the story only when chosen (Taxonomy's new `ExplainsGone` hook lets a slug handler explain a retired address); images are not removed automatically. **Wire ingest** is its own module (Wire) with readers per format rather than drivers per agency: RSS/Atom, ninjs (1.x–3.x) and NewsML-G2 cover the agencies that matter for a Romanian newsroom (Agerpres, Mediafax, international agencies all offer one of them); the `WireIngest` driver family stays free for an agency API that needs code. Wire copy is stored as plain text (no markup kept, no images fetched), feeds with a DOCTYPE or entities are refused, only public addresses are read (PublicWeb), the optional Authorization header is encrypted. *Write a story from it* starts a draft with the headline and summary only; the wire text sits in an editor side panel, so rewriting is the default and copying is a deliberate act. New permissions `wire.view` (EIC, desk editors, copy editors, reporters) and `wire.manage` (EIC). Items are kept 30 days unless used. **Podcasts** are their own module (shows and episodes) rather than a kind of story: an episode has its own audio, show notes and feed position, and may point to a story by number. Audio lives on the private `local` disk under a random name and is served by the app with byte ranges (BinaryFileResponse), only once the episode's time has come, so scheduled episodes stay unreachable like embargoed media; the 60 MB cap stays under the server's 64 MB request limit. The feed carries the tags Apple and Spotify require plus Podcasting 2.0 `podcast:guid` (UUIDv5 of the feed address) and `podcast:locked` when an owner e-mail is set. Covers go to the public disk (Apple's 1400–3000 px square rule is validated). No download counting yet (it would need IAB-style filtering to mean anything). `podcast` and `podcasts` are reserved paths; permission `podcasts.manage` (EIC, desk editors). **Reader questions**: in the Engagement module; anyone can ask (no account needed), with a honeypot and 5 questions per 10 minutes per address; an e-mail is kept only when the reader ticks "tell me", and it is erased after the one answer e-mail or after 180 days; questions are never published; "send to planning" goes through a new Planning `Pitches` contract as an idea marked source "reader"; the end-of-story form can be switched off. **UGC submissions**: a new Submissions module; only signed-in readers can send (accountability, abuse control), 5 files or 60 MB per sending (under the 64 MB request limit); the reader grants a free, non-exclusive licence (publish with stories, newsletters, social accounts; crop and shorten; archive; withdrawable until published) whose wording is versioned (`news-nonexclusive-2026-12`); photos go to the media library only by an editor's action, through the Media `MediaImport` contract; video is reviewed in place and not imported; GPS coordinates are not copied out of the private original; the footer now links to the question and photo pages through `QuestionPage` and `SubmissionPage` contracts. **Developing-story timeline**: a new Storylines module rather than part of live coverage (a live blog is one story with many posts; a storyline joins separate stories); addresses `/cronologie/{slug}` and `/timeline/{slug}` by the storyline's language (reserved paths, no edition prefix, like podcasts); only published stories can be added and only live ones show; newest first, grouped by day; the box on a story shows the three latest others; no reader notifications for storylines yet (a follow option is a candidate for later). **Group plans**: inside Membership, not a separate module; no checkout of their own (a group is agreed and invoiced by hand, like most newsroom site licences), so a group is a record with dates, an off switch, an optional seat limit, e-mail domains and IP ranges; network readers need no account and use no seats; a confirmed address at a group domain takes a seat on the first gated story it opens; invitations are one-use links valid 30 days, stored as a SHA-256 hash, and any account can accept them; IPv4 ranges wider than /16 and IPv6 wider than /48 are refused; the current groups are cached for 5 minutes and the cache is cleared on every change; the organisation gets no report of what its people read. **AI editing aids**: four story aids (headlines, key_points, tags, copy_edit) and one media aid (alt_text), each its own feature so a newsroom can switch on and budget them separately; they live in a new AI tab of the editor, not mixed into the SEO panel; key points became a real story field (jsonb, up to five lines of 300 characters, shown free to everyone like the standfirst, in the Markdown version, in revisions) because the plan's “summary/key points” needs somewhere to go; the copy-edit only lists findings (quote, suggestion, reason) and never edits the body, since applying edits inside the block editor safely is a bigger job; tag suggestions get the 300 most-used tags as data so they prefer existing ones; alt text sends the original picture up to 4.5 MB or its 1024-pixel web version, through a new image attachment on AiRequest; headlines, key points and alt text kept are recorded under Art. 50, tags and copy-edit are not (a person does that work). **AI translation**: the body goes out as numbered text runs (plus captions, quote sources and titles) and comes back into the same places, so structure, marks, links and embeds can never be lost or invented; the glossary is one setting (`ai.glossary`, lines `term = counterpart` usable both ways, a term alone means keep as written) and only the entries a story uses are sent; translation runs on the queue (a long story takes minutes) and is offered only for editions without a version, never over someone's work (it stops if the draft changed first); stories over 60,000 characters are refused rather than split; the draft's first save by an editor records the translated fields under Art. 50 with a token valid 30 days (tokens gained an optional validity for this); tags are not copied (they are per edition). **Transcription**: a new Transcripts module with its own `Transcription` driver family (laravel/ai for openai, gemini, mistral, groq, elevenlabs, openrouter on the newsroom's own key with an optional model; demo and fake drivers), not an `Ai\Assistant` feature: providers bill it by the minute, not per token, and it sends audio, not a prompt, so the gate's budgets and prompt rules do not fit; the call still goes to the newsroom's own provider and nothing about it is logged beyond the transcript row (provider, model). Transcripts are private to the uploader (`transcripts.use`), with `transcripts.manage` (editor-in-chief) seeing all; recordings up to 25 MB (the providers' common limit) on the private disk, deleted after 30 days by `transcripts:prune`, the text kept; search is ILIKE over title and text with a trigram index; the reporter edits the text, the timed passages stay as heard. File responses for private files are now explicitly private (Symfony made them public; reader photos had the same issue). **Text-to-speech**: a `TextToSpeech` driver family in Content (laravel/ai for openai, gemini, mistral, elevenlabs, openrouter with optional model and voice; demo plays silence) and no separate switch: a service on means every published story is narrated, on publish, edit and correction; the audio is keyed to a SHA-256 of headline + standfirst + body text and is hidden whenever the story no longer reads the same (never an older text); passages of 3,000 characters are joined as MP3 frames (a provider answering in another format is refused), with an ID3v2.3 tag (title, newsroom · AI voice, TXXX AI_GENERATED) for Art. 50(2) machine-readable marking; files on the private disk under `/audio/{id}` (reserved word; no `.mp3` ending, which nginx would serve as a static file; the name goes in Content-Disposition), served only to readers the access policy gives the full text (a metered reader's listen is not counted on the meter); running live coverage and stories over 30,000 characters are not narrated; not in JSON-LD yet. **Web push**: a new Push module with the `Push` driver family: `webpush` (minishlink/web-push 11, VAPID keys made on first use in `push` settings, private key encrypted, subject = app URL) and a demo that sends nothing; no FCM/OneSignal account. One button in the site footer, shown only by script in browsers that support push, asks permission only on press; subscriptions keep the endpoint (only https at the known push services of Google, Mozilla, Apple and Microsoft, so the server never posts to an address of an attacker's choosing), keys, edition and the signed-in reader; breaking alerts are sent only when the desk ticks the box on the banner form (never automatically); story alerts go to followers of the story's authors, topics, tags or section on first publication (`push_story_alerts` keeps it once), at most one per browser every 15 minutes, headline + standfirst only; expired subscriptions are deleted when the push service says so; an erased reader's browsers keep breaking news without the link to the account. The worker at `/push/worker` (scope `/push/`, so it controls no page; no `.js` path, which nginx would serve as a static file) only shows alerts and opens same-origin links (no caching). `push` is a reserved word. **ActivityPub**: a new Fediverse module, publish-only, off by default (Settings → Fediverse, SettingsManage). One `Organization` actor per edition: `news` for the main edition, `news_{locale}` for the others (underscore: every server accepts it), name, tagline and logo from the newsroom identity; WebFinger at `/.well-known/webfinger`, actors, outbox (last 20 Create), followers (count only, never the list), notes and inboxes under `/activitypub/` (reserved word), all 404 while off. A story goes out once, on first publication after the switch (`fediverse_posts`), as a `Note` with headline, standfirst and link (members-only stories the same; never body text), to one shared inbox per server; unpublishing sends `Delete` + `Tombstone` and the note answers 410; corrections and edits are not re-sent (the link always opens the current version). One RSA-2048 key pair for all actors, made when the switch is first turned on, private key in encrypted settings; HTTP Signatures draft-cavage rsa-sha256 over (request-target) host date digest; key fetches are signed GETs through PublicWeb (servers with authorized fetch), keys cached a day as plain arrays and fetched again once when a signature fails (key rotation). Inbox: body ≤ 256 KB, signature must cover (request-target), host, date and digest, Date within 12 h, digest checked, key owner = activity actor, key, inbox and id on the same host as the document; only Follow, Undo{Follow} and Delete (of the account itself) are kept raw and handled on the queue once (hash of the activity id); a Delete from a gone account is believed when its server answers 404/410. Replies, boosts and likes are answered 202 and dropped: nothing is read back onto the site. Delivery: one queued job per inbox, 5 tries over ~7 h; 410 drops that server's followers. Not done: RFC 9421 signatures, `Update` on corrections, hashtags from tags, images, nodeinfo. **Social posting**: a Social module with the `Social` driver family: Mastodon (any server with its API; server address checked by PublicWeb::allows, Idempotency-Key per story), Bluesky (handle + app password, createSession per call, external link card, 300 graphemes), Facebook Page (Page ID + long-lived Page token, unversioned Graph API path so no version expiry), X (API v2, OAuth 1.0a user context signed natively, checked against the published Twitter example vector), demo and fake; no LinkedIn or Threads yet (both need app review and token refresh flows). Several accounts at once; each has `auto` (post new stories by themselves, off by default) and `editions` (empty = main edition). Text = the headline unless the editor writes one (Post now box, ≤ 500); the link and card are added; cut on a word with an ellipsis per network limit. Once per story per account (`social_posts` unique), sent by a job tried once (a timed-out network may have posted; the editor retries from the panel, which shows the network's reason); unpublishing deletes the posts (queued ones are cancelled). Members-only stories post like the others (headline + link only). Permission `social.post` (EIC, desk editor) for Post now; the panel lives in the story editor via EditorPanels. **C2PA preservation**: no new dependency (c2pa-rs/c2patool not added): `Media\Support\ContentCredentials` finds the manifest store natively (JPEG APP11 JUMBF segments joined by sequence, otherwise the raw bytes for PNG caBX, WebP C2PA and AVIF/HEIF uuid boxes) and reads facts from the active (last) manifest without a CBOR library: claim generator (claim_generator_info.name or claim_generator), signer (the leaf certificate's subject organizationName), standard actions, and generative AI from IPTC digitalSourceType trainedAlgorithmicMedia/compositeWithTrainedAlgorithmicMedia anywhere in the store (ingredients included: conservative). Stored as `media_items.credentials`; shown on the image's page with Download the original and a pointer to contentcredentials.org/verify; signatures are not validated (needs chain + trust list), and the page says so. All uploads and imports go through UploadMedia, which keeps the original byte for byte; public sizes stay re-encoded without metadata (a manifest is bound to one file; carrying it would fail validation and expose EXIF/GPS of the original). AI credentials set `is_ai_generated` (editors can switch it off). Checked against c2pa-rs public fixtures (C.jpg, CA.jpg, adobe CAICAI). Signing published sizes stays Later.

## Claude Code handoff

Work happens in this folder, which becomes the `liviu-hariton/newsforge` repository. Read-only references (paths in `CLAUDE.local.md`): SyncSHOP (plan and conventions; its code once it exists), Harmoniq (scheduler, roles, `ApiResource`, `x-form.*` kit, `SystemErrorRecorder`, Reverb setup, `deploy.php`) and ELVPro (payment and invoicing drivers, search, Deployer setup).

### Bootstrap (Phase 0, first session)

1. This folder already holds the planning files, so the Laravel installer can't create the app in place: create it in a temporary folder and move its files in, keeping `CLAUDE.md`, `CLAUDE.local.md`, `PROGRESS.md`, `_docs/` and `.gitignore` (merge Laravel's `.gitignore` with ours, keeping the `CLAUDE.local.md` line).
2. Connect the GitHub repository, which already has a README: `git init`, `git remote add origin git@github.com:liviu-hariton/newsforge.git`, `git pull origin main`, then commit and push.
3. Laravel 13 / PHP 8.5 with Pest, no starter kit; PostgreSQL 18 with `citext`, `unaccent`, `pg_trgm`, `ltree`.
4. Packages: Fortify, Livewire 4, Horizon, Scout, Sanctum, Socialite, Reverb, laravel/ai, the Spatie packages (permission, medialibrary, activitylog, translatable, sluggable, settings, model-states, data), `brick/money`, Deployer, CaptainHook. Ask before adding anything else.
5. Vite with Bootstrap 5.3 SCSS and Alpine; Tabler admin compiled from Sass; `x-form.*` kit modelled on Harmoniq's.
6. `app/Modules/{Platform,Content,Taxonomy,Media,Editorial,Planning,Live,Fronts,Audience,Membership,Newsletters,Comments,Engagement,Listings,Ads,Search,Distribution,Trust,Tips,Contacts,Ai,Analytics,Import}` with a service provider each, plus `Contracts/` and `Data/`; arch tests for module boundaries.
7. Quality gates, `CONTRIBUTING.md`, `SECURITY.md`, `LICENSE` (MIT), code of conduct, `docs/` started.

## Sources

- Feature gap analysis doc (competitors, EU rules, sources): https://claude.ai/artifact/AmnPNfzCACAhzWxMmPsgNC
- SyncSHOP `_docs/PLAN.md` (13 Nov 2026) for stack, architecture, search, AI, scheduler, install wizard, quality gates and subscriptions.
- Superdesk: https://www.sourcefabric.org/software/superdesk
- Newspack review (Google News Initiative): https://newsinitiative.withgoogle.com/cms-providers/automattic-newspack/
- Ghost 6: https://techcrunch.com/2025/08/05/substack-rival-ghost-connects-to-the-open-social-web-with-its-latest-public-release
- Arc XP: https://www.arcxp.com/faqs/
- Brightspot: https://www.brightspot.com/cms-resources/cms-insights/essential-cms-features-for-news-media-publishers
- Coral moderation: https://docs.coralproject.net/administration
- EMFA Art. 6: https://www.cnam.ie/?p=17902
- AI Act Art. 50: https://emerging-europe.com/europes-ai-labelling-rules-arrive/
- DSA for comment sections: https://www.logora.com/guides/dsa-compliance-for-comment-sections/
- TDMRep: https://www.edrlab.org/?p=17945
- European Accessibility Act: https://e-include.eu/web-accessibility/european-accessibility-act/
- Google Preferred Sources button: https://ppc.land/google-preferred-sources-gains-255-000-selections-since-late-may/
- ClaimReview phase-out: https://developers.google.com/search/blog/2025/06/simplifying-search-results
- LiveBlogPosting and the LIVE badge: https://tickaroo.com/en/blog/how-to-get-the-red-live-badge-on-google-using-liveblogs
