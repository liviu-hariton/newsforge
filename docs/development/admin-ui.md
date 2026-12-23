# Admin interface

The admin is built on [Tabler](https://tabler.io) 1.7.5, compiled from its Sass sources with Vite. Newsforge's look comes from design tokens, not from component CSS, so a Tabler upgrade or a rebrand is a change to a few variables. The design system (tokens, logo, icons, mockups) is in [`_docs/design`](../../_docs/design/README.md).

## Building

```bash
npm install
npm run build      # or `npm run dev` while working on styles
```

Fonts (IBM Plex Sans, IBM Plex Mono; Source Serif 4 on the public site) are self-hosted from `resources/fonts`. Nothing is loaded from Google Fonts or any other CDN, and a test fails if a stylesheet, script or view links to another server.

## Where the styles live

| File | What it holds |
|---|---|
| `resources/scss/_newsforge-tokens.scss` | The design tokens, shared by the admin and the public theme. A byte-for-byte copy of `_docs/design/tokens` (a test checks it): change the design source, then copy |
| `resources/scss/_newsforge-editorial.scss` | Genre labels, the end mark, article body and boxes, shared with the public theme (also copied from the design source) |
| `resources/scss/_newsforge-fonts.scss` | `@font-face` rules and metric-matched fallbacks |
| `resources/scss/admin/admin.scss` | Entry point: fonts, then tokens, then Tabler configured with `@use '@tabler/core/scss/tabler' with (…)`, then the overrides and the editorial components |
| `resources/scss/admin/_newsforge-admin.scss` | The only override file. Tabler builds its surfaces from its own grey ramp, so the page, surface, text, border, link and focus roles are set here as `light-dark()` custom properties, along with the sidebar frame, the lockup and the workflow stage badges |
| `resources/scss/public/public.scss` | The public theme: tokens → the newsroom's overrides → Bootstrap variables → only the Bootstrap parts in use → editorial → print |

Don't write hex values or component CSS in Blade, and don't edit files under `node_modules`. If a variable can't express something, add a token.

## Light and dark

The theme follows the system setting until someone picks Light or Dark in the header; the choice is kept in the browser (`localStorage`, key `nf-theme`). Both themes are designed: dark uses lighter surfaces and borders instead of shadows.

## Components

Screens are built from Blade components rather than hand-written markup:

| Component | Use |
|---|---|
| `<x-layouts.admin :title>` | The page: frame, header, title, `breadcrumbs` and `actions` slots |
| `<x-form.field>` | Label, input/select/textarea, help and error, wired for screen readers; `prefix`/`suffix` for units such as `min` |
| `<x-form.checkbox>`, `<x-form.switch>` | Checkbox and on/off setting; an unticked box still submits `0` |
| `<x-status-badge tone>` | A status with an icon and a word (`success`, `warning`, `danger`, `info`, `pending`, `primary`, `neutral`) |
| `<x-stage-badge kind>` | A workflow stage, coloured by its kind (`draft`, `review`, `signoff`, `ready`, `published`, `stopped`) because stage names come from each desk's configuration |
| `<x-wordmark :size>` | The Newsforge lockup: the symbol (swapping with the theme) and the wordmark with its square verdigris period |
| `<x-empty-state>` | Empty list: first run with an action, or "nothing matches" |
| `<x-filter-bar>`, `<x-list-footer>` | List filters, the range shown, rows per page and page links |
| `<x-delete-button>` | Delete through the shared confirmation; the button repeats the consequence |
| `<x-breadcrumbs>`, `<x-icon>` | Breadcrumbs and inline icons |

In development, `/admin/kit` shows every component with sample data. The page doesn't exist in production.

## Icons

Icons are [Tabler Icons](https://tabler.io/icons) (MIT) plus Newsforge's own `nf-*` glyphs (live, embargo, correction, AI), rendered inline with `<x-icon name="news" />`. To use a new icon, add its name to `resources/icons/manifest.json` and run:

```bash
npm run assets
```

The script copies the listed icons into `resources/icons` and the symbol into `public/newsforge` without their embedded C2PA metadata, and renders the PNG favicons, `favicon.ico` and the web-app icons in the local Chrome. Its output is committed, so production doesn't need Node.

## Admin menu

Modules add their sidebar entries in their service provider through `App\Modules\Platform\Contracts\AdminMenu`:

```php
$this->app->make(AdminMenu::class)->add(new MenuItem(
    label: 'content.menu.title',
    route: 'admin.articles.index',
    icon: 'news',
    active: 'admin.articles.*',
    order: 20,
    group: MenuGroup::Newsroom,
));
```

`group` (`App\Modules\Platform\Data\MenuGroup`) is the part of the sidebar the entry belongs to, and `order` is its place in that group. Choose the group by the work the page is for, not by the module it comes from:

| Group | Holds |
|---|---|
| `Top` | The dashboard, above the groups |
| `Newsroom` | Getting a story from an idea or a source to published |
| `Site` | What readers find on the site around the stories, and how it is arranged |
| `Community` | What readers send, say and vote |
| `Readership` | Who reads, and what pays for the newsroom |
| `Bottom` | Settings, below the groups. An entry without a group lands here |

Give each entry an icon no other entry uses (a test checks it). A menu of up to 12 entries is shown whole. A longer one opens **Newsroom** and the current page's group; the groups someone opens or closes are kept in the browser (`localStorage`, key `nf-menu`).
