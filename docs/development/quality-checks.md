# Quality checks

`composer check` is the gate before any work is called done. It runs Pint, Larastan, Rector, the Pest suite in
parallel, type coverage, the **accessibility check** and the Composer and npm audits.

## Accessibility (`composer a11y`)

`scripts/quality/a11y.mjs` runs [axe-core](https://github.com/dequelabs/axe-core) through Playwright with the
WCAG 2.1 A and AA rules (PLAN › Trust, transparency and compliance). It visits the public page types and the admin sign-in, at desktop and
phone width. Phase 0 has the homepage (a holding page); the article, category, tag, author, search and trust pages
join with Phase 1, read from the sitemaps so no slug is assumed. Any violation fails the check and is listed with the
elements involved.

It checks the site at `APP_URL` (read from `.env`, that key only) or at `QUALITY_URL`, so the site must be running
there. It uses the Chrome installed on the
machine; Playwright's own Chromium is used only when Chrome is missing (`npx playwright install chromium`).

## Core Web Vitals (`composer lighthouse`)

`scripts/quality/lighthouse.mjs` runs Lighthouse's mobile profile (a mid-range phone on a throttled network) three
times on the key public pages (the homepage in Phase 0), and judges the median run against the budget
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
nginx serves the public HTML and CSS gzipped.
