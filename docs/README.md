# Newsforge documentation

Written alongside the code; newsforge.eu publishes it for each release.

## Installing

- [Installation](installation.md): the install wizard and `newsforge:install`
- [Deployment](deployment.md): server requirements, one-time setup and releasing

## For developers

- [Running Newsforge locally](development/local-setup.md): setup, `https://newsforge.test`, `composer dev`, Mailpit
- [Quality checks](development/quality-checks.md): `composer check`, the accessibility check and the Core Web Vitals budget
- [Admin interface](development/admin-ui.md): how the admin styles, components, icons and menu fit together
- [Public addresses](development/urls.md): the slug registry, redirects, editions and how modules render their pages
- [Drivers](development/drivers.md): registering drivers, credentials, the call log and webhooks
- [Storage](development/storage.md): the media disks, the bucket settings and moving files
- [Search](development/search.md): the search contract, the PostgreSQL engine, the outbox and reconciliation
- [The REST API](development/api.md): declaring a resource, scopes and permissions, webhook events
- [AI features](development/ai.md): the gate, adding a feature, Article 50 records, providers
- [Security model](development/security.md): who is who, permissions, untrusted text, outbound and inbound requests, files, headers, accepted risks
- [The project website](development/website.md): newsforge.eu's /docs pages and first content

## For newsroom staff

- [Signing in and two-factor authentication](admin/account-security.md)
- [The dashboard](admin/dashboard.md): the day in figures, alerts, and what waits for you
- [The newsroom's name, logos, time zone and languages](admin/newsroom.md)
- [Users and roles](admin/users-and-roles.md)
- [Scheduled tasks](admin/scheduled-tasks.md)
- [Podcasts](admin/podcasts.md): shows, episodes and the feed for Apple Podcasts and Spotify
- [Storylines](admin/storylines.md): a timeline page for a developing story, and a box on each of its stories
- [Reader questions](admin/reader-questions.md): what readers ask, sent to planning and answered by stories
- [Reader photos](admin/reader-photos.md): photos and video readers send, with the rights they grant
- [Wire](admin/wire.md): agency and partner feeds (RSS, Atom, ninjs, NewsML-G2) to rewrite from
- [Writing and publishing stories](admin/stories.md): the editor, corrections, embargoes, taking a story down for a legal reason and the legal archive
- [Desks and workflow](admin/desks-and-workflow.md): stages, sign-off, internal notes, who is editing
- [Planning](admin/planning.md): ideas, the daily budget and assignments
- [Live coverage](admin/live.md): the live console and what readers see
- [Notifications](admin/notifications.md): the bell, e-mail and browser alerts
- [Browser alerts for readers](admin/browser-alerts.md): breaking news and new stories on what readers follow
- [Fediverse](admin/fediverse.md): accounts that people on Mastodon can follow
- [Social accounts](admin/social.md): posting stories to Mastodon, Bluesky, a Facebook Page and X
- [Confidential tips](admin/tips.md): the tip page and the inbox
- [Contacts](admin/contacts.md): sources and experts, linked to stories
- [Interview transcripts](admin/transcripts.md): recordings turned into searchable text, private to the reporter
- [Comments](admin/comments.md): moderation, reports, statements of reasons, the transparency report
- [Audience](admin/analytics.md): page counts, most read, reports by section and author
- [Ads](admin/ads.md): campaigns, slots, the ad server, sponsored stories
- [Polls](admin/polls.md): questions readers vote on from inside a story
- [Listings](admin/listings.md): events, classifieds and jobs, moderation, paid listings, expiry
- [Memberships](admin/memberships.md): plans, joining, renewals, failed payments, cancelling
- [Card payments](admin/payments.md): processors, currencies, renewals, the demo processor
- [Newsletters](admin/newsletters.md): lists, double opt-in, subscribers, unsubscribing
- [Reader accounts](admin/reader-accounts.md): signing in, the reading list, follows, history, switching on Google, Facebook or X, and a site without reader accounts
- [Front page, menus and the banner](admin/fronts.md)
- [Categories, tags and topics](admin/categories-and-tags.md)
- [Media library](admin/media.md)
- [Trust and transparency](admin/trust.md): trust pages, the ownership disclosure, the corrections page
- [Cookies and consent](admin/cookies-and-consent.md): the banner, the cookie settings page, what loads when
- [SEO and AI crawlers](admin/seo-and-ai.md)
- [Search](admin/search.md)
- [Integrations](admin/integrations.md)
- [AI features](admin/ai.md): providers, models, budgets and prices, the test bench, search-field suggestions, Article 50 records
- [Importing from WordPress](admin/import.md): export file or REST API, what arrives, redirects, the console command
- [The API and webhooks](admin/api.md): keys and what they may do, the reference, signed webhooks and their deliveries
- [Syndication](admin/syndication.md): partner feeds in ninjs and full-text RSS, each partner with its own key
- [Storage](admin/storage.md)

More guides are added as the features land.
