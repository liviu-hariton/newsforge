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
