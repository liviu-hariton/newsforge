# Importing from WordPress

**Settings → Import from WordPress** (*Import a WordPress site*, held by the owner and administrators) brings a WordPress site into Newsforge: posts become stories, with their authors, categories, tags, images and comments, and the old addresses redirect to the new ones.

## Two ways in

- **An export file.** In WordPress, *Tools → Export → All content* gives an `.xml` file (WXR). It holds everything, drafts included. Upload it here; the size limit is what PHP accepts for an upload (shown under the field), at most 512 MB. For a bigger file, run the import on the server:

  ```sh
  php artisan newsforge:import-wordpress /path/to/export.xml
  ```

- **The site's address.** Newsforge reads the site's public REST API (`/wp-json/`, or `?rest_route=` on sites without pretty links): published posts and pages, approved comments, the authors who published. Nothing to download, but drafts and comments waiting for approval stay behind. A plugin can turn the API off; then use an export file.

Choose the **edition** the stories arrive in, and what to bring: **images**, **comments**, **redirects**, **pages**, and (export file only) **drafts**.

## What arrives, and how

| WordPress | Newsforge |
|---|---|
| Post, published | A published story with its original date. It appears on the site, in search and in the sitemap at once; readers and followers are sent nothing. |
| Post, scheduled | A story scheduled for the same time. |
| Post, draft, pending or private | A draft (only with *drafts* on). |
| Password-protected post | A draft, listed under *Things to check*. |
| Page | A standing page. |
| Author | An author, matched to an existing one by e-mail address (by slug when the source has none, as the REST API). |
| Category | A category, with its parents. A post's first category becomes the story's category; the others become tags. *Uncategorized* is left out. |
| Tag | A tag (only tags some post uses). |
| Featured image, images in the text, galleries | Library images, the original size rather than WordPress's resized copies, with their alt text and caption. Only images of the site itself (or WordPress uploads on a CDN) are copied; other sites' images are left out and listed. |
| Embeds (YouTube, Vimeo, X…) | Embed blocks, for the services Newsforge embeds; other links stay links. |
| Comment, approved | A published comment, with the commenter's name and date. Replies deeper than one level hang under the first comment of their thread. |
| Comment, waiting | A comment in moderation. Spam, the bin, pingbacks and trackbacks stay behind. |

Commenters' e-mail and IP addresses are not kept. Comment text is plain text; formatting is dropped.

The text keeps paragraphs, headings, lists, quotes, tables, links, bold and italics. Shortcodes become what they show (`[caption]` a captioned image, `[gallery]` a gallery, `[embed]` an embed); other plugins' shortcodes are unwrapped or dropped. Scripts, styles and forms never come through. Links to the old site become addresses on this one.

## Redirects

Every imported story, page, category, tag and author keeps its old address (`/2024/05/03/title/`, `/category/news/local/`, `/tag/water/`, `/author/ana/`), which answers **301** to the new one. Once the old domain points at Newsforge, links and search results keep working. An old address another record already holds is left alone. Addresses of the form `/?p=123` are not redirected.

## While it runs

The import runs on the queue: you can leave the page. Its page shows the stage, how many stories are done, the counts and **Things to check** (images that could not be downloaded, protected posts, items left out), and updates by itself. **Stop the import** keeps what is already in.

One import runs at a time. Importing the **same site again** brings only what is new: what each WordPress item became is remembered per site.

The uploaded file and what was read from it are deleted when the import ends, stops or fails. The REST address is fetched only if it is a public address: Newsforge never reaches its own server's network this way.

## From the console

```sh
php artisan newsforge:import-wordpress <file-or-address> [--locale=en] [--no-media] [--no-comments] [--no-redirects] [--no-pages] [--drafts]
```

It runs in place (not on the queue), shows a progress bar, then the counts and the last warnings.
