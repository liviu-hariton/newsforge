# Fediverse

Each edition can have an account that people on Mastodon and other fediverse servers (Misskey, Friendica and others that speak ActivityPub) follow like any other account. New stories appear in their timelines by themselves.

## Switching it on

Go to **Settings → Fediverse** and turn on **Publish to the fediverse**. The page shows each edition's account:

| Edition | Account |
|---|---|
| The main edition | `@news@your-domain` |
| Other editions | `@news_en@your-domain`, `@news_de@your-domain`… |

Readers find the account by searching for that address on their own server, then press Follow. Put the address on your site (for example in the newsroom's profiles under **Settings → Newsroom**) and in your newsletters.

The account shows the newsroom's name, its tagline for that edition and its logo, from **Settings → Newsroom**.

## What is sent

- Each new story, once, when it is first published: the headline, the standfirst and the link. Never the text. Members-only stories go out the same way, so the text stays behind the paywall on your site.
- Stories published before the switch was turned on are not sent.
- A story you unpublish is deleted on the servers that have it.
- Corrections and later changes are not sent again: the link always opens the current version, with its correction note.
- Embargoed and scheduled stories go out when they are published, not before.

Replies, boosts and likes stay on the fediverse: nothing from other servers is shown on your site, and nobody can post to it through the fediverse. The site keeps who follows each account (to know where to send new stories) but shows only the number.

## Switching it off

Turn the switch off and the accounts can no longer be found; nothing more is sent. Followers are kept: switch it back on and they get new stories again.

## For the technical team

- The addresses are `/.well-known/webfinger`, `/activitypub/actors/{account}` (with its `inbox`, `outbox` and `followers`), `/activitypub/inbox` (shared) and `/activitypub/notes/{story}`. They all answer 404 while the switch is off.
- Posts are signed with HTTP Signatures (RSA-SHA256). The key pair is made the first time the switch is turned on; the private key is stored encrypted.
- Every post received is checked against the sender's published key before anything is kept. Only follows, unfollows and account deletions are kept, then handled on the queue, once each.
- Delivery goes through the queue (Horizon), one request per server, tried again for up to a few hours when a server is down.
