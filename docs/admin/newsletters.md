# Newsletters

**Newsletters** holds each edition's lists. Readers subscribe on the newsletters page (`/newslettere`, `/en/newsletters`), from the footer link, or from *My account → Newsletters*.

## Subscribing: always confirmed

Every subscription is **double opt-in**: the reader gets one e-mail with a link and nothing is sent to them until they open it. A reader signed in with a confirmed account address is subscribed at once, because that address is already proved. The page answers the same whether or not an address was already on a list, so it cannot be used to find out who subscribes.

Each subscription keeps its consent record: where it came from (form, reader account, invited by the newsroom), when the reader agreed and when they confirmed.

**Unsubscribing** takes one click from any newsletter. Mail programs that offer their own *Unsubscribe* button (Gmail, Apple Mail and others) do it without opening a page. A link that is merely opened (by a reader or a mail scanner) never unsubscribes anyone: the page asks first.

## Lists

**Newsletters → New newsletter**: a name, *how often* (what readers should expect, for example "Every morning at 7"), a description, the edition, and whether it is listed on the newsletters page. A list is either:

- **Written by the newsroom**: you pick the stories for each issue.
- **Automatic digest**: it goes out by itself at the chosen time and days, with the new stories from the chosen sections (all sections when none are chosen).

**Archive** stops a list for good and takes it off the site; its subscriptions stay as the record of consent.

## Subscribers

A list's **Subscribers** page shows each address, its state (unconfirmed, subscribed, unsubscribed, address refused), where it came from and since when.

- **Invite addresses**: up to 500 at a time. Each gets the confirmation e-mail; nobody is put on a list without saying yes.
- **Export subscribers (CSV)**: the confirmed addresses with their consent dates.
- **Delete**: removes the address and its consent record, for erasure requests.

Erasing a reader account also removes the subscriptions made with its address.

## Issues

**Newsletters → Issues** lists what went out, what is scheduled and the drafts. **New issue** asks which newsletter it is for, then:

- a **subject**, a **preview line** (shown next to the subject in the inbox) and an optional **introduction** (separate paragraphs with an empty line);
- the **stories**, from the edition's newest. Members-only stories appear by headline and standfirst only.

**Preview** shows the e-mail as subscribers will see it; **Send me a test** sends it to your own address. **Send** goes out now or at a set time; until then **Stop the schedule** turns it back into a draft. Once sending starts, the issue page counts how many went out and how many failed.

Each subscriber gets an issue once, even if a send is interrupted and picked up again. Someone who unsubscribes while an issue is going out is skipped. Automatic digests appear here by themselves, marked *Automatic digest*: one a day on the chosen days, after the chosen time, only when there are new stories.

## Sending

Newsletters go out through the e-mail provider marked as default in **Settings → Integrations → E-mail and newsletters**. With none switched on, Newsforge uses the mail settings in `.env` (SMTP, Amazon SES and others).

| Provider | Fill in | Bounces and complaints |
|---|---|---|
| **Brevo** | API key, sender address | Webhook (transactional) to the address shown on the integration page, followed by `?token=` and the *webhook code* you choose; events *hard bounce*, *spam*, *blocked*, *invalid* |
| **Mailgun** | Domain, API key, sender address, EU region if your domain is there | Webhooks *permanent failure* and *complaint* to the address shown on the integration page, with the *webhook signing key* from Mailgun |
| **Laravel Mail** | Nothing: the `.env` mail settings | — |

An address that bounces for good or marks a newsletter as spam is stopped on every list (*address refused*) and never written to again. A soft bounce (a full mailbox) changes nothing. **Test the connection** on the integration page checks the API key. Premium stories appear in newsletters by headline and standfirst only; their text stays behind the paywall.

Permissions: *Manage newsletters* (lists and subscribers: the editor-in-chief and the audience manager) and *Write and send newsletter issues* (also desk editors).
