# Categories, tags and topics

**Categorii și etichete** in the admin sidebar needs *Gestionează categoriile, etichetele și subiectele*, which editors-in-chief and desk editors have by default.

## Categories

Categories divide the site into sections and give them their addresses. A subcategory's address nests under its parent: *Fotbal* under *Sport* lives at `/sport/fotbal`.

- **Name** and, with several language editions, a name per edition. The address is made from the name unless you type one.
- **Parent**: moving a category takes its subcategories with it.
- **Order**: lower numbers come first in menus.
- **Active**: an inactive category is left out of menus and the site.
- **Search engines**: a title and a description for results; blank uses the name.
- **IPTC Media Topic**: the subject news agencies use for the section (politics and government, football, weather…). Type a word and pick from the list. See below.

A category with subcategories, or with stories, cannot be deleted: move them first.

## IPTC Media Topics

[IPTC Media Topics](https://iptc.org/standards/media-topics/) are the subject codes news agencies and search engines share, about 1,100 of them in a tree (*politics and government › election*). Newsforge ships the whole list; the first two levels are in Romanian too, the deeper ones in English.

Give each category a topic, and a story up to three of its own in the editor's **SEO** tab. A story's subjects are its own topics plus its section's (or, when the section has none, the nearest parent section's). They go into the story's structured data (`about`, by the topic's IPTC address), the [API](api.md) (`media_topics`) and the feeds for partners. Readers do not see them.

The list is IPTC's, under the CC BY 4.0 licence; `scripts/iptc/media-topics.mjs` rebuilds it from IPTC's latest release.

## Tags

Tags link stories about the same people, places or themes. Each has its own page, at `/{tag}`. Editors can create tags straight from the story editor by typing them. Deleting a tag takes it off every story.

## Topics and series

A topic collects the stories of a running story (an election, a trial, the floods) on one page, with an introduction. Tick **Series in episodes** when the stories should be read in order: they are then numbered and listed oldest first.

## Addresses

Every page of the site (stories, categories, tags, topics, pages) shares one set of addresses, so two pages can never have the same one. When you change an address, the old one keeps working and sends readers and search engines to the new one (a permanent redirect). A deleted page answers *gone* (410), so search engines drop it.

Some addresses are reserved for the system and cannot be used: `admin`, `api`, `cont`, `cautare`, `feed`, `sitemap…`, `robots.txt`, the language codes (`en`, `ro`) and a few others listed in `config/newsforge.php`.
