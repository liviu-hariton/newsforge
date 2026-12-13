# Quality checks

`composer check` is the gate before any work is called done. It runs Pint, Larastan, Rector, the Pest suite in
parallel, type coverage, the **accessibility check**, the **font check** and the Composer and npm audits.

## Accessibility (`composer a11y`)

`scripts/quality/a11y.mjs` runs [axe-core](https://github.com/dequelabs/axe-core) through Playwright with the
WCAG 2.1 A and AA rules (PLAN › Trust, transparency and compliance). It visits one page of each public type and the admin sign-in: the homepage, a story, a section, an
author, a standing page (all read from the sitemaps, so no slug is assumed), search, corrections and the second
edition's homepage. Each is checked at desktop and phone width in the light theme, and at desktop width in the dark
theme, since the two themes use different colour tokens. An empty newsroom has only the homepage; build the demo
newsroom (`php artisan newsforge:demo`) to check every page type. Any violation fails the check and is listed with the
elements involved.

It checks the site at `APP_URL` (read from `.env`, that key only) or at `QUALITY_URL`, so the site must be running
there. It uses the Chrome installed on the
machine; Playwright's own Chromium is used only when Chrome is missing (`npx playwright install chromium`).

## Fonts

`scripts/quality/fonts.mjs` reads every WOFF2 file in `resources/fonts` (with Node's own Brotli, nothing to install)
and fails if one is missing a character Romanian or the EU's Latin-script languages need, starting with the
comma-below ș ț (U+0218–U+021B) and the quotes „ ” « ».

The files are cut by `scripts/fonts/subset.sh`, which needs fonttools with Brotli (`brew install fonttools` or
`pip install fonttools brotli`). Run it with no arguments to subset the files in place, or pass fresh upstream files
(Source Serif 4 from `adobe-fonts/source-serif`, IBM Plex from `IBM/plex`, variable TTFs) to replace them. It keeps
Latin, Latin Extended-A, ș ț, general punctuation, € and a few symbols, only the OpenType features the pages use, and
the hinting; then it runs the check.

## Core Web Vitals (`composer lighthouse`)

`scripts/quality/lighthouse.mjs` runs Lighthouse's mobile profile (a mid-range phone on a throttled network) three
times on the homepage, a story, a section and an author page (search is left out: it is `noindex` by design, which
the SEO score counts against it), and judges the median run against the budget
in PLAN › SEO & AI discoverability:

| Metric | Budget |
|---|---|
| Largest Contentful Paint | ≤ 2.5 s |
| Cumulative Layout Shift | ≤ 0.1 |
| Total Blocking Time (lab stand-in for INP) | ≤ 200 ms |
| Lighthouse scores | performance ≥ 90, accessibility ≥ 95, best practices ≥ 90, SEO ≥ 95 |

It measures built assets: stop the Vite dev server (`npm run dev`, which writes `public/hot`) and run
`npm run build` first; the script refuses to run while `public/hot` exists (`QUALITY_ALLOW_DEV=1` overrides, for a
rough look only). It is not part of `composer check` because it takes a few minutes; run it before a release and
for the phase gates. A local server that does not compress responses makes the results pessimistic: production
nginx serves the public HTML and CSS gzipped. The local Apache vhost (`deploy/local/newsforge.test.conf`) compresses
too; against `php artisan serve`, set `QUALITY_COMPRESS=1` and the script puts a gzipping proxy in front:

```bash
QUALITY_URL=http://127.0.0.1:8000 QUALITY_COMPRESS=1 composer lighthouse
```

`QUALITY_COMPRESS=1` puts a gzip proxy in front of the site and points the page's absolute links (CSS, scripts, fonts) back at it, so every text file is measured compressed, as nginx serves it. Measure what production serves: compressed text over HTTP/2. Homebrew Apache ships with the prefork MPM, which
cannot speak HTTP/2, so over `https://newsforge.test` every parallel request opens its own TLS connection and
Lighthouse's throttled profile charges each one; the homepage, with its three fonts and several images, comes out
a few hundred milliseconds slower than it is. Either measure `php artisan serve` with `QUALITY_COMPRESS=1`, or switch
Apache to the event MPM and load `mod_http2` and `mod_deflate` (the vhost enables both when they are present).
