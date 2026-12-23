# Installation

Newsforge installs in the browser or from the command line. Both run the same steps and the same server checks.

Before you start, the server needs what [Deployment](deployment.md#what-the-server-needs) lists: PHP 8.5 with its extensions, PostgreSQL 16 or newer, Redis, and the built front-end files.

## In the browser

Until the site is installed, every page goes to `/install`.

1. **Setup token.** A freshly uploaded site can be reached by anyone who finds its address first, so the wizard asks for a one-time token that only someone with access to the server can read. Show it on the server with:

   ```bash
   php artisan newsforge:install-token
   ```

   It's also in `storage/app/install-token`, readable by the server user only. `composer install` reminds you of the command but never prints the token, so it can't end up in deploy or CI logs.
2. **Server check.** Every requirement with a fix-it hint. Red items stop the install; yellow ones can wait.
3. **Database.** *Prepare the database* creates the tables and the permission catalog.
4. **Your newsroom.** Its name, the company or association that publishes it, a logo (optional), the main language and the time zone. The main language is the edition at the site's bare address and is the one choice you cannot change later.
5. **Owner account.** Your name, email address and password (at least 12 characters). The wizard creates one owner; you invite the rest of the newsroom from the admin.
6. **Languages.** The other editions to publish, each under its own path (`/en`, `/ro`). Change them later in **Settings → Languages**.
7. **E-mail.** The wizard shows the mail server set in `.env` (`MAIL_MAILER`, `MAIL_HOST` and the rest) and warns if it is `log` or `array`, which deliver nothing. Set the sender address and name, and send yourself a test message.
8. **Services.** Redis, search and storage, each tested on the spot. PostgreSQL search and the server's own disk work with no setup; Typesense and S3-compatible storage are set up later in **Settings → Search** and **Settings → Storage**. A failed test doesn't stop the install.
9. **AI crawlers.** Whether AI assistants that cite and link the site may read it (on by default), and whether crawlers that train AI models may (off by default, which reserves text and data mining rights through TDMRep). See [SEO and AI](admin/seo-and-ai.md).
10. **Background work.** Checks that the scheduler runs (the crontab line, shown with this site's path) and that a queue worker takes a test job (Horizon as a service). You can finish without them, but nothing is published on schedule and no newsletter goes out until both run.
11. **Start.** An empty newsroom, or the demo newsroom (see below).

Each step after the first can be opened again with *Back* and saved again; a step opened too early sends you to the first one still missing.

When it finishes, the token file is deleted, `storage/app/installed` is written, `/install` stops existing, and you sign in at `/admin`. Keep `storage/` across releases (Deployer shares it): the marker keeps the wizard closed even if the database is briefly unreachable. The first sign-in asks you to set up two-factor authentication.

## From the command line

For scripted and container installs:

```bash
php artisan newsforge:check                       # what the server still needs
NEWSFORGE_OWNER_PASSWORD='…' php artisan newsforge:install --name="Ioana Mureșan" --email=ioana@example.eu
```

Without `NEWSFORGE_OWNER_PASSWORD`, the command asks for the password at a hidden prompt. It never takes it as an argument, which would leave it in the shell history.

The wizard's other choices are options; anything left out keeps its default:

| Option | Default |
|---|---|
| `--newsroom="Gazeta Deltei"` | Newsforge |
| `--legal-name="Gazeta Deltei Media SRL"` | none |
| `--locale=ro` | `APP_LOCALE` |
| `--editions=en` (comma separated) | the main edition only |
| `--timezone=Europe/Bucharest` | `APP_TIMEZONE` |
| `--mail-from=redactia@example.eu` | `MAIL_FROM_ADDRESS` |
| `--mail-from-name="Gazeta Deltei"` | the newsroom's name |
| `--ai-training` | training crawlers refused, TDM reserved |
| `--no-ai-search` | AI assistants that cite the site allowed |
| `--tdm-policy=https://…` | none |
| `--demo` | an empty newsroom |

Every option is checked before the database is touched. At the end the command prints the service tests and the crontab and Horizon lines the background work needs.

On a site that is already installed, `php artisan newsforge:install --force` runs the migrations and the permission sync again, and nothing else.

## The demo newsroom

*Gazeta Deltei* is an invented local newsroom in the Danube Delta: sixteen stories in Romanian and the same sixteen in English, six authors with portraits, sections, a series, a breaking banner, corrections and clarifications in both languages, a day on the planning board (ideas, assignments and stories at each workflow stage, made when the newsroom has an owner account), every trust page and an ownership disclosure. Its people, quotes and events are made up, its pictures are drawn by the app, and its tagline and *About us* page say so. Use it to try Newsforge out or to see how a feature looks with real-looking content, never as a public site.

- In the wizard, choose **The demo newsroom** at the last step.
- From the command line: `php artisan newsforge:install --demo`, or `php artisan newsforge:demo` on an installed newsroom that has no stories or sections yet (it refuses otherwise, so it can never mix with real content).
- It has both editions, English and Romanian, under the main language the newsroom was installed with.
- On the public demo site only (`NEWSFORGE_DEMO=true`), `php artisan newsforge:demo --reset` wipes the database and builds it again; the scheduled task *Rebuild the demo newsroom* does it every night at 03:00.

## Checking a running site

`php artisan newsforge:check` can run at any time; it checks PHP and its settings, file permissions, disk space, the built front-end, PostgreSQL and its extensions, Redis, and whether the scheduler is running. `php artisan app:preflight` checks the production configuration on top of that, and every release runs it (see [Deployment](deployment.md)).
