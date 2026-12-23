# Memberships

Readers become members on the membership page (`/abonare`, `/en/subscribe`): they choose a plan, sign in or make a free account, and pay by card through your processor ([Card payments](payments.md)). The page is honest and calm by design: the price per period said plainly, no countdowns, and cancelling as easy as joining.

## Plans

**Members → Plans → New plan**:

- **Name**, **description** and **benefits** (one per line) in each edition's language.
- **Renews** every so many weeks, months or years.
- **Prices**: fill in each currency you sell the plan in (RON, EUR, USD, GBP). The page shows the newsroom's currency (`APP_CURRENCY`) by default. Processors that charge only in lei sell only RON prices.
- **No ads for members**, **Recommended** (chosen first on the page), **On sale**, **Order**.

A price change applies to new members only: each member keeps the price and period they signed up for.

## A member's year

1. **Joining**: the membership starts when the first payment comes in. The reader gets a welcome e-mail saying what they pay, when it renews, and where to cancel.
2. **Renewing**: at the end of each period, every hour the *Renew memberships* task charges the saved card, when the reader agreed to automatic renewal and the processor can keep cards. Otherwise the reader gets an e-mail with a payment link.
3. **A renewal that fails**: the member keeps access while Newsforge retries after the days set under **Plans → Failed payments** (1, 3 and 7 days by default), e-mailing the reader each time. After the last retry the membership ends, or is paused if you chose so.
4. **Cancelling**: *My account → Membership → Cancel membership*, two clicks. The membership lasts to the end of the period already paid and nothing more is charged. *Resume* undoes it until then.

Readers can also forget their saved card (renewals then come as a payment link) and see every payment they made.

## Members

**Members** lists memberships with their plan, price, state and next payment, and the totals per currency. A member's page shows everything that happened to the membership. **Stop the membership now** ends it at once (after your password), for example after a refund; nothing is refunded automatically.

Permissions: *Manage membership plans and payment retries* (the audience manager) and *See members and stop a membership* (the audience manager and the accountant).

## The paywall

**Members → Plans → Paywall** sets who reads what:

- **Members-only stories** (the *Members only* switch on a story) show their first paragraphs to readers who are not members, then the membership ask. The rest of the text never reaches their browser.
- **Free account after** N stories a month: readers without an account are asked to make one, free (by e-mail link, or Google, Facebook or X). 0 turns it off.
- **Free stories a month**: after N stories, readers who are not members see the membership ask. 0 turns the meter off. Once only a couple are left, a quiet counter under the story says how many.
- **Paragraphs before the paywall**: how much of a gated story everyone sees.
- **Sections always free** are never counted (members-only stories in them stay members-only).
- **Groups that read everything**: readers in these [reader groups](reader-accounts.md#groups), such as a school by its e-mail domain, read like members.
- **Gift links a member may send a month** (10 unless you change it; 0 turns gift links off). See below.

A story read once stays open for the rest of the month. Signed-in readers are counted on the server; readers without an account by a cookie holding only the ids of the stories they opened, signed so it cannot be changed, and kept only to the end of the month.

Search engines verified by their published method (reverse DNS to googlebot.com or search.msn.com, then forward DNS back to the same address) read gated stories in full, and the page's structured data marks them as not free (`isAccessibleForFree` with the gated part), as Google asks of paywalled sites. A crawler that only claims to be one gets what any reader gets.

## Gift links

Under a story that is behind the paywall for someone, a signed-in member sees **Give this story**. *Create a gift link* gives them the story's address with a gift code (`?gift=…`) to send to anyone. Whoever opens it reads the whole story without an account and without using up their free stories, with a line saying a member gave it to them and a link to join.

- A link opens only that story, for 30 days and at most 100 times, so a link posted publicly does not open the story for everyone.
- Asking again for the same story gives the same link while it works; each new story uses one of the month's links. The count starts again on the first of the month.
- Readers who are not members, and members of groups that read everything without a membership, see no gift box.
- Links are stored with their reader; deleting a reader account deletes its links.

## Invoices

Each membership payment (and each paid listing, see [Listings](listings.md)) is invoiced through the invoicing service marked as default in **Settings → Integrations → Invoicing**: **SmartBill**, **Oblio** or **FGO** (they number the invoice in your series, send it to e-Factura and make the PDF). With none switched on, no invoice is issued.

Outside Romania, or without an invoicing service, choose **Newsforge PDF**: Newsforge issues the invoices itself. Fill in the seller's legal name and address, the VAT and registration numbers, an invoice **series** (for example `NF`), the language (`en` or `ro`) and an optional footer note (bank details, a mention your accountant asks for). Invoices are numbered in the series without gaps (`NF 000001`, `NF 000002`), with the VAT worked out per rate, and each one is kept exactly as issued, so its PDF never changes; a cancellation is a credit note in the same series. Newsforge PDF sends nothing to an e-invoicing network: where the law asks for one, use a service that does.

- Under **Members → Plans → Invoicing** set the **VAT rate** your publication applies to subscriptions (ask your accountant; 0 if you are not VAT registered) and the **invoice line** (`:plan` becomes the plan's name).
- A reader who needs an invoice on a company fills in *I need an invoice on a company* when joining (company, tax number, address); the others get one in their name.
- Invoices in another currency carry the BNR rate of their issue date, which Newsforge fetches every banking day at 13:30 (*Settings → Scheduled tasks → BNR exchange rates*).
- Readers download their invoices from *My account → Membership*. A member's page in the admin lists them; an invoice the service refused shows its reason and **Try again**.

## Donations

**Members → Donations** lists the gifts and the monthly donors; its settings (for those who manage memberships) turn the donation page on (`/donatii`, `/en/donate`), set the suggested amounts and the smallest gift, monthly gifts, and the supporters page.

- **Once**: anyone can give, with a name and an e-mail address; no account needed.
- **Monthly**: the donor signs in (or makes a free account), and the card is kept for the following months, with their yes; a processor that cannot keep cards offers only one-off gifts. Every month the *Monthly donations* task charges it; a refused card stops the gift, and the donor is told how to start again. Donors stop it themselves from *My account → Membership*, or from the link in the e-mail that thanked them: it opens the gift's own page, with a button to stop it.
- **Without reader accounts** (Settings → Readers): anyone can give monthly, with a name and an e-mail address. The card is kept only for that gift and deleted when it stops. The donation page offers a donor who lost the e-mail a new link to their gift; the answer is the same whether or not a gift runs from the address.
- A donation is not a membership: it opens no members-only story and is not invoiced. Each donor gets a thank-you e-mail.
- **Supporters page** (`/sustinatori`): only the names of donors who ticked *You may name me*, never amounts.

## Prompts

**Members → Prompts** holds the asks shown at the end of stories: *become a member*, *a donation*, *the newsletter* (the reader subscribes right there, with the usual e-mail confirmation) or *a free account*. A prompt appears only under a story the reader could read in full, never on top of it and never next to the paywall.

Each prompt has a headline, a short text and a button, and rules: the edition, who sees it (everyone, readers without an account, readers with one, readers who are not members), the sections (none: all), how often the same browser may see it (at most once every N days), dates and a priority (the highest wins when several fit).

The list shows, for each prompt, how many times it was **shown**, how many **clicks** it got, and the **members and donations** that followed a click: the conversions by prompt.

## Group plans

**Members → Group plans** (*Manage plans and paywall*) gives an organisation (a company, a school, a library) access for its people. Billing stays outside Newsforge's checkout: agree the price, invoice it the usual way and note it on the plan.

A plan has dates (*From*, and optionally *Until*: the last day of access), and can be switched off at once without deleting it. People read members-only stories through it in three ways:

- **Invitations**: list e-mail addresses (up to 200 at once). Each gets a link that works once, for 30 days; whoever opens it signed in takes a seat, with any account. Open invitations can be withdrawn.
- **E-mail domains**: a reader whose *confirmed* address is at one of the plan's domains (e.g. `bibliotecatulcea.ro`) takes a seat the first time they open a members-only story. The seat goes back to the plan when their address moves to another domain, or the domain is removed from the plan.
- **Networks**: everyone on the listed IP addresses or ranges (e.g. `193.231.20.0/24`) reads without signing in. Ranges wider than /16 (IPv4) or /48 (IPv6) are refused. Network readers do not use seats.

*Seats* limits how many people can read through invitations and domains together (empty: no limit). The plan's page lists who holds a seat and how they got it; **Free the seat** gives it back. The organisation sees nothing of what its people read.

## Listings for members

A listing plan can have its own price for members, also 0, or be open to members only: for example, a free ad a month as a benefit of the membership. Set it in **Listings → Plans** (see [Listings](listings.md#plans)).
