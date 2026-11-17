# Reader accounts

Readers can open a free account on the site. It is separate from staff accounts: a reader account never opens the admin, and signing in as a reader does not sign anyone in as staff.

## What readers get

- **Reading list**: a *Save* button keeps a story for later (*My account → Reading list*).
- **Following**: authors, topics, tags and sections, with a page of their newest stories.
- **History**, only if they turn it on in *Preferences*. It is off for every new account; turning it off deletes it.
- **Preferences**: name, language, light or dark theme (or the device's), larger text in stories, e-mail address and password, connected accounts.
- **My data**: a download of everything the account holds, and deleting the account at once (with the password, when it has one).

The account pages are at `/cont` (`/account`, and `/en/account` in the English edition). Search engines never index them.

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
