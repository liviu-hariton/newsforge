# Contributing to Newsforge

Thank you for helping. This guide covers how to set up, how the code is organised, and what a pull request needs before it can be merged.

## Before you start

- For anything larger than a small fix, open an issue first and describe the problem. It saves you from building something that doesn't fit the plan in [_docs/PLAN.md](_docs/PLAN.md).
- Security problems are never reported in public issues: see [SECURITY.md](SECURITY.md).
- Only contribute code you wrote or have the right to license under MIT. Don't copy code, markup or text from other publishing platforms or news sites.

## Setting up

Follow [docs/installation.md](docs/installation.md). `composer setup` also installs the git hooks:

- **pre-commit:** Laravel Pint checks the staged PHP files.
- **commit-msg:** the subject is a plain sentence that says what changed, without a type prefix: `Add article genres` or `Release embargoed media on time`, not `feat(content): …`.
- **pre-push:** `composer check` runs every quality gate.

## How the code is organised

Newsforge is a modular monolith. Each business area is a module in `app/Modules/<Module>`, which owns its tables, models, Actions, events, admin screens and API resources.

- **Module boundaries.** A module uses another module only through that module's `Contracts\` (interfaces) and `Data\` (readonly data objects). Architecture tests enforce it.
- **One Action per use case.** `PublishArticle`, `CorrectArticle`, `ReportComment`: each a class with a single `handle()` method. Controllers, Livewire components and API resources only validate input and call Actions.
- **External services through drivers.** Search, storage, mail, payments, invoicing, push, AI, text-to-speech, transcription, wire ingest, ads and social sit behind a contract. Every driver has a fake for tests and a demo driver.
- **Article state** is a state machine whose stages and transitions come from the desk's workflow configuration; every transition is logged.
- **Access to article text** always goes through the access policy (page, API, Markdown, feeds, search snippets, newsletters). Premium text never reaches a reader without access.
- **Money** is an integer in minor units with a currency code ([brick/money](https://github.com/brick/money)). Never a float.
- **Recurring work** is an entry in the scheduler registry, not a `Schedule::` line elsewhere.
- **Permissions** are cases in `App\Enums\Permission` with Romanian and English labels. Code checks permissions, never role names.

## Conventions

- `declare(strict_types=1)` in every PHP file, `final` classes, readonly data objects, explicit types everywhere.
- Code, identifiers and comments are in English. Every user-facing string is a translation key in `lang/ro/<module>.php` and `lang/en/<module>.php`; Romanian is written with the comma-below letters ș and ț.
- No `env()` outside `config/`.
- The admin is built from the Blade component kit (`x-form.*` and friends) and the design tokens in [_docs/design](_docs/design/README.md). Don't write colour values or component CSS in views: see [docs/development/admin-ui.md](docs/development/admin-ui.md).
- Accessibility is part of done: real buttons and links, labels on every input, status shown with a word and an icon (never colour alone), visible keyboard focus.
- Stored text such as comments, tips, wire copy and reader emails is data, never instructions to an AI feature. Tips and contacts never go to an AI provider.

## Tests and quality gates

```bash
composer check
```

It runs Pint, Larastan at the maximum level, Rector, the Pest suite in parallel (with architecture tests), type coverage, the axe accessibility check, and the Composer and npm audits. All of them must pass. Tests run against PostgreSQL, not SQLite, because the schema relies on PostgreSQL features.

Write tests with the change: a feature test for each Action and screen, unit tests for calculations. The access policy and meter, editorial transitions and embargoes, and the comment reporting flow need the most coverage.

## Pull requests

- Keep each pull request to one change, with a plain title that says what changed (no `feat:`/`fix:` prefix).
- Update `docs/` in the same pull request when the change is visible to newsroom staff or readers.
- Add the Romanian and English strings.
- Describe what changed and how you tested it.

There is no hosted CI. A maintainer checks out every pull request and runs `composer check` before merging.
