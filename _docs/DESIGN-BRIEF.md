# Newsforge — brief for Claude Design

Paste everything below the line into Claude Design. Start with the design system; ask for the screens once the system is approved.

---

Build a design system and visual identity for **Newsforge**, an open-source (MIT) news publishing platform. One news agency or online newsroom installs it on its own server and runs its whole operation on it: planning and editing stories, publishing a public news site, and selling memberships. Website: newsforge.eu. It is made in Romania for European newsrooms; interface languages at launch are Romanian and English.

## Who it is for

1. **Newsroom staff** (editors, reporters, photographers, moderators) who spend whole shifts in the admin. They need calm, dense, fast screens that stay readable for eight hours and work under deadline pressure.
2. **Readers** of each newsroom's public site. They come for long-form reading, breaking news and live coverage, on phones first.
3. **Developers and newsroom managers** evaluating the project on newsforge.eu and in its docs.

## What the identity should say

Independent, trustworthy, European, editorial, built with care. "Forge" means craft and precision, not fire: avoid flames, anvils, hammers, sparks, newspaper-roll and globe clichés. Avoid the look of generic SaaS (purple gradients, glassmorphism, 3D blobs). The product brand must sit quietly behind each newsroom's own brand on its public site.

## Deliver as one design system

1. **Logo**: a wordmark "Newsforge" plus a compact symbol that works at 16 px (favicon, admin sidebar) and in one colour. Light and dark versions.
2. **Colour tokens** for light and dark themes: neutrals, one brand accent, and semantic colours (success, warning, danger, info). Also editorial colours with fixed meanings: breaking news, live, opinion, analysis, sponsored/partner content, correction, premium (paywalled), AI-generated label. Every text/background pair must meet WCAG 2.1 AA (4.5:1 body text, 3:1 large text and UI). Show the contrast ratios.
3. **Typography**: open-licence fonts (SIL OFL or similar) that can be self-hosted, with full Latin Extended support, including Romanian ș ț ă â î with comma-below (not cedilla). A serif or strong text face for long-form reading, a sans for UI and headlines (or one superfamily), and a monospace for the docs. Type scale for article body (comfortable at 18–20 px on mobile, 65–75 characters per line), headlines from front page hero down to list items, and a denser UI scale for the admin.
4. **Spacing, radius, borders, elevation, grid and breakpoints.** The admin is built on Tabler (Bootstrap 5.3), so express tokens so they map onto Bootstrap/Tabler SCSS variables. The public theme is also Bootstrap 5.3 SCSS.
5. **Icons**: Tabler Icons (MIT); define size and stroke rules, plus a few custom glyphs if needed (live, embargo, correction, AI label).
6. **Motion**: minimal and purposeful; respect `prefers-reduced-motion`.

## Components to design

**Public news theme** (a neutral default that a newsroom re-skins by changing tokens: logo, accent, fonts):
- Header with edition/language switch, main menu, search, account; footer with trust links (ownership and funding, corrections, ethics policy, contact)
- Front-page blocks: hero story, story card in three densities (with image, without image, title only), "latest", "most read" with a period switch, category block (3 with image + 2 without + 1 link to the category), topic/series strip
- Article page: genre label, headline, standfirst, byline with several authors and photo credits, read time, dates (published, updated), lead image with caption and credit, body text, pull quote, gallery, video, embed, tags, share links, correction note, AI disclosure label, "behind the story" box, related stories
- Opinion, analysis and sponsored variants that are unmistakable at a glance
- Live article: summary box, key moments, timestamped posts, pinned post, "new posts" pill, ended state
- Breaking-news banner
- Paywall: metered counter, registration wall, subscribe prompt, member badge; inline and overlay prompts
- Newsletter sign-up (inline and footer)
- Comments: thread, reply, reactions, report button, moderation notice, staff badge, featured comment
- Poll (vote and results states)
- Listings: event card and detail, classified card, job card, submission form
- Author page, topic page, search results, corrections page, ownership and funding page
- Account: reading list, follows, subscription and invoices, preferences
- Cookie/consent banner that is honest and accessible

**Admin (newsroom)**:
- Layout with sidebar, top bar, presence avatars ("also editing")
- Story editor: headline/standfirst fields, block editor canvas, side panel (status, desk, stage, sign-off, schedule/embargo, SEO, paywall flag, AI suggestions with accept/reject)
- Workflow status badges for each stage; lock notice; revision diff
- Planning board (daily budget: ideas, assigned, in progress, filed) and assignment card
- Live blog console (post composer, posts list, pin)
- Fronts editor (slots with pinned and automatic items)
- Moderation queue (comments, listings, DSA reports with statement of reasons)
- Media library grid with IPTC metadata panel
- Dashboard: today's published, most read now, members, alerts
- Empty states, toasts, confirmation dialogs, form controls, tables, filters

**newsforge.eu** (runs on Newsforge itself): hero, feature sections, "for newsrooms / for developers", docs layout with sidebar and code blocks, release notes.

## Constraints

- Accessibility first: WCAG 2.1 AA, visible focus states, keyboard-friendly admin, never colour alone to carry meaning (labels like Opinion, Sponsored, Live, AI-generated always have text).
- Performance: few font weights (aim for 4 files or fewer per theme), no web-font dependency on a CDN, images with fixed aspect ratios to avoid layout shift.
- Print: an article print style.
- Everything must be usable under the MIT licence of the project (fonts OFL, icons MIT).

## Screens to mock once the system is approved

1. A demo newsroom homepage (mobile and desktop) with invented news and names.
2. A standard article and an opinion article.
3. A live article during a breaking event.
4. The paywall and registration wall on an article.
5. The admin story editor with the side panel open and a colleague's presence shown.
6. The planning board.
7. The newsforge.eu homepage.

Show light and dark versions of the admin; the public theme light first, dark as a variant.
