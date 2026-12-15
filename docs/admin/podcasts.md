# Podcasts

**Podcasts** in the menu (*Manage podcasts and their episodes*: editor-in-chief and desk editors by default) holds the newsroom's shows. Each show has a page on the site at `/podcast/<address>`, a page per episode, and a feed you submit once to Apple Podcasts, Spotify and the other apps; new episodes reach them from it.

## A show

*Add a show* asks for:

- **Title** and **Address** (`/podcast/ora-de-stiri`; empty: made from the title). Changing the address later changes the feed address too, and the apps lose the show.
- **Description**, for the apps and the show page.
- **Author**, the name the apps show under the title (usually the newsroom), and a **contact e-mail for the apps**: Apple and Spotify write there to confirm the show is yours. It is in the feed, not on the page.
- **Language** (when the site has several editions), **Category** (Apple's list; a newsroom's shows usually go under *News* or one of its subcategories), **Order** (*newest first* for news and talk, *in order* for a series meant to be heard from the start) and **Explicit content**.
- **Cover**: a square JPEG or PNG, 1400 to 3000 pixels a side. The apps refuse a show without one, so the show page warns you until it has one.

The show page in the admin shows the **feed address** with a copy button. Submit it in Apple Podcasts Connect and in Spotify for Creators (and, if you like, in other directories such as the Podcast Index); after that, nothing else needs submitting. *Show on the site and in the feed* off hides the show and stops the feed without deleting anything.

## Episodes

*Add an episode* takes a title, the **audio file** (MP3 or M4A, up to 60 MB; MP3 at 96–128 kbps plays everywhere), the show notes, and optionally a season, an episode number, a type (*episode*, *trailer*, *bonus*) and the number of a story the episode goes with. The **length** fills in from the file when you choose it.

**Publish at** decides when it goes out: the current time by default, a time in the future to schedule it, or empty for a draft. Until its time an episode is nowhere: not on the show page, not in the feed, not in the sitemaps, and its audio address answers *not found*. In the admin you can listen to drafts and scheduled episodes.

Replacing an episode's audio deletes the old file; removing an episode or a show deletes the audio. The apps may keep a copy they already downloaded.

## On the site

`/podcast` lists the shows that have published episodes. A show's page has its description, the feed address for listeners who add it by hand, and its episodes newest first with a player each, 20 to a page. An episode's page has the player, a download link, the show notes and the link to its story. The pages carry PodcastSeries and PodcastEpisode structured data and are in the sitemaps.

The audio is served by Newsforge itself, with byte ranges (which the apps need to skip and resume). Podcasts are free to listen to; they are not behind the paywall.
