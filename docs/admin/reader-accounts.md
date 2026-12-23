# Reader accounts

Readers can open a free account on the site. It is separate from staff accounts: a reader account never opens the admin, and signing in as a reader does not sign anyone in as staff.

## What readers get

- **Reading list**: a *Save* button keeps a story for later (*My account → Reading list*).
- **Following**: authors, topics, tags and sections, with a page of their newest stories.
- **History**, only if they turn it on in *Preferences*. It is off for every new account; turning it off deletes it.
- **Preferences**: name, language, light or dark theme (or the device's), larger text in stories, e-mail address and password, connected accounts.
- **My data**: a download of everything the account holds, and deleting the account at once (with the password, when it has one).

The account pages are at `/cont` (`/account`, and `/en/account` in the English edition). Search engines never index them.

## A site without reader accounts

Some newsrooms want no reader accounts at all. **Settings → Readers** has one switch, *Readers can open accounts and sign in*, for whoever manages the settings. While it is off:

- Nobody can sign in or open an account. The sign-in link leaves the header, and the account pages answer "not found".
- Comments already published stay visible, but nobody can write new ones. A story without comments shows no comment section.
- Polls show their choices without voting.
- The *Save* and *Follow* buttons disappear.
- No memberships are sold, and the plans page answers "not found". The meter and the registration wall do not apply. Members-only stories stay locked for everyone: mark them free if they should be read.
- Donations still work, once or monthly. A monthly donor stops their gift from the link in its e-mail (see [Memberships](memberships.md#donations)).
- Events, classifieds and jobs are posted by the newsroom, and by everyone for the kinds you open to people without an account (see [Listings](listings.md#posting)).
- Newsletter sign-up, tips and reporting a comment work as before.

Nothing is deleted. Accounts, saved stories and follows come back when the switch is turned on again, and **Readers** in the admin still lists the accounts.

Accounts cannot be switched off while a membership is still running (active, past due or paused). Members pay for access they reach by signing in, so end those memberships first.

## How readers sign in

1. **An e-mail link** (the first choice on the page): the reader types their address and gets a link that works once, for 20 minutes. A new address gets an account when the link is opened. The page answers the same whether or not an account exists, so nobody can use it to find out who reads you.
2. **Google, Facebook or X**, when you switch them on (below). An address that already has an account is never taken over this way: its owner signs in with the e-mail link and connects the provider in *Preferences*.
3. **A password**, for readers who prefer one (*Create an account with a password*). Wrong passwords are slowed down per address and per device; *Forgot your password?* sends a new password link.

New accounts with a password get an e-mail to confirm the address; links and outside accounts count as confirmed.

## Switching on Google, Facebook or X

Go to **Settings → Integrations → Reader sign-in**, choose the provider and fill in the **Client ID** and **Client secret** from the app you create with the provider:

- Google: Google Cloud console → APIs & Services → Credentials → OAuth client ID (web application).
- Facebook: Meta for Developers → your app → Facebook Login.
- X: developer.x.com → your app → User authentication settings (OAuth 2.0). X does not always share an e-mail address; readers it does not share one for are asked to use the e-mail link.

The integration page shows the **callback address** to give the provider, for example `https://example.com/account/connect/google/callback`. It is the same for every edition.

Only the reader's name and e-mail address are asked for.

## Readers in the admin

**Readers** lists every account, with a search by address or name and filters for unconfirmed and closed accounts. It needs *See reader accounts* (the audience manager and moderators by default); changing anything needs *Manage readers* (the audience manager).

A reader's page shows the account's state, when it was opened and last used, how the reader signs in, and how many stories they saved and things they follow. What they read and saved is not shown: it belongs to them.

- **Close the account** signs the reader out on every device and keeps them out until you **reopen** it.
- **Delete the account** erases it with everything it keeps, after you confirm your password; the activity log keeps who did it.

### Groups

**Readers → Groups** holds groups such as members, partners or a school. Access rules (memberships and the paywall) can name them. A reader is in a group when you add them (by e-mail address, one per line) or, if the group has an **e-mail domain**, when their confirmed address is at that domain: every confirmed `@liceul-tulcea.ro` reader is in the *Liceul Tulcea* group without anyone adding them.
