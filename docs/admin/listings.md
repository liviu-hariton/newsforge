# Listings: events, classifieds and jobs

Readers with a confirmed account post events, classified ads and jobs from **My account → Listings**; the newsroom can post them too. Nothing a reader sends goes up before a moderator approves it.

On the site each kind has its own section, in every edition: **/evenimente**, **/anunturi** and **/joburi** (in English **/events**, **/classifieds**, **/jobs**). Each listing has its own page, for example `/evenimente/12-concert-caritabil`; if its title changes, the old address redirects to the new one.

## What readers see

- **Events** are listed soonest first, with quick filters (*Today*, *This weekend*, *Next 7 days*, *Next 30 days*), a category filter, a search, and a **month calendar** (on a phone, the list of days that have events). A weekly or monthly event shows its next dates. The event page has **Add to calendar** (an `.ics` file), a **Map** link to OpenStreetMap (no map is loaded on the page) and, when the newsroom covered the event, **Our coverage**.
- **Classifieds** show a photo, the category, the kind (*For sale*, *Wanted*, *For rent*, *Service*, *Free*), the price and who is selling (private person or business).
- **Jobs** show the employer, the town (or *Remote*), the kind of contract, the salary range when given, and the application deadline.

Promoted listings come first and are marked *Promoted*.

Contact details stay private: a reader writes to the organiser, seller or employer through the form on the listing's page, and Newsforge forwards the message by e-mail with a reply address. A job application can carry a CV (PDF, Word or OpenDocument, up to 5 MB). Newsforge keeps no copy of messages or CVs. A phone number, when the author gives one, is shown on the listing.

## Posting

**My account → Listings → Post an ad** (or *Add an event*, *Post a job*): the details for that kind, the place, the price or salary, photos (classifieds: up to the number set in *Settings*; events and jobs: one image) and the contact details, then **Send for approval**. The author confirms the listing follows the rules and the law.

When the newsroom charges for a kind of listing, the form shows the price, and the option to **promote** it. The reader pays **only after approval**, from their account, through the newsroom's card processor; a refused listing is never charged. A company invoice can be asked for on the form. Each payment is invoiced through the invoicing service in *Integrations*, like memberships.

From their account, authors can **Edit** a listing (it goes back to moderation and is off the site until approved again), **Withdraw** it, **Pay**, and **Renew** an ad or job that is about to expire or has expired (paid again when listings cost money).

## Moderation

**Listings** in the admin menu (*Moderate listings*): the tabs *To approve*, *Waiting for payment*, *Published*, *Ended* and *All*, with a filter by kind and a search. On a listing:

- **Approve and publish**, or, for a paid listing, **Approve; publish once paid**: the author is told by e-mail.
- **Do not approve** (before it is up) or **Remove** (once it is up), with the ground (the listing rules, or the law), the reason (spam, scam, goods that may not be advertised, misleading, duplicate, discrimination, personal data, illegal content) and what you found. The author gets a **statement of reasons** by e-mail (DSA Art. 17) and sees the decision in their account.
- **Put back** a refused or removed listing, and **Promote** a published one for some days.

The newsroom's own listings (**Add**, with *Manage listings*) go up at once and are never charged.

## Reports (DSA Art. 16)

Every listing has **Report this listing**, for anyone. **Listings → Reports** works like comment reports: deciding to remove sends the author the statement of reasons, and everyone who reported the listing is told the decision. The figures are in the **transparency report** (*Comments → Transparency report*), next to the comments'.

## Expiry

The scheduled task **Expire listings** runs every hour: ads and jobs come down when their time is up (or, for jobs, after the application deadline), past events leave the lists, and authors get a reminder with a renew link a few days before an ad or job expires. An expired ad or job answers *no longer up* (HTTP 410); an ended event stays readable, with a note, but leaves search engines' index.

## Settings

**Listings → Settings** (*Manage listings*): which sections are on the site and which readers can post to, the posting and promotion fees per kind (0 means free), how long ads and jobs stay up, how long a promotion lasts, the number of photos per ad, and how many days before expiry the reminder goes. **Listings → Categories**: the categories per kind, with a name per edition language.

## Search engines

Events carry `Event` markup and jobs `JobPosting` markup (with the salary, the deadline and the employer), both built from the listing's own fields. Live listings are in the sitemap (`listings-<language>-1.xml`); filtered lists are `noindex, follow`.

## Planning

A planning item can be linked to an event (*Event covered*). Once the story is published, it appears on the event's page under *Our coverage*.
