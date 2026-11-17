# Ads

Newsforge shows ads in two places: **after a story's text** (before the comments) and **on the home page and section pages** (before the list of stories). Every ad is labelled *Advertisement* with the name of whoever placed it, and has a *Why am I seeing this?* note (DSA Art. 26).

No ad of any kind appears until the reader accepts **Advertising** in the cookie banner, and members on a plan marked *ad-free* never see ads. While you run ads, the banner offers the Advertising category; when you stop, it disappears.

## Campaigns

**Ads → Campaigns** (*Run ad campaigns*, given to the *Ad manager* role):

- **Kind**: *Direct* (sold to a client) or *Newsroom notice* (your own promotions, which fill the slots left free).
- **Advertiser**, and **Paid for by** when someone else pays: both are shown to readers.
- The ad itself: a **headline**, an optional **text**, an **image** from the media library (shown cropped 3:2) and the **address** it leads to. Ads are shown as cards in the site's style, never as code from the advertiser.
- **Slots**, **sections** (none ticked: everywhere; a campaign aimed at a section comes first there), **start** and **end** dates, and a **weight** to share a slot between campaigns.

Each campaign counts its impressions and clicks; the list shows both and the click rate. A click goes through the site (`/ads/click/…`) to be counted, then to the advertiser.

## Order in a slot

1. A direct campaign for that slot (one aimed at the section first).
2. The ad server, when one is switched on.
3. A newsroom notice.

## Ad server

Under **Settings → Integrations → Advertising**, switch on **Google Ad Manager** and enter the **ad unit path**: your network code and the site's unit, for example `/12345678/gazeta`. Newsforge adds the slot's name (`/12345678/gazeta/article`, `/12345678/gazeta/front`) and the section as targeting, so create those units in Ad Manager with the sizes 300×250 and 336×280 (after the story) and 728×90 and 300×250 (fronts). Google's tag loads only for readers who accepted advertising. The **Demo** server shows marked placeholders, for trying the theme.

## Sponsored stories

Paid content written for an advertiser is a story with the **Sponsored** genre: it carries the sponsor's name above the text and in the page's markup, and is never mixed up with the newsroom's journalism.
