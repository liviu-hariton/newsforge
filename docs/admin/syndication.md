# Syndication

**Settings → Syndication** (*Manage syndication partners*, owner and administrators by default) is for partners who republish your stories: another newsroom, an aggregator, a news agency. Each partner takes your stories from a feed with its own key.

## Adding a partner

Give the partner a name, then choose:

- **Members-only stories in full**: off, a members-only story stops where the paywall starts, as it does for readers; on, the partner gets the whole text. Free stories are always whole.
- **Sections**: only stories from the sections you tick, and their subsections. Nothing ticked: every section.

*Add and make a key* shows the key once. Copy it and send it to the partner safely; Newsforge keeps only a fingerprint of it. *Replace the key* makes a new one and stops the old one at once; switching **Feed on** off pauses the partner without losing its settings; *Remove* deletes the partner and its key. The list shows how many requests each partner has made and when it last did. Every change is in the activity log.

## The feeds

| Feed | Address | What it gives |
|---|---|---|
| ninjs 3.2 | `/syndication/ninjs` | a JSON list of [IPTC ninjs](https://iptc.org/standards/ninjs/) items: headline, standfirst, text as HTML (`bodies`, role `main` or `teaser`), byline, dates, genre and [IPTC Media Topics](categories-and-tags.md#iptc-media-topics) as IPTC codes, tags, and the lead image with its caption, credit and copyright |
| RSS 2.0 | `/syndication/rss` | the same stories, with the text in `content:encoded`, the section and IPTC codes as categories, and the lead image as an enclosure |

The partner sends its key as a bearer token (`Authorization: Bearer nfs_…`) or adds `?key=nfs_…` to the address, for feed readers that cannot send headers. Optional parameters:

- `locale`: the language edition (the main one when left out);
- `since`: an ISO 8601 date and time; only stories published or changed after it;
- `limit`: how many stories, up to 50 (the default).

Only live stories are in the feeds: never drafts, scheduled or embargoed stories, or stories taken down. Images under embargo are left out. A generated image carries IPTC's *trained algorithmic media* source type, as the EU AI Act asks. The feeds are not for search engines (`noindex`), and each partner can make 120 requests a minute.
