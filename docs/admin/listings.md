# Listings: events, classifieds and jobs

Readers post events, classified ads and jobs; the newsroom can post them too. For each kind you decide who may post: the newsroom only, readers with an account, or everyone, also without an account. Authors choose a **plan**, free or paid, that says what the listing costs and how long it stays up. A moderator approves listings before they go up.

On the site each kind has its own section, in every edition: **/evenimente**, **/anunturi** and **/joburi** (in English **/events**, **/classifieds**, **/jobs**). Each listing has its own page, for example `/evenimente/12-concert-caritabil`; if its title changes, the old address redirects to the new one.

## What readers see

- **Events** are listed soonest first, with quick filters (*Today*, *This weekend*, *Next 7 days*, *Next 30 days*), a category filter, a search, and a **month calendar** (on a phone, the list of days that have events). A weekly or monthly event shows its next dates. The event page has **Add to calendar** (an `.ics` file), a **Map** link to OpenStreetMap (no map is loaded on the page) and, when the newsroom covered the event, **Our coverage**.
- **Classifieds** show a photo, the category, the kind (*For sale*, *Wanted*, *For rent*, *Service*, *Free*), the price and who is selling (private person or business).
- **Jobs** show the employer, the town (or *Remote*), the kind of contract, the salary range when given, and the application deadline.

Promoted listings come first and are marked *Promoted*.

Contact details stay private: a reader writes to the organiser, seller or employer through the form on the listing's page, and Newsforge forwards the message by e-mail with a reply address. A job application can carry a CV (PDF, Word or OpenDocument, up to 5 MB). Newsforge keeps no copy of messages or CVs. A phone number, when the author gives one, is shown on the listing.

## Posting

**With an account**: **My account → Listings → Post an ad** (or *Add an event*, *Post a job*). The author chooses a plan, fills in the details for that kind, the place, the price or salary, photos (as many as the plan takes; jobs: the employer's logo) and the contact details, then **Send for approval**. The author confirms the listing follows the rules and the law.

From their account, authors can **Edit** a listing (it goes back to moderation and is off the site until approved again), **Withdraw** it, **Pay**, and **Renew** an ad or job that is about to expire or has expired. An edit does not add time: if the period ends while the changes wait for approval, the author is told to renew.

**Without an account**, when *Settings* allows everyone to post: the button on the section's page opens the same form at `/anunturi/adauga` (in English `/classifieds/new`), and signed-in readers are taken to their account.

1. The author sends the form and gets an e-mail with a private link. Nothing they typed is repeated in that e-mail, so the form cannot be used to write to strangers.
2. On the listing's private page they press **Send for approval**. Only then does the listing reach the moderators. One nobody confirms is deleted after 48 hours.
3. From the same page they later edit, pay, download the invoice, renew and withdraw. The link is in every e-mail about the listing; whoever lost it can ask for it again under the form.

One address can send three listings an hour. The contact e-mail stays the confirmed one. If the author later opens an account with the same address and confirms it, their listings move into the account, with the moderators' decisions about them.

## Plans

**Listings → Plans** (*Manage listings*). Each kind has its own plans; with none, only the newsroom can post that kind. A plan has:

- a **price** (0 means free) and, if you want, a **price for members**: 0 makes the plan a benefit of the [membership](memberships.md);
- how long the listing **stays up** (events stay up until they end), how many **photos** it takes, and for how many days it is **promoted** at the top of its list;
- **who can choose it**: all authors, readers with an account only, or members only;
- a **limit per person**: how many listings one person can have on it at once, for example one free ad at a time.

*Already chosen on the form* selects a plan beforehand. A change to a plan applies to new listings only: those already sent keep the price and the terms they were sent with. Turn off *Can be chosen* to retire a plan.

Plans with a price are offered only while a card processor is on in **Settings → Integrations**; the page warns you when none is.

### Payment

The author pays **only after approval**, so a refused listing is never charged. The listing goes up as soon as the payment arrives. A company invoice can be asked for on the form. Each payment is invoiced through the invoicing service in *Integrations*, like memberships.

A **renewal** is paid at once, because the content has already been approved. The listing stays as it is while the payment is awaited, and the new period is added to the days it has left. A renewal nobody pays for is dropped after 30 days.

Before paying, the author asks for the publication to start at once and acknowledges what that means for the 14-day right of withdrawal that consumers have. The time of this consent is kept with the order. Ask your lawyer to check the wording, and your terms, for your country.

A payment that arrives for a listing refused, removed or withdrawn in the meantime is recorded on the listing's page in the admin and does not put it back up. Refund it from the processor's own panel if it is due.

## Moderation

**Listings** in the admin menu (*Moderate listings*): the tabs *To approve*, *Waiting for payment*, *Published*, *Ended* and *All*, with a filter by kind and a search. On a listing:

- **Approve and publish**, or, for a paid listing, **Approve; publish once paid**: the author is told by e-mail.
- **Do not approve** (before it is up) or **Remove** (once it is up), with the ground (the listing rules, or the law), the reason (spam, scam, goods that may not be advertised, misleading, duplicate, discrimination, personal data, illegal content) and what you found. The author gets a **statement of reasons** by e-mail (DSA Art. 17) and sees the decision in their account.
- **Put back** a refused or removed listing, and **Promote** a published one for some days. A listing on a paid plan that was refused before it was paid for goes to *Waiting for payment* when you put it back.

The listing shows who sent it (*No account, address confirmed* for people without one), its plan, and each order with its payment.

**Trusted authors**: in *Settings* you can let readers with an account skip moderation after a number of approved listings (0, the default, means never). It applies only while none of their listings was refused or removed in the last year (counting those sent from the same address without an account), and never to people without an account. These approvals are marked as automatic in the records.

The newsroom's own listings (**Add**, with *Manage listings*) go up at once and are never charged.

## Reports (DSA Art. 16)

Every listing has **Report this listing**, for anyone. **Listings → Reports** works like comment reports: deciding to remove sends the author the statement of reasons, and everyone who reported the listing is told the decision. The figures are in the **transparency report** (*Comments → Transparency report*), next to the comments'.

## Expiry

The scheduled task **Expire listings** runs every hour: ads and jobs come down when their time is up (or, for jobs, after the application deadline), past events leave the lists, and authors get a reminder with a renew link a few days before an ad or job expires. An expired ad or job answers *no longer up* (HTTP 410); an ended event stays readable, with a note, but leaves search engines' index.

The same task deletes what is no longer needed from people without an account: listings nobody confirmed after 48 hours, and ended listings after 180 days. An ended event stays, without the author's name, e-mail and phone.

## Settings

**Listings → Settings** (*Manage listings*): which sections are on the site and who can post to each, after how many approved listings an account skips moderation, how many days before expiry the reminder goes, and how long the newsroom's own ads and jobs stay up and how many photos its ads take. What posting costs is in **Listings → Plans**. **Listings → Categories**: the categories per kind, with a name per edition language.

## Search engines

Events carry `Event` markup and jobs `JobPosting` markup (with the salary, the deadline and the employer), both built from the listing's own fields. Live listings are in the sitemap (`listings-<language>-1.xml`); filtered lists are `noindex, follow`.

## Planning

A planning item can be linked to an event (*Event covered*). Once the story is published, it appears on the event's page under *Our coverage*.
