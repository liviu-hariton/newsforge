<?php

declare(strict_types=1);

namespace Deployer;

use RuntimeException;

/*
| Newsforge release recipe (Deployer 8).
|
| Every server-specific value lives in deploy/hosts.yml, which is not
| committed: copy deploy/hosts.example.yml and fill it in. Server setup:
| docs/deployment.md.
|
|   vendor/bin/dep deploy <host>
|   vendor/bin/dep rollback <host>
|
| Nothing deploys on its own: a release is always started by hand.
|
| Order of a release:
|   1. check:gate      locally, on a clean copy of the exact commit the server
|                      will clone: install, build, `composer check`. Any
|                      failure stops the release before the server is touched.
|   2. the Laravel recipe: clone, vendors (no dev), assets, storage link,
|      optimize, pg_dump (production), migrate, permissions:sync, preflight,
|      symlink, reload.
*/

require 'recipe/laravel.php';

if (! is_file(__DIR__.'/deploy/hosts.yml')) {
    throw new RuntimeException('Copy deploy/hosts.example.yml to deploy/hosts.yml and fill in your server.');
}

import(__DIR__.'/deploy/hosts.yml');

set('keep_releases', 5);
set('writable_mode', 'chmod');
set('php_fpm_service', 'php8.5-fpm');
// prod: pg_dump before migrating, hard preflight. demo: hard preflight (public, reset nightly).
set('env_name', 'prod');

// ── 1. Quality gate ──────────────────────────────────────
desc('Run every quality gate on a clean copy of the commit being released');
task('check:gate', function (): void {
    $branch = get('branch');
    $project = escapeshellarg(__DIR__);

    runLocally("git -C {$project} fetch --quiet origin ".escapeshellarg($branch));
    $local = runLocally("git -C {$project} rev-parse ".escapeshellarg($branch));
    $remote = runLocally("git -C {$project} rev-parse ".escapeshellarg('origin/'.$branch));

    if ($local !== $remote) {
        throw error("Local {$branch} ({$local}) is not origin/{$branch} ({$remote}). The server clones origin/{$branch}: push or pull first, so the gate checks what is released.");
    }

    $copy = runLocally('mktemp -d -t newsforge-gate');
    $dir = escapeshellarg($copy);
    writeln("Checking {$remote} in {$copy}");

    try {
        runLocally("git -C {$project} archive ".escapeshellarg($remote)." | tar -x -C {$dir}");
        // The local .env supplies the test database and Redis credentials.
        runLocally("cp {$project}/.env {$dir}/.env");
        runLocally("cd {$dir} && composer install --no-interaction --no-progress --quiet", timeout: 900);
        runLocally("cd {$dir} && npm ci --no-audit --no-fund --silent && npm run build", timeout: 900);
        runLocally("cd {$dir} && composer check", timeout: 1800);
    } finally {
        runLocally("rm -rf {$dir}");
    }
})->once();

before('deploy', 'check:gate');

// ── 2. Build ─────────────────────────────────────────────
desc('Build the front-end assets');
task('assets:build', function (): void {
    // npm ci reinstalls from scratch each release; allow 15 minutes.
    run('cd {{release_path}} && npm ci --no-audit --no-fund && npm run build', timeout: 900);
});

desc('Pre-compress built assets for gzip_static');
task('assets:compress', function (): void {
    run('cd {{release_path}}/public/build && find . -type f \( -name "*.js" -o -name "*.mjs" -o -name "*.css" -o -name "*.svg" -o -name "*.json" \) -size +1k -exec gzip -9 -kf {} \;');
});

after('deploy:vendors', 'assets:build');
after('assets:build', 'assets:compress');

// ── 3. Database ──────────────────────────────────────────
// The schema does not roll back with the symlink: dump production before
// migrating. Keeps the last 10 dumps in ~/backups, outside every web root.
desc('pg_dump the production database before migrations');
task('db:predeploy-dump', function (): void {
    if (get('env_name') !== 'prod') {
        return;
    }

    run(<<<'SH'
        set -euo pipefail
        cd {{deploy_path}}/shared
        val() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"; }
        mkdir -p ~/backups && chmod 700 ~/backups
        f=~/backups/predeploy-$(date +%Y%m%d-%H%M%S).dump
        PGPASSWORD="$(val DB_PASSWORD)" pg_dump -Fc -h "$(val DB_HOST)" -p "$(val DB_PORT)" -U "$(val DB_USERNAME)" -f "$f" "$(val DB_DATABASE)"
        echo "dumped $(du -h "$f" | cut -f1) to $f"
        ls -1t ~/backups/predeploy-*.dump | tail -n +11 | xargs -r rm --
        SH, timeout: 900);
});
before('artisan:migrate', 'db:predeploy-dump');

// ── 4. Permissions and preflight ──────────────────────────
desc('Sync the permission catalog and system roles');
task('artisan:permissions:sync', artisan('permissions:sync'));
after('artisan:migrate', 'artisan:permissions:sync');

// Refuses to go live on a configuration unfit for production (app:preflight).
desc('Refuse to go live on a configuration unfit for production');
task('artisan:preflight', function (): void {
    writeln(run('cd {{release_path}} && {{bin/php}} artisan app:preflight'));
});
after('artisan:permissions:sync', 'artisan:preflight');

// ── 5. Go live ───────────────────────────────────────────
// artisan:reload (in the recipe) restarts Horizon, Reverb and the queue
// workers onto the new release; PHP-FPM is reloaded so its realpath cache
// follows the `current` symlink.
desc('Reload PHP-FPM');
task('php-fpm:reload', function (): void {
    run('sudo -n systemctl reload {{php_fpm_service}}');
});
after('deploy:symlink', 'php-fpm:reload');

after('deploy:failed', 'deploy:unlock');
