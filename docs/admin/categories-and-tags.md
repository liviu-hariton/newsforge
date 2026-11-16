# Categories, tags and topics

**Categorii și etichete** in the admin sidebar needs *Gestionează categoriile, etichetele și subiectele*, which editors-in-chief and desk editors have by default.

## Categories

Categories divide the site into sections and give them their addresses. A subcategory's address nests under its parent: *Fotbal* under *Sport* lives at `/sport/fotbal`.

- **Name** and, with several language editions, a name per edition. The address is made from the name unless you type one.
- **Parent**: moving a category takes its subcategories with it.
- **Order**: lower numbers come first in menus.
- **Active**: an inactive category is left out of menus and the site.
- **Search engines**: a title and a description for results; blank uses the name.

A category with subcategories, or with stories, cannot be deleted: move them first.

## Tags

Tags link stories about the same people, places or themes. Each has its own page, at `/{tag}`. Editors can create tags straight from the story editor by typing them. Deleting a tag takes it off every story.

## Topics and series

A topic collects the stories of a running story (an election, a trial, the floods) on one page, with an introduction. Tick **Series in episodes** when the stories should be read in order: they are then numbered and listed oldest first.

## Addresses

Every page of the site (stories, categories, tags, topics, pages) shares one set of addresses, so two pages can never have the same one. When you change an address, the old one keeps working and sends readers and search engines to the new one (a permanent redirect). A deleted page answers *gone* (410), so search engines drop it.

Some addresses are reserved for the system and cannot be used: `admin`, `api`, `cont`, `cautare`, `feed`, `sitemap…`, `robots.txt`, the language codes (`en`, `ro`) and a few others listed in `config/newsforge.php`.
