# Newsforge

Open-source news publishing for one news agency or online newsroom per install: a newsroom workflow (planning, desks, sign-off, live coverage, corrections), a fast server-rendered public site, and reader revenue (accounts, memberships, paywall, donations, ads), with comments, polls and listings. Multilingual, built to be found by search engines and AI assistants, and with EU rules built in: EMFA ownership transparency, DSA notice-and-action, AI Act Article 50 labels, TDM rights reservation, accessibility and GDPR.

Self-hosted, not SaaS. MIT licence.

> **Status:** early development (Phase 0, foundation). Not ready for a newsroom yet. The plan is in [_docs/PLAN.md](_docs/PLAN.md) and progress in [PROGRESS.md](PROGRESS.md).

## Stack

PHP 8.5, Laravel 13, PostgreSQL 16+ (18 recommended), Redis with Horizon, Reverb, Blade with Livewire 4 and Alpine, a Tabler admin and a Bootstrap 5.3 public theme built with Vite, Pest.

## Running it locally

```bash
composer setup        # dependencies, .env, key, migrations, permissions, git hooks, front-end build
php artisan db:seed   # a development owner account and an installed site
composer dev          # queue workers, Reverb, scheduler, logs, Vite and a web server
```

Details, including `https://newsforge.test` on macOS: [docs/development/local-setup.md](docs/development/local-setup.md). Installing on a server: [docs/installation.md](docs/installation.md) and [docs/deployment.md](docs/deployment.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Security reports go to security@newsforge.eu, never to public issues: [SECURITY.md](SECURITY.md).
