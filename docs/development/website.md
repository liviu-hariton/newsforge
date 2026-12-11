# The project website

newsforge.eu runs on Newsforge, from this repository. What only the project website needs lives in `app/Website` and is switched on with `NEWSFORGE_WEBSITE=true` in that install's `.env`. On every other install it stays off: `/docs` answers "not found" and `website:build` refuses to run.

## The front page

With the website switched on, `/` and `/ro` show the site's own front page (`App\Website\Http\WebsiteHome`) instead of the newsroom's home front: what Newsforge is, drawings of the admin and the public pages, the demo newsroom with its shared sign-ins, who it is for, Europe's rules and the three latest stories. The demo's address is `newsforge.website.demo_url` and its sign-ins come from `newsforge.demo.accounts`, the same ones the demo install prints, so they cannot drift apart. Its words are in `lang/en/website.php` and `lang/ro/website.php` under `home`; the drawings show the invented demo newsroom (`SiteCopy::DEMO`) and their caption says so. The stories come from the newsroom, so publishing a story in the admin puts it on the front page. Change the words in the language files and release; the front page has no admin screen.

## The documentation at /docs

The guides are the Markdown files in `docs/`, the same ones you read on GitHub.

- `docs/README.md` is the index at `/docs`. Its `##` headings and the links listed under them become the guide list beside every page, so a new guide appears once it is linked there.
- `docs/admin/stories.md` is served at `/docs/admin/stories`. Paths are lowercase words and hyphens; anything else, and anything outside `docs/`, is "not found".
- Write links between guides as relative `.md` paths (`../deployment.md#what-the-server-needs`). They work on GitHub and are rewritten to site addresses on the website. Headings get the same anchors GitHub gives them.
- Raw HTML in the Markdown is stripped and `javascript:` links are dropped, so a guide can never run a script on the site.
- Each guide lists its `##` sections in an *On this page* column on wide screens, and its code blocks get a copy button.
- Adding `.md` to an address (`/docs/deployment.md`, `/docs.md` for the index) returns the Markdown itself; each page links its source on GitHub.

The site serves the documentation of the release it runs. Copies per release start with 1.1.

`docs` is a reserved path on every install, so no newsroom's section or page can take it.

## The first content

```bash
php artisan website:build
```

Run once, into an empty install, after the owner account exists. It writes through the same actions the admin uses:

- the identity (Newsforge, the lockup for the light and the dark theme), English as the main edition and Romanian under `/ro`
- the sections *How it works* and *Project news*, and the maintainer's byline
- the explainers and the first news story, in both languages
- the pages: Features, Get started, Security, About, Contact, Privacy and the accessibility statement
- the main and footer menus and the home front
- the tip page and the listings switched off

The words are in `app/Website/Content/SiteCopy.php`. After the build, the site is edited in the admin like any newsroom; the command refuses to run again once there are stories or sections.
