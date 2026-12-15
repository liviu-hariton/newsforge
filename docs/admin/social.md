# Social accounts

Newsforge posts your stories to the newsroom's own accounts on **Mastodon**, **Bluesky**, a **Facebook Page** and **X**. Each post carries a short text (the headline, unless an editor writes one) and the story's link, which the network shows as a preview card.

## Connecting an account

Go to **Settings → Integrations → Social networks**, pick the network and fill in its fields:

| Network | What you need |
|---|---|
| Mastodon (and servers with Mastodon's API) | The server's address and an access token: on the server, **Preferences → Development → New application**, with the `write:statuses` permission |
| Bluesky | The account's handle and an **app password** (Settings → Privacy and security → App passwords), never the account password |
| Facebook Page | The Page ID and a long-lived Page access token with `pages_manage_posts`, from a Meta app connected to the Page |
| X | The app's API key and secret, and the account's access token and secret, from the X developer portal; the app needs **Read and write** permission |

**Test the connection** signs in to the account without posting anything. You can switch on several networks at once.

Each account has two more settings:

- **Post new stories by themselves**: each story goes out once, when it is first published, with its headline. Leave it off to decide story by story.
- **Editions**: which language editions the account is for (for example `ro, en`). Empty means the main edition only.

## In the story editor

The **Social accounts** box in the side panel shows each account:

- *Posted*, with a link to the post;
- *Posts by itself when the story is published* (before publication);
- *Post now*, once the story is published, for accounts that do not post by themselves. Write your own text in the box under the list, or leave it empty to post the headline;
- *Not posted*, with the network's reason, and *Try again*.

A story goes to each account once. Embargoed and scheduled stories go out when they are published, never before. Members-only stories are posted like the others: the post shows the headline and the link, and the text stays behind the paywall.

## When a story is unpublished

Its posts are deleted from the accounts that are still connected. Posts waiting to go out are cancelled.

The permission **Post stories to social accounts** (`social.post`) allows Post now; editors-in-chief and desk editors have it by default.
