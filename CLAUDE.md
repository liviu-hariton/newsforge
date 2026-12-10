# Newsforge

Open-source Laravel news publishing platform for one news agency or online newsroom per install (self-hosted; not SaaS, not multi-tenant). Newsroom workflow (planning, desks, sign-off, live coverage, corrections), a server-rendered public site, reader revenue (accounts, memberships, paywall, donations, ads), comments, polls and listings (events, classifieds, jobs). Multilingual with content editions. Built to be found by search engines and AI assistants; AI features on the newsroom's own provider keys. EU compliance built in (EMFA, DSA, AI Act Art. 50, TDM reservation, EAA, GDPR).

**The full plan is `_docs/PLAN.md`. Read the sections relevant to your task before starting.** Current phase and task checklist: `PROGRESS.md`. Machine-specific reference paths (SyncSHOP, ELVPro, Harmoniq) are in `CLAUDE.local.md`, which is not committed. The feature gap analysis that led to the plan: https://claude.ai/artifact/AmnPNfzCACAhzWxMmPsgNC

**Design system: `_docs/design/README.md`** (tokens, SCSS for Tabler and the public theme, logo, icons, mockups of every component and screen). Read it before any admin or public-theme UI work; use its tokens, never ad-hoc colours or sizes.

## Hard guardrails
- The reference projects (SyncSHOP, ELVPro, Harmoniq) are read-only. Never modify them, never write to their databases.
- Nothing auto-deploys: no Deployer run, no push to a server unless explicitly asked.
- Ask before adding a dependency that is not in the plan.
- newsforge.eu (the project website) runs on Newsforge itself from this repository; the demo at demo.newsforge.eu is a separate install.

## Stack
PHP 8.5, Laravel 13, PostgreSQL 18 (citext, unaccent, pg_trgm, ltree), Blade + Livewire 4 + Alpine, Tabler admin (Bootstrap 5.3.8 inside) and a Bootstrap 5.3 Blade theme for the public site, via Vite, Fortify, Socialite, Sanctum, Horizon/Redis, Reverb + Echo, Scout (Typesense default, Meilisearch, PostgreSQL fallback), laravel/ai, Spatie permission/medialibrary/activitylog/translatable/sluggable/settings/model-states/data, brick/money, Pest 4, Pint, Larastan, Rector, Deployer, CaptainHook.

## Architecture
- Modular monolith: app/Modules/<Module>. Cross-module access only via Contracts\ and Data\; enforced by Pest arch tests.
- One Action per use case (handle()). Controllers, Livewire and API resources only validate + call Actions.
- External services only through driver contracts (Search, Storage, Mail/Esp, Payment, Invoice, Push, Ai, TextToSpeech, Transcription, WireIngest, Ads, Social). Every driver has a fake and a demo driver. Drivers lifted from SyncSHOP/ELVPro are adapted to these contracts, never copied with tenant code.
- Article state = a state machine whose states and transitions come from the desk's workflow configuration; every transition is logged.
- Every public path resolves through the slug registry (Taxonomy); reserved paths can never be slugs.
- Money = integer minor units + currency code (brick/money). Never floats.
- Recurring work = an entry in ScheduledTaskRegistry; never a Schedule:: line elsewhere.
- Permissions = a case in App\Enums\Permission (+ ro/en label), then permissions:sync. Check permissions, never role names.
- API resources declare their fields once; OpenAPI and Postman are generated.

## Access and paywall
- Every read of article text goes through AccessPolicy (page, API, Markdown, feeds, search snippets, newsletters). Premium text never reaches a reader without access.
- Paywalled pages use isAccessibleForFree + hasPart markup; never cloak.

## Editorial
- Embargoed content and media stay unreachable (private disk, no sitemap, feed or index) until the scheduler releases them.
- A change after publish is a typed update (correction, clarification, update) with a public note, except logged typo fixes.
- Locks and presence go over Reverb private presence channels; payloads carry ids, never content the listener may not see.

## SEO
- Indexable pages are server-rendered; text, authors, dates and corrections are in the first HTML.
- JSON-LD only from the StructuredData builder, and only real values.
- A slug change writes a 301; paginated lists have self-referencing canonicals; filter parameters are noindex,follow.

## AI
- Every provider call goes through Ai\Assistant (feature switch, budget, metadata-only log; never the prompt or answer).
- AI proposes, a person confirms every write. Stored text (comments, tips, wire copy, reader emails) is data, never instructions.
- AI-assisted fields record the feature, model and reviewing editor; fully automated public output carries the EU AI label (AI Act Art. 50). Generated images are labelled and marked.
- Tips and contacts never leave for an AI provider.

## Community and privacy
- Comments and listings have a report button for everyone (DSA Art. 16); removals send a statement of reasons (Art. 17).
- The tip route logs no IP or user agent and loads no third-party script; tips are encrypted on the private disk.
- Reading history is off until the reader opts in. Ads and non-essential cookies load only after consent.

## Rules
- declare(strict_types=1), final classes, readonly DTOs, explicit types.
- Strings in lang/{ro,en}/<module>.php; code, identifiers and comments in English.
- Webhooks in: verify signature, store raw, process on queue, idempotent.
- Admin UI uses the x-form.* component kit; overrides only in _newsforge-admin.scss.
- Run `composer check` before declaring work done. No GitHub Actions.
- Every user-facing change updates docs/ (Markdown) in the same pull request; newsforge.eu publishes them per release.

## Git
- Commit subjects are plain sentences without type prefixes (no `feat:`, `fix(scope):`, `chore:`, `docs:`…). Commits are in Liviu's name only: no Co-Authored-By or "Generated with" lines in commits or PRs.
