<?php

declare(strict_types=1);

// newsforge.eu, the project website (App\Website).
return [
    'footer' => [
        'beer_note' => 'Newsforge is free and open source. If it saves your newsroom some work:',
        'beer' => 'Buy me a beer',
    ],
    'docs' => [
        'title' => 'Documentation',
        'guides' => 'All guides',
        'overview' => 'Overview',
        'source' => 'Edit this page on GitHub',
        'on_this_page' => 'On this page',
        'copy' => 'Copy',
        'copied' => 'Copied',
    ],

    // The front page (App\Website\Http\WebsiteHome). Links to guides are site paths; "features" is the page's slug.
    'home' => [
        'description' => 'Newsforge is open-source publishing software for one newsroom per install: planning, editing, publishing and reader revenue in one application, with Europe’s rules built in.',
        'features' => 'features',

        'hero' => [
            'words' => ['Plan', 'Edit', 'Publish', 'Fund'],
            'lede' => 'Newsforge is open-source software that runs a whole newsroom on your own server, from the morning’s planning board to the reader who becomes a member.',
            'install' => 'Read the install guide',
            'install_href' => '/docs/installation',
            'demo' => 'Try the demo',
            'source' => 'Source code on GitHub',
            'facts' => ['MIT licence', 'Self-hosted, one newsroom per install', 'Laravel and PostgreSQL'],
        ],

        // The demo newsroom's planning board, drawn in the page. Gazeta Deltei and its people are invented.
        'board' => [
            'label' => 'Planning · Thursday',
            'caption' => 'The planning board of Gazeta Deltei, the demo newsroom. Its stories and people are invented.',
            'columns' => ['Ideas', 'Assigned', 'In progress', 'Filed'],
        ],

        'pillars' => [
            'title' => 'One application for the whole newsroom',
            'items' => [
                ['title' => 'Plan', 'text' => 'Ideas, the day’s budget and assignments, each with a reporter and a deadline.', 'link' => 'Planning guide', 'href' => '/docs/admin/planning'],
                ['title' => 'Edit together', 'text' => 'Desks with their own stages and sign-off. Everyone sees who is editing, and nobody overwrites anybody.', 'link' => 'Desks and workflow', 'href' => '/docs/admin/desks-and-workflow'],
                ['title' => 'Publish', 'text' => 'Fronts the editors arrange, live coverage, typed corrections and editions in more than one language.', 'link' => 'Publishing stories', 'href' => '/docs/admin/stories'],
                ['title' => 'Fund', 'text' => 'Reader accounts, memberships with a metered paywall, donations, paid listings, newsletters, and ads only after consent.', 'link' => 'Memberships', 'href' => '/docs/admin/memberships'],
            ],
        ],

        'editor' => [
            'title' => 'An editor built for the deadline',
            'text' => 'Reporters write in blocks, editors see who is in the story, and nothing goes live without the sign-off the desk has configured.',
            'points' => [
                'Who is editing, shown to the whole newsroom as it happens',
                'Every save kept as a version, with the changes marked word by word',
                'Embargoed text and images unreachable until the scheduler releases them',
                'AI suggestions that a person accepts or rejects, recorded per field',
            ],
            'link' => 'Writing and publishing stories',
            'href' => '/docs/admin/stories',
            'ui' => ['editing' => 'Ioana M. is editing', 'signoff' => 'Sign-off', 'signoff_state' => '1 of 2', 'embargo' => 'Embargo until', 'ai' => '3 AI suggestions', 'accept' => 'Accept', 'reject' => 'Reject', 'desk' => 'Desk', 'desk_name' => 'Delta'],
        ],

        'live' => [
            'title' => 'Breaking news that doesn’t push readers around',
            'text' => 'Live coverage updates in place. New posts wait behind a quiet button, so nobody loses their place in the middle of a sentence.',
            'points' => [
                'A summary, key moments and a post the newsroom pins to the top',
                'LiveBlogPosting markup for search engines',
                'A console made for posting fast, from the desk or the field',
            ],
            'link' => 'Live coverage',
            'href' => '/docs/admin/live',
            'ui' => ['live' => 'Live', 'count' => '48 updates', 'new' => '3 new updates'],
        ],

        'revenue' => [
            'title' => 'Reader revenue with no platform taking a cut',
            'text' => 'A meter, a registration wall and premium stories, set as rules. Paywalled text never reaches a page, a feed or the API without access.',
            'points' => [
                'Plans, renewals, failed payments and cancelling',
                'Donations through the same payment processors',
                'Free and paid plans for events, classifieds and jobs, with a better price for members if you want one',
                'Newsletters with double opt-in and one-click unsubscribe',
            ],
            'link' => 'Memberships and the paywall',
            'href' => '/docs/admin/memberships',
            'ui' => ['monthly' => 'Monthly', 'yearly' => 'Yearly'],
        ],

        'demo' => [
            'title' => 'Try it on Gazeta Deltei',
            'text' => 'Gazeta Deltei is an invented newspaper from the Danube Delta, running the latest Newsforge with its features switched on. Read it, or open its newsroom as the owner and change whatever you like: it is all built again every night at 03:00.',
            'paper' => [
                'title' => 'The newspaper',
                'text' => 'Fronts, stories, live coverage, the paywall, listings and comments, in Romanian and English. Sign in as the reader to save, follow and comment.',
                'link' => 'Open Gazeta Deltei',
            ],
            'newsroom' => [
                'title' => 'The newsroom',
                'text' => 'The admin, as the owner: the planning board, the story editor, desks, memberships and the settings.',
                'link' => 'Open the admin',
            ],
            'owner' => 'Owner',
            'reader' => 'Reader',
            'password' => 'Password',
            'one_click' => 'On the demo, a banner at the top signs you in with one click.',
            'caption' => 'The front page of Gazeta Deltei, the demo newsroom. Its stories and people are invented.',
        ],

        'newsrooms' => [
            'title' => 'For newsrooms',
            'text' => 'No licence fees, and nobody between you and your readers. Your name and logo lead on every page; Newsforge appears once, in the footer, and you can switch that off.',
            'points' => [
                'Move from WordPress with the importer, redirects included',
                'Staff roles, permissions and two-factor sign-in',
                'Trust pages, an ownership disclosure and a public corrections page',
            ],
            'link' => 'See every feature',
        ],

        'developers' => [
            'title' => 'For developers',
            'text' => 'A modular Laravel monolith: one module per area, every outside service behind a driver contract, and a REST API declared once and documented for you.',
            'points' => [
                'Drivers for search, storage, mail, payments and AI, each with a fake',
                'A REST API with scoped keys and signed webhooks',
                'Static analysis, tests and an accessibility check before every release',
            ],
            'link' => 'Read the developer guides',
            'href' => '/docs/development/local-setup',
            'code_label' => 'Installing from the command line',
        ],

        'eu' => [
            'title' => 'Europe’s rules, built in',
            'text' => 'Not legal advice, but the tools a newsroom’s lawyer will ask for are already there.',
            'items' => [
                ['name' => 'EMFA', 'text' => 'An ownership page with the direct and beneficial owners and the public money received.'],
                ['name' => 'DSA', 'text' => 'A report button on every comment and listing, statements of reasons and a transparency report.'],
                ['name' => 'AI Act, Art. 50', 'text' => 'The EU label on unreviewed AI output; the feature, model and reviewer recorded for the rest.'],
                ['name' => 'TDM', 'text' => 'The newsroom chooses which AI crawlers may read, published in robots.txt and as a TDM reservation.'],
                ['name' => 'EAA', 'text' => 'A public site that follows WCAG 2.1 AA and is tested before every release.'],
                ['name' => 'GDPR', 'text' => 'No ads or non-essential cookies before consent; reading history stays off until a reader turns it on.'],
            ],
            'link' => 'Trust and transparency guide',
            'href' => '/docs/admin/trust',
        ],

        'news' => [
            'title' => 'From the project',
        ],

        'close' => [
            'title' => 'Run your newsroom on it',
            'text' => 'Newsforge installs on a Linux server with PHP, PostgreSQL and Redis, in the browser or from the command line. Try it first on Gazeta Deltei, the demo newsroom.',
        ],
    ],
];
