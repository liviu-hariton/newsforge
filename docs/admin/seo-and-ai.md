# SEO and AI crawlers

**Settings → SEO and AI** decides how search engines and AI services find and use your journalism. You need the *Manage settings* permission.

## What search engines get, always

Newsforge writes these for you; there is nothing to set up.

- **Sitemaps** at `/sitemap.xml`: every live story (with its main photo), every section, tag and topic, and every standing page and author page, for each language edition. Stories under embargo, scheduled or taken down never appear.
- **The Google News sitemap** at `/sitemaps/news.xml`: the stories of the last 48 hours.
- **Structured data** on every page: each story is marked as a news article (an opinion piece, an analysis, a review and so on as their own type) with its authors, dates, section, photo and subjects (its [IPTC Media Topics](categories-and-tags.md#iptc-media-topics)). The newsroom is marked as a news organisation, linked to your ethics, corrections and ownership pages once those pages exist. A premium story is marked as paid content, so Google knows the full text is behind the paywall and does not treat it as hiding content.
- **RSS feeds**: add `/feed` to the home page, a section, a tag, a topic or an author page (`/delta/feed`, `/autor/ioana-marin/feed`). Feeds give the headline, the authors and the standfirst, never the full story.

## AI assistants and AI training

There are two kinds of AI crawlers, and you decide about each separately.

| Setting | Who | Default |
|---|---|---|
| AI assistants that cite and link to the site | ChatGPT Search, Claude, Perplexity and similar: they answer a reader's question and link to your story | On |
| Crawlers that collect pages to train AI models | GPTBot, ClaudeBot, Google-Extended, CCBot and similar | Off |

The settings page lists every crawler in each group. `robots.txt` follows your choice, and the admin, accounts and search results stay closed to every crawler whatever you choose.

While training crawlers are off, Newsforge also **reserves your text and data mining rights** in the machine-readable form the EU copyright directive (2019/790, Art. 4(3)) recognises: `/.well-known/tdmrep.json`, a `tdm-reservation` header and a meta tag on every page. If you license your archive for AI training, enter the address of your licensing page under *Text and data mining licensing policy*; it is published with the reservation.

AI assistants also get:

- `/llms.txt`: a short description of the newsroom, its sections and its editorial standards.
- A **Markdown version** of every story and standing page: add `.md` to the address. It has the same text the reader sees; a premium story gives only its opening paragraphs.

## IndexNow

When a story is published, corrected, changed or taken down, Newsforge tells Bing, Yandex, Seznam and the other engines that take part in IndexNow within five minutes, so they update their results without waiting for a crawl. It runs on the live site only; a staging or local copy never announces its addresses. You can see the task under **System → Scheduled tasks** (*Announce changed pages through IndexNow*).

## Google's “preferred source” button

Stories end with a link that lets a reader choose your site as a preferred source in Google's results. Switch it off in the settings if you do not want it.
