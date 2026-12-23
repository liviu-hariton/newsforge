# Newsforge

**An open-source newsroom on Laravel: plan, write, sign off and publish the news, run a fast server-rendered news site, and earn from readers, with EU rules built in.**

[Website](https://newsforge.eu) · [Live demo](https://demo.newsforge.eu) · [Documentation](https://newsforge.eu/docs) · [Changelog](CHANGELOG.md)

[![MIT licence](https://img.shields.io/badge/licence-MIT-0f766e)](LICENSE)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-4f5b93)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20)
![PostgreSQL 16+](https://img.shields.io/badge/PostgreSQL-16%2B-336791)

One install runs one news agency or online newsroom. It is self-hosted, not SaaS and not multi-tenant. [newsforge.eu](https://newsforge.eu) runs on Newsforge itself, and so does the public demo.

![The planning board: ideas, assigned stories, stories in progress and filed copy for the day](docs/screenshots/planning-board.png)

## Tech stack

- **Backend:** PHP 8.5, Laravel 13, PostgreSQL 16+ (18 recommended; `citext`, `unaccent`, `pg_trgm`, `ltree`), Redis with Horizon, Reverb for presence and live updates; search on PostgreSQL full-text or Typesense, with failover to PostgreSQL
- **Frontend:** Blade, Livewire 4 and Alpine, a Tabler admin and a Bootstrap 5.3 public theme, built with Vite; Tiptap for the story editor
- **Packages:** Fortify (two-factor authentication), Socialite, Sanctum, `laravel/ai`, Spatie permission, medialibrary, activitylog, settings and translatable, `brick/money`, `minishlink/web-push`
- **Quality:** Pest 4 with architecture tests and 100% type coverage, Larastan at max level, Pint, Rector, axe accessibility checks. A single `composer check` runs everything, before every push and every release.
- **Architecture:** a modular monolith (`app/Modules/*`, boundaries enforced by tests), one Action class per use case, and external services behind driver contracts. Every driver ships with a fake and a demo driver.

## Features

- **Newsroom workflow:** a planning board and daily budget; desks with their own workflow stages and sign-off checks; editing locks and presence over Reverb; embargoes and scheduled publishing; typed corrections, clarifications and updates; revisions; live coverage; storylines for developing stories; a legal archive for takedowns; confidential tips and a contacts directory; interview transcripts; notifications in the app, by e-mail, in the browser and in Slack or Teams; the admin in Romanian or English, per person.
- **Publishing:** server-rendered pages, fronts and menus the editors arrange, multilingual editions, archive search, structured data from real values only, IPTC Media Topics, sitemaps, RSS, Markdown versions of every story, headline tests, podcasts with their feeds, a spoken version of every story, and a policy for AI crawlers.
- **Wire and distribution:** agency feeds (RSS, Atom, ninjs, NewsML-G2) into a wire desk; syndication to partners as ninjs or full-text RSS; browser alerts for readers; a fediverse account per edition that Mastodon users follow; posting to Mastodon, Bluesky, a Facebook Page and X.
- **Images:** a media library with IPTC metadata, focal points, AVIF and WebP sizes, and Content Credentials (C2PA): signed originals are kept untouched and what they record is shown.
- **Reader revenue:** optional reader accounts, memberships with a metered paywall and registration wall, gift links, group plans for companies and schools, one-off and monthly donations, paid listing plans with prices for members, invoices, newsletters, end-of-story prompts, and ads that load only after consent.
- **Community:** moderated comments, polls, reader questions that feed the planning board, reader photos with a licence they agree to, and listings for events, classifieds and jobs. The newsroom sets the free and paid plans and decides who may post: only itself, readers with an account, or everyone, after confirming an e-mail address. Moderators approve listings before they go up.
- **API and integrations:** a REST API with signed webhooks (OpenAPI and Postman generated), a WordPress importer, and AI features that run on the newsroom's own provider keys: SEO fields, headline variants, key points, tag suggestions, a copy-edit against the house style, alt text and translation with a glossary. Each AI feature is off until switched on, has a budget, and a person confirms every write.
- **EU compliance:** EMFA ownership transparency, DSA notice-and-action with statements of reasons, AI Act Article 50 labels, a TDM rights reservation, accessibility (EAA) and GDPR (consent before tracking, opt-in reading history, tips that never reach a log or an AI provider).

## Screenshots

| | |
|---|---|
| ![The front page of the demo newspaper, with a breaking banner, a lead story and the latest stories](docs/screenshots/front-page.png) | ![A story page with its headline, standfirst, bylines and lead image](docs/screenshots/article.png) |
| **Public front page.** Fronts are built from slots the editors arrange. | **Story page.** Server-rendered, with bylines, corrections and structured data. |
| ![The newsroom's list of stories, with drafts in progress and published stories in two languages](docs/screenshots/newsroom-stories.png) | ![The story editor with the workflow panel at the sign-off stage](docs/screenshots/editor-signoff.png) |
| **Newsroom.** Every story in every edition, filtered by state, genre, category and edition. | **Editor with sign-off.** The desk's workflow, its sign-off checks and internal notes beside the text. |

## Try the demo

[demo.newsforge.eu](https://demo.newsforge.eu) runs *Gazeta Deltei*, an invented newspaper from the Danube Delta, on the latest Newsforge, in Romanian and English. Read it as a reader, or open its newsroom as the owner and change whatever you like: it is rebuilt every night at 03:00 (Bucharest time).

| Account | E-mail | Password | Where |
|---|---|---|---|
| Owner | `proprietar@gazeta-deltei.test` | `gazeta-deltei-demo` | [the admin](https://demo.newsforge.eu/admin/login) |
| Reader | `cititor@gazeta-deltei.test` | `gazeta-deltei-demo` | [the newspaper](https://demo.newsforge.eu) |

A banner on every page signs you in with one click. So that every visitor finds the demo working, it refuses changes to passwords, e-mail addresses, two-factor authentication, staff accounts, integrations, keys and shared settings.

## Install

You need PHP 8.5, PostgreSQL 16+, Redis and Node for the front-end build.

```bash
git clone https://github.com/liviu-hariton/newsforge.git && cd newsforge
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate   # then set the database and Redis in .env
php artisan newsforge:check      # what the server still needs
php artisan newsforge:install    # add --demo to start with the demo newsroom
```

Or open `/install` in the browser for the install wizard. The full guide, including the server, the scheduler, Horizon and Reverb, is at **[newsforge.eu/docs/installation](https://newsforge.eu/docs/installation)**.

For development, `composer setup` then `composer dev` starts everything locally ([docs/development/local-setup.md](docs/development/local-setup.md)).

## Status

Newsforge 1.2 was released on 23 December 2026. It adds free and paid plans for listings, and posting them without an account. Version 1.1, on 15 December, added the 1.x features: wire, syndication, podcasts, reader contributions, the fediverse, social posting, browser alerts, AI editing aids and translation, transcripts, spoken stories, Content Credentials and more (see the [changelog](CHANGELOG.md)). Progress is in [PROGRESS.md](PROGRESS.md) and the plan in [_docs/PLAN.md](_docs/PLAN.md).

## How it's built

Newsforge is written with AI coding assistance (Claude Code), under my direction: I set the architecture, review every change, and nothing lands on main without passing `composer check` (Pest, Larastan, Rector, Pint, type coverage, accessibility and dependency audits). The working notes the assistant follows are in [CLAUDE.md](CLAUDE.md), in the open like the rest of the repo.

## Contributing and security

- [CONTRIBUTING.md](CONTRIBUTING.md): how the code is organised and what a pull request needs (`composer check` must pass).
- [SECURITY.md](SECURITY.md): report vulnerabilities to security@newsforge.eu or through GitHub's private reporting, never in a public issue.
- [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md)

## Licence

Newsforge is open-source software under the [MIT licence](LICENSE).

If it saves your newsroom some work, you can [buy me a beer](https://www.buymeacoffee.com/liviuhariton).
