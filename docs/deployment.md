# Deployment

Newsforge is released with [Deployer](https://deployer.org) from a developer machine to a Linux server. Nothing deploys on its own: each release is started by hand, and it stops before touching the server if any quality gate fails.

## What the server needs

- PHP 8.5 with `bcmath`, `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `sodium`, `zip`
- PostgreSQL 16 or newer (18 recommended)
- Redis 7
- Node 22 and Composer 2 (assets are built on the server)
- nginx with PHP-FPM, and TLS for the site's domain. Requests to `/.well-known/webfinger` must reach Laravel (the stock `try_files … /index.php` location does this) for the fediverse accounts to be found.
- Optional: PHP's `gmp` extension makes browser alerts faster to encrypt (`bcmath` works without it).
- SSH access for the deploy user, and read access to the repository (a deploy key)

## One-time setup

1. **Database.** Create a database and an owner role. As the owner (or a superuser), enable the extensions:

   ```sql
   CREATE EXTENSION IF NOT EXISTS citext;
   CREATE EXTENSION IF NOT EXISTS unaccent;
   CREATE EXTENSION IF NOT EXISTS pg_trgm;
   CREATE EXTENSION IF NOT EXISTS ltree;
   ```

   The first migration creates them too, but only when the role is allowed to.

2. **Hosts file.** On your machine, copy `deploy/hosts.example.yml` to `deploy/hosts.yml` and fill in the server. The file is ignored by git, so server details never reach the repository.

3. **Shared `.env`.** Create `<deploy_path>/shared/.env` (mode `600`) from `.env.example`, with at least:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://news.example.eu
   SESSION_SECURE_COOKIE=true
   LOG_LEVEL=warning
   BROADCAST_CONNECTION=reverb
   REVERB_HOST=news.example.eu
   REVERB_PORT=443
   REVERB_SCHEME=https
   REVERB_SERVER_HOST=127.0.0.1
   REVERB_SERVER_PORT=8080
   ```

   Generate `APP_KEY` and the `REVERB_APP_*` values on the server, never on a shared machine.

4. **Services.** Install the templates from `deploy/server/` after replacing `<user>` and `<deploy_path>`:

   | Template | Installed as |
   |---|---|
   | `horizon.service` | `/etc/systemd/system/newsforge-horizon.service` (queues) |
   | `reverb.service` | `/etc/systemd/system/newsforge-reverb.service` (WebSockets) |
   | `sudoers` | `/etc/sudoers.d/newsforge` (lets the deploy reload PHP-FPM) |
   | `nginx-reverb.conf` | included in the site's nginx `server` block (set the port to `REVERB_SERVER_PORT`) |

   Add the scheduler to the deploy user's crontab; it runs every task registered in Newsforge's scheduler:

   ```cron
   * * * * * cd <deploy_path>/current && php artisan schedule:run >> /dev/null 2>&1
   ```

5. **Web root.** Point nginx's document root at `<deploy_path>/current/public`.

6. **First release, then install.** Run the first `vendor/bin/dep deploy`, then install the site once, in the browser at `/install` or on the server with `php artisan newsforge:install` (see [Installation](installation.md)). Later releases don't touch the install.

## Releasing

```bash
vendor/bin/dep deploy production     # the host name from deploy/hosts.yml
vendor/bin/dep rollback production   # back to the previous release (the database stays as it is)
```

A release runs in this order:

1. **Quality gate, on your machine.** The branch must be pushed: the gate refuses if your local branch differs from the one on the server's remote. It exports that exact commit to a temporary folder, installs dependencies, builds the assets and runs `composer check`. Any failure ends the release here.
2. **On the server:** clone the commit, install Composer packages without dev dependencies, build and pre-compress the assets, link storage and cache the configuration.
3. **Database:** on hosts with `env_name: prod`, a `pg_dump` goes to `~/backups` (the last ten are kept), then migrations run, `permissions:sync` brings the permission catalog and system roles up to date.
4. **Preflight:** `php artisan app:preflight` checks the configuration, Redis, PostgreSQL, PHP and storage. A failure stops the release before it goes live. Run it by hand on a new server first.
5. **Go live:** the `current` symlink switches to the new release, PHP-FPM reloads, and Horizon, Reverb and the queue workers restart on the new code.

Migrations only move forward in production: a rollback switches the code back, not the schema. Restore a `~/backups` dump if a migration must be undone.

## Tips and the access log

The tip page promises sources that no trace of their connection is kept. Newsforge keeps none, but the web server's access log would record their IP address. Turn it off for the tip addresses in the site's nginx configuration (with Hestia, in the site's custom `nginx.ssl.conf_*` include).

nginx writes the log line in the location where a request **ends**. A tips location that hands over with `try_files … /index.php` redirects internally to the PHP location, and the request is logged there after all. Pass the tip addresses to PHP-FPM from the tips location itself, using the same socket as the site's PHP location:

```nginx
# Confidential tips: no access log, no IP address. Handed to PHP-FPM here, not via try_files:
# nginx logs where a request ends. No FastCGI cache for tips.
location ~ "^/(?:[a-z]{2}/)?(?:ponturi|tips)$" {
    access_log off;
    include /etc/nginx/fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/index.php;
    fastcgi_param SCRIPT_NAME /index.php;
    fastcgi_pass unix:/run/php/php8.5-fpm-news.example.eu.sock;   # the site's PHP-FPM socket
}
```

Check it with `nginx -t` and reload. Then request `/tips` and an address that does not exist: the access log must have a line for the second and none for the first. The tip page answers 404 while tips are turned off in the admin; the check works either way.

## robots.txt

Newsforge serves `robots.txt` from a route (Settings → SEO: crawler choices, content signals and the TDM reservation); there is no static file. Some server configurations answer it with an exact `location = /robots.txt` that only looks for a file, and the address then returns 404. Hestia's stock templates do this. Give that location a fallback to the application:

```nginx
location = /robots.txt {
    allow all;
    log_not_found off;
    access_log off;
    try_files $uri /index.php?$query_string;
}
```

With Hestia, copy the `laravel` templates (`.tpl` and `.stpl` in `/usr/local/hestia/data/templates/web/nginx/php-fpm/`) under a new name, add the `try_files` line there, and switch the site to it with `v-change-web-domain-tpl`. The stock templates are overwritten on updates; a copy under its own name is not.

## Security headers

Newsforge sets its own security headers on every response, so a server that adds none is still covered: `X-Content-Type-Options`, `X-Frame-Options: SAMEORIGIN`, a `Content-Security-Policy` limited to `frame-ancestors`, `base-uri` and `object-src`, `Referrer-Policy`, `Permissions-Policy` and `Cross-Origin-Opener-Policy`. On a live site (`APP_ENV=production`) served over https it adds `Strict-Transport-Security` for one year.

If your web server adds the same headers (a hosting panel's security include, for instance), browsers receive them twice. Keep one source: remove them from the server, or leave them identical. Never add `includeSubDomains` or `preload` unless every subdomain of the domain is served over https for good.

Session cookies are marked secure whenever `APP_URL` starts with `https://`; `php artisan newsforge:check` fails if they are not.

## A public demo install

A demo is an ordinary install with `NEWSFORGE_DEMO=true` in its `.env`, deployed as its own host in `deploy/hosts.yml` with `env_name: demo` (no `pg_dump` before migrations: the demo holds nothing worth keeping).

- Every night at 03:00 the scheduler runs `php artisan newsforge:demo --reset`: it wipes the database and builds the demo newsroom again, dated from today. The command refuses to run anywhere `NEWSFORGE_DEMO` is not `true`.
- Every response carries `X-Robots-Tag: noindex, nofollow`, and `robots.txt` disallows everything: invented stories never reach a search index.
- Set `MAIL_MAILER=log` so the demo sends no e-mail; `app:preflight` warns about it, which is expected here.
- The demo newsroom comes with two shared accounts, set in `config/newsforge.php` (`demo.accounts`): an owner for the admin and a reader for the public site. Every page of the demo says the newsroom is invented and rebuilt every night, with a one-click sign-in for each and the e-mail addresses and password to type. The shared owner signs in without two-factor authentication, on the demo only.
- So the next visitor finds the demo as built, it refuses the writes listed in `demo.locked_routes`: passwords, e-mail addresses and two-factor for both accounts, editing or deleting staff accounts and roles, integrations, API keys, storage, search, the scheduler (which runs the nightly reset), and the newsroom, SEO and reader settings. Stories, pages, sections, listings, comments and the rest stay open to try.
- The nightly reset takes the demo's main language from `APP_LOCALE` (`en` or `ro`; set `APP_FALLBACK_LOCALE` to the same). The main edition is at the bare address and the other under its prefix (`/ro` or `/en`); the admin, the shared accounts and the planning board are in the main language.
- Install the demo with `php artisan newsforge:install --demo`. The owner you create there is gone after the first nightly reset; the shared owner is rebuilt every night.
- Two installs on one server need their own database, their own Redis databases and prefixes (`REDIS_DB`, `REDIS_CACHE_DB`, `REDIS_PREFIX`, `CACHE_PREFIX`, `HORIZON_PREFIX`), their own `REVERB_SERVER_PORT`, and their own Horizon and Reverb services.
