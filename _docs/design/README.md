# Newsforge design system — handoff for Claude Code

This folder is the output of the Claude Design session that answered `_docs/DESIGN-BRIEF.md`. It holds the approved identity, the tokens in the formats the app needs, and every mockup as source. The live canvas is at https://claude.ai/artifact/72qnx2HUWyC5U3epRLvxz9. This folder is a snapshot of it from 14 Nov 2026.

**Status:** the design system and logo are approved. The screens are first drafts to implement from, then refine in the browser.

## What's here

```
_docs/design/
├── README.md                  ← this file
├── tokens/
│   ├── tokens.json            ← every token + WCAG contrast ratio (source of truth)
│   ├── newsforge-tokens.css   ← CSS custom properties, light + [data-bs-theme="dark"]
│   ├── _newsforge-tokens.scss ← SCSS tokens (!default where a newsroom may override)
│   ├── _newsforge-bootstrap.scss ← tokens → Bootstrap 5.3 variables
│   ├── _newsforge-admin.scss  ← Tabler overrides (the only admin override file, per CLAUDE.md)
│   ├── _newsforge-editorial.scss ← genre labels, end mark, article body, boxes
│   └── _newsforge-print.scss  ← article print style (A4)
├── brand/                     ← symbol (light, dark, one-colour), favicon, wordmark, lockup
├── icons/                     ← custom glyphs: nf-live, nf-embargo, nf-correction, nf-ai
└── mockups/                   ← every canvas artboard as .dc.html + canvas.json (layout)
```

## Decisions in one page

- **Logo: “the full stop”.** A lowercase **n** and a square full stop in a rounded tile (32-unit grid, tile radius 7u, dot = stem width, on the baseline). Wordmark: **newsforge** plus a square period, IBM Plex Sans SemiBold, all lowercase, −3% tracking. The dot is always verdigris. Never recolour it (red would read as "live"), never use the font's round period, never capitalise. On public sites the product appears only once, as "Publicat cu Newsforge" in muted grey in the footer, and the newsroom can switch it off. The square dot is also a device: it closes every article as an end mark (`.nf-end-mark`) in the **newsroom's own accent**, and it is used for bullets and the "saving." loader on newsforge.eu.
- **Colour:** ink-and-paper neutrals (light bg `#FAF9F7`, dark bg `#0E1116`) and one accent, **verdigris** `#0D6B65` (dark `#5BC4B9`). The accent is the only colour a newsroom normally re-skins, together with its logo and fonts. The build should fail if a newsroom's accent is under 4.5:1 on surface. Editorial colours have fixed meanings: breaking, live, opinion, analysis, sponsored, correction, premium, AI. Every text pair passes WCAG 2.1 AA, and the ratios are in `tokens.json`. `border` (1.3:1) is for decorative dividers only. Every control uses `border-strong` (≥3:1).
- **Type** (all SIL OFL, self-hosted, no CDN):
  - Source Serif 4 for reading: article body, standfirst, pull quotes, opinion headlines in italic.
  - IBM Plex Sans for headlines and UI.
  - IBM Plex Mono for docs, IDs and timecodes.
  - Article body is 19 px on mobile and 20 px on desktop at 1.65, with a 68ch measure. The admin base size is 14 px.
  - Budget: 3 font files per theme, ceiling 4.
- **Romanian:** comma-below ș ț (U+0218–U+021B) only. Font subsets must keep them, plus „ ” « ». The editor converts cedilla ş ţ to comma-below on paste and save (body, headline, slug, alt, IPTC).
- **Space and shape:** 4 px base (`$spacers` 0–9 = 0…96 px).
  - Radius: 2 px public, 4 px admin controls, 8 px cards and dialogs.
  - Shadows in light mode only. Dark mode separates layers with surface steps and a 1 px border instead.
  - Bootstrap breakpoints are unchanged. Public container is 1240 px, article column 680 px plus a 300 px rail. Admin sidebar is 248 px, or a 64 px rail in the story editor. Editor panel is 360 px.
- **Images:** fixed `aspect-ratio` plus width/height attributes. Ratios: 16:9 for lead and hero, 3:2 for cards, 1:1 for avatars, 4:5 for portrait galleries.
- **Icons:** Tabler Icons outline (MIT), shipped as an SVG sprite of the icons actually used. Sizes: 16/20 px at stroke 1.75, 24 px at 1.5, 40–48 px at 1.25 (empty states only). Outline only; a filled icon means a state (pinned, saved). Icon-only buttons need an `aria-label`.
- **Motion:** 120 / 200 / 320 ms, easing `cubic-bezier(.2,0,0,1)`. The live dot pulses 3× and then rests. New live posts queue behind a "N actualizări noi" pill and never move the reader's scroll position. No parallax and no auto-advancing carousels. `prefers-reduced-motion` makes every transition instant.
- **Accessibility:** WCAG 2.1 AA. Focus ring is 2 px plus a 2 px offset in the accent. Public touch targets are 44 px. Admin controls are 32 px, with a 44 px hit area on touch devices. A label always carries a word, never colour alone. Real `<button>`/`<a>`/`<label>` elements throughout.

## Implementing it in the app

1. **SCSS entry points** (suggested paths):
   - `resources/scss/admin.scss`: `_newsforge-tokens` → `_newsforge-bootstrap` → `_newsforge-admin` → `@tabler/core/src/scss/tabler` → `_newsforge-editorial`.
   - `resources/scss/public.scss`: `_newsforge-tokens` → theme overrides (the newsroom's `$nf-accent`, fonts, logo) → `_newsforge-bootstrap` → `bootstrap/scss/bootstrap` → `_newsforge-editorial` → `_newsforge-print`.
   - Also load `newsforge-tokens.css` (or emit the same custom properties from SCSS) so components can use `var(--nf-*)`.
2. **Dark mode:** `[data-bs-theme="dark"]` on `<html>`.
   - Admin: a per-user preference, with an optional "dark after 20:00" setting.
   - Public site: follows `prefers-color-scheme`, with a toggle in Account → Preferences. Light is the primary theme.
3. **Fonts:**
   - Download from the official repositories: Source Serif 4 from `adobe-fonts/source-serif`, IBM Plex from `IBM/plex`. Both are OFL; ship the licence files.
   - Subset with `scripts/fonts/subset.sh` (`pyftsubset`): Latin, Latin Extended-A, Romanian comma-below ș ț, general punctuation, € and a few symbols; only the OpenType features the pages use (kerning, marks, ligatures, `locl`, `case`, figures); hinting kept. `scripts/quality/fonts.mjs` (part of `composer check`) fails if a file loses a Romanian or EU Latin character.
   - Serve from `public/fonts/` with `font-display: swap`. Preload only the body serif roman.
   - Add metric-matched fallbacks (`size-adjust`, `ascent-override` on Georgia and Arial) to keep layout shift near zero.
4. **Favicon:** `brand/favicon.svg` follows the colour scheme. Also export a 32 px PNG and a `favicon.ico` from `favicon-16-hinted.svg`.
5. **Tabler:** see `_newsforge-admin.scss`. Workflow badges map a stage's *kind* (draft, review, signoff, ready, published, stopped) to colours, because stage names come from each desk's configuration. Each badge is icon + word.

## Component inventory → mockup files

| Area | Components | Mockup file(s) |
|---|---|---|
| Identity | logo, lockups, sizes, one-colour, misuse, full-stop device | `Main`, `Logo`, `LogoExplorations` (E chosen) |
| Foundations | colour + contrast, type scales, spacing/grid/SCSS, icons, motion | `Color`, `Type`, `Layout`, `IconsMotion` |
| Public chrome | header (edition + language switch, search, account), mobile header, breaking/live/developing banners, footer with trust links, newsletter, consent banner | `PublicChrome` |
| Front page | hero, story card ×3 densities, latest, most read (period switch), category block 3+2+link, series strip | `PublicFront` |
| Article | genre label, headline, standfirst, multi-author byline + credits, dates, read time, lead image, AI disclosure, body, pull quote, gallery, video, click-to-load embed, correction note, behind the story, tags + follow, share, related | `PublicArticle` |
| Genres | news, opinion, analysis, sponsored variants; print style | `PublicGenres` |
| Live | live chip, summary, key moments, pinned post, posts, "new posts" pill, ended state | `PublicLive` |
| Revenue | metered counter, member badge, premium label, inline newsletter, registration wall, subscribe overlay | `PublicPaywall` |
| Community | comments (featured, staff badge, reactions, report, moderation notice), poll vote/results, event, classified, job, submission form | `PublicCommunity` |
| Pages | author, topic, search results, corrections, ownership & funding, account (subscription, invoices, follows, preferences) | `PublicPages` |
| Admin kit | layout (sidebar, top bar, presence), stories table + filters, workflow badges, lock notice, revision diff, form controls, buttons, toasts, confirmation dialog, empty state | `AdminKit` (+ `AdminKitDark`) |
| Admin editorial | editor fields, block canvas, slash menu, side panel (status, desk, sign-off, embargo, paywall, SEO preview, AI accept/reject), planning card, live console, fronts slots | `AdminEditorial` (+ `Dark`) |
| Admin ops | dashboard tiles, most read now, alerts, moderation queue, DSA statement of reasons, media grid, IPTC panel | `AdminOps` (+ `Dark`) |
| newsforge.eu | header, hero, features, for newsrooms / for developers, docs layout with sidebar, TOC and code blocks, release notes | `Site` |

### Screens

| Screen | File |
|---|---|
| Demo homepage, desktop / mobile / mobile dark | `ScreenHome`, `ScreenHomeMobile`, `ScreenHomeMobileDark` |
| Standard article (desktop) · opinion article (mobile) | `ScreenArticle`, `ScreenOpinionMobile` |
| Live article during a breaking event, desktop / mobile | `ScreenLive`, `ScreenLiveMobile` |
| Paywall overlay (desktop) · registration wall (mobile) | `ScreenPaywall`, `ScreenRegWallMobile` |
| Admin story editor with panel + colleague presence, light / dark | `ScreenEditor`, `ScreenEditorDark` |
| Planning board (daily budget), light / dark | `ScreenPlanning`, `ScreenPlanningDark` |
| newsforge.eu homepage | `ScreenSite` |

The demo newsroom ("Gazeta Deltei", Tulcea), its people and its stories are invented. `[PREȚ]`, `[NUMĂR]` and `[REPO_URL]` are placeholders, not values.

## Reading the `.dc.html` mockups

They are Claude Design artboards. They open on the canvas, not standalone, because `support.js` is the canvas runtime. As a reference:

- **Inline `style` values are the spec.** Colours, sizes and spacing come straight from the tokens above. Map them to the SCSS variables and classes; don't copy inline styles into Blade.
- The markup inside `<x-dc>` is plain HTML apart from `{{path}}` holes, `<sc-for list=… as=…>` loops and `<sc-if value=…>` branches. Their data is in the `renderVals()` method of the `<script type="text/x-dc">` block at the bottom of each file.
- The Google Fonts `<link>` is there only so the canvas can render. **Production must self-host the fonts.**
- `canvas.json` gives each board's position, size and title.
- The admin boards `AdminKit`, `AdminEditorial` and `AdminOps` take a `dark` prop. Their `*Dark` files just mount them with `dark=true`, so the colour values for both themes are in the light file's script.

## Open items

- [x] Outline the wordmark and the lockup text to SVG paths (done 10 December 2026, from IBM Plex Sans SemiBold with kerning; the period square sits where the full stop would).
- [ ] Export favicon PNG (32, 180, 512) and `favicon.ico`; build the `site.webmanifest`.
- [ ] Build the Tabler Icons sprite from the icons actually used, plus the 4 custom glyphs.
- [x] Add a build check: accent contrast ≥4.5:1 (`tests/Arch/DesignTokensTest.php`) and font subsets containing U+0218–U+021B (`scripts/quality/fonts.mjs`, 13 December 2026).
- [ ] Revisit the screens in the browser once Phase 1 has real Blade templates.
