# Newsforge

Open-source news publishing for one news agency or online newsroom per install: a newsroom workflow (planning, desks, sign-off, live coverage, corrections), a fast server-rendered public site, and reader revenue (accounts, memberships, paywall, donations, ads), with comments, polls and listings. Multilingual, built to be found by search engines and AI assistants, and with EU rules built in: EMFA ownership transparency, DSA notice-and-action, AI Act Article 50 labels, TDM rights reservation, accessibility and GDPR.

Self-hosted, not SaaS. MIT licence. Website and documentation: [newsforge.eu](https://newsforge.eu) ([/docs](https://newsforge.eu/docs)).

> **Status:** approaching 1.0. Publishing, the newsroom, readers and revenue, listings, the importer, the API and the AI gate are built. [newsforge.eu](https://newsforge.eu) runs on Newsforge itself, and so does the public demo at [demo.newsforge.eu](https://demo.newsforge.eu). Next is the 1.0 release. The plan is in [_docs/PLAN.md](_docs/PLAN.md) and progress in [PROGRESS.md](PROGRESS.md).

## Try it

[demo.newsforge.eu](https://demo.newsforge.eu) runs Gazeta Deltei, an invented newspaper from the Danube Delta, on the latest Newsforge with its features switched on, in Romanian and English. Read it as a reader, or open its newsroom as the owner and change whatever you like: the demo is built again every night at 03:00 (Bucharest time).

| Account | E-mail | Password | Where |
|---|---|---|---|
| Owner | `proprietar@gazeta-deltei.test` | `gazeta-deltei-demo` | [the admin](https://demo.newsforge.eu/admin/login) |
| Reader | `cititor@gazeta-deltei.test` | `gazeta-deltei-demo` | [the newspaper](https://demo.newsforge.eu) |

A banner at the top of every page of the demo signs you in with one click. So that every visitor finds the demo working, it refuses changes to passwords, e-mail addresses, two-factor authentication, staff accounts, integrations and keys, and the settings every visitor shares.

## What it does

- **The newsroom:** a planning board and the daily budget; desks with their own workflow stages and sign-off; a block editor with embargoes, scheduled publishing and typed corrections; revisions and editing locks; live coverage; confidential tips and a contacts directory; notifications in the app, by e-mail and in the browser.
- **The public site:** server-rendered pages, fronts and menus the editors arrange, editions in more than one language, archive search (PostgreSQL, or Typesense with PostgreSQL as the fallback), structured data, sitemaps, RSS, Markdown versions and an AI crawler policy.
- **Readers and revenue:** reader accounts (optional: a newsroom can switch them off), memberships with a metered paywall and a registration wall, donations once or monthly, invoices, newsletters, prompts at the end of stories, and ads that load only after consent.
- **Community:** comments with moderation, DSA reports and statements of reasons, polls, and listings for events, classifieds and jobs.
- **Connections:** a REST API with signed webhooks (OpenAPI and Postman generated), a WordPress importer, and AI features on the newsroom's own provider keys, each off until switched on, with budgets and Article 50 records.

The guides for newsroom staff and developers are in [docs/](docs/README.md).

## Stack

PHP 8.5, Laravel 13, PostgreSQL 16+ (18 recommended) with `citext`, `unaccent`, `pg_trgm` and `ltree`, Redis with Horizon, Reverb, Blade with Livewire 4 and Alpine, a Tabler admin and a Bootstrap 5.3 public theme built with Vite, Pest.

## Running it locally

```bash
composer setup        # dependencies, .env, key, migrations, permissions, git hooks, front-end build
php artisan db:seed   # a development owner account and an installed site
composer dev          # queue workers, Reverb, scheduler, logs, Vite and a web server
```

Details, including `https://newsforge.test` on macOS: [docs/development/local-setup.md](docs/development/local-setup.md).

## Installing on a server

Open `/install` for the install wizard, or run `php artisan newsforge:install` (add `--demo` to start with the demo newsroom). `php artisan newsforge:check` reports what the server still needs. See [docs/installation.md](docs/installation.md) and, for the server and releases, [docs/deployment.md](docs/deployment.md), which also covers running a public demo of your own (`NEWSFORGE_DEMO=true`) beside a live site.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). `composer check` runs every quality gate and must pass before a push. Security reports go to security@newsforge.eu, never to public issues: [SECURITY.md](SECURITY.md).

## Support

Newsforge is free. If it saves your newsroom some work, you can [buy me a beer](https://www.buymeacoffee.com/liviuhariton).
