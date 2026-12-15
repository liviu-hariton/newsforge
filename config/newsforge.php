<?php

declare(strict_types=1);

return [
    'admin' => [
        // Two-factor authentication for every staff account (PLAN › Admin, roles
        // and permissions). Turn off only on a development machine: the preflight
        // refuses a production install without it.
        'two_factor_required' => (bool) env('ADMIN_TWO_FACTOR_REQUIRED', true),
    ],

    'scheduler' => [
        // Scheduled tasks defined in the admin may run shell commands only when the
        // server owner allows it: off by default for installs of every skill level.
        'allow_shell' => (bool) env('SCHEDULER_ALLOW_SHELL', false),

        // Artisan commands a task defined in the admin may run, besides those the
        // built-in tasks use. An allowlist: anything else is refused. Add a
        // command here only if running it on a schedule cannot destroy data.
        'allowed_commands' => [
            'activitylog:clean',
            'auth:clear-resets',
            'cache:prune-stale-tags',
            'horizon:snapshot',
            'model:prune',
            'queue:prune-batches',
            'sanctum:prune-expired',
        ],
    ],

    'storage' => [
        // Embargoed media, tips, contacts' files and invoices (PLAN › Media storage).
        'private_disk' => 'private',
    ],

    // First path segments no slug may take (PLAN › URL design): the admin, the
    // API, accounts, search, the installer, feeds, sitemaps and other system paths.
    'reserved_paths' => [
        'admin', 'api', 'account', 'cont', 'search', 'cautare', 'corecturi', 'corrections', 'audio', 'push', 'activitypub', 'ponturi', 'tips', 'install', 'feed', 'feeds', 'rss',
        'sitemap', 'sitemaps', 'robots.txt', 'llms.txt', 'storage', 'build', 'livewire', 'up', 'horizon',
        'pulse', 'webhooks', 'newsforge', 'fonts', 'autor', 'author', 'abonare', 'subscribe', 'login',
        'logout', 'register', 'inregistrare', 'password', 'parola', 'email', 'broadcasting', 'pont', 'tips',
        'corecturi', 'corrections', 'evenimente', 'events', 'anunturi', 'classifieds', 'joburi', 'jobs',
        'newsletter', 'newslettere', 'newsletters', 'donatii', 'donate', 'donations', 'sustinatori', 'supporters', 'payments', 'p', 'comments', 'comentarii', 'polls', 'sondaje', 'consent', 'cookies', 'cookie-uri', 'ads', 'sondaje', 'polls', 'tag', 'subiect', 'topic', 'docs', 'syndication', 'podcast', 'podcasts', 'intrebari', 'questions', 'trimite-foto', 'send-photos', 'cronologie', 'timeline', 'acces-grup', 'group-access',
    ],

    // Reports on comments and listings (DSA Art. 16): the newsroom's target for a decision, in hours.
    // The dashboard shows the open reports that are past it.
    'moderation' => [
        'report_target_hours' => (int) env('NEWSFORGE_REPORT_TARGET_HOURS', 24),
    ],

    'editions' => [
        // Interface languages shipped at 1.0 (PLAN › Language editions). The default
        // edition is at the bare URL, the others under /{locale}.
        'locales' => ['ro', 'en'],
    ],

    // This install is the public demo (demo.newsforge.eu): `newsforge:demo --reset` may wipe it, nightly.
    'demo' => [
        'install' => (bool) env('NEWSFORGE_DEMO', false),

        // The demo's shared sign-ins (demo install only): built with the demo newsroom,
        // printed on every page of the demo and one click away. Public on purpose.
        'accounts' => [
            'owner' => ['email' => 'proprietar@gazeta-deltei.test', 'password' => 'gazeta-deltei-demo'],
            'reader' => ['email' => 'cititor@gazeta-deltei.test', 'password' => 'gazeta-deltei-demo'],
        ],

        // Writes the demo refuses (route names, * allowed): sign-ins, two-factor,
        // staff accounts, credentials and the settings every next visitor would
        // inherit (including the scheduler, which runs the nightly reset).
        'locked_routes' => [
            'user-password.update', 'user-profile-information.update',
            'two-factor.enable', 'two-factor.confirm', 'two-factor.disable', 'two-factor.regenerate-recovery-codes', 'admin.security.two-factor.move.*',
            'admin.settings.users.update', 'admin.settings.users.destroy', 'admin.settings.users.two-factor-reset',
            'admin.settings.roles.update', 'admin.settings.roles.destroy',
            'admin.settings.integrations.*', 'admin.settings.storage.*', 'admin.settings.search.update',
            'admin.settings.scheduler.*', 'admin.settings.readers.update', 'admin.settings.newsroom.update', 'admin.settings.languages.update',
            'admin.settings.seo.update', 'admin.api.keys.*',
            'readers.email.save.*', 'readers.password.save.*', 'readers.profile.save.*', 'readers.data.delete.*',
            'readers.social.disconnect.*', 'readers.reset.store.*',
        ],
    ],

    // The currency money is kept in (ISO 4217), unless an amount names its own.
    'currency' => env('APP_CURRENCY', 'RON'),

    // The first search settings (Settings → Search manages them afterwards).
    'search' => [
        'driver' => env('SEARCH_DRIVER', 'postgres'),
        'typesense' => [
            'nodes' => env('TYPESENSE_NODES'),
            'api_key' => env('TYPESENSE_API_KEY'),
            'collection' => env('TYPESENSE_COLLECTION', 'newsforge_articles'),
            'timeout' => env('TYPESENSE_TIMEOUT', 2.0),
        ],
    ],

    // Where security reports go (/.well-known/security.txt); empty: the newsroom's email.
    'security_contact' => env('SECURITY_CONTACT'),

    'seo' => [
        // AI crawlers by group (PLAN › SEO & AI discoverability). Kept here so the
        // list can change without a release; the install wizard and Settings decide
        // per group whether they may read the site, and TDMRep follows that choice.
        'bots' => [
            // They cite and link the newsroom in their answers.
            'search' => ['OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User'],
            // They collect pages to train models.
            'training' => ['GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'meta-externalagent', 'Bytespider'],
        ],
        // IndexNow shares each ping with every participating search engine.
        'indexnow_endpoint' => 'https://api.indexnow.org/indexnow',
    ],

    'api' => [
        // Calls a minute per API key, and per address before the key is checked.
        'per_minute' => (int) env('NEWSFORGE_API_PER_MINUTE', 600),
        'per_minute_per_ip' => (int) env('NEWSFORGE_API_PER_MINUTE_PER_IP', 300),
    ],

    // The project website (newsforge.eu runs on Newsforge, PLAN › Project website and demo): its
    // documentation at /docs and the `website:build` content. Off on every other install.
    'website' => [
        // Where the footer's "Buy me a beer" leads: a plain link, nothing is loaded from there.
        'beer_url' => 'https://www.buymeacoffee.com/liviuhariton',
        // The public demo install, showcased on the front page and in the main menu.
        'demo_url' => 'https://demo.newsforge.eu',
        'enabled' => (bool) env('NEWSFORGE_WEBSITE', false),
        'repository' => 'https://github.com/liviu-hariton/newsforge',
    ],
];
