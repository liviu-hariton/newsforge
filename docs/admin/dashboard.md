# The dashboard

The dashboard is the first page after signing in (**Panou** in Romanian). It shows the day in figures, what needs attention now, and the lists each person works from. Everyone sees only what their permissions reach: a contributor sees their own stories, a moderator the moderation queue, the owner everything.

## The menu

The menu at the side is grouped by the work the pages are for. Everyone sees only the entries their permissions reach, and a group with none of them is left out.

| Group | What is in it |
| --- | --- |
| **Newsroom** (**Redacție**) | Stories, Planning, Wire, Tips, Contacts, Media, Transcripts, Legal archive |
| **Site** | Front page, Categories and tags, Storylines, Podcasts, Pages, Authors, Ownership and funding |
| **Community** (**Comunitate**) | Comments, Reader questions, Reader photos, Polls, Listings |
| **Readership and revenue** (**Public și venituri**) | Audience, Readers, Newsletters, Members, Ads |

The dashboard stays above the groups and **Settings** below them. Select a group's name to open or close it; the browser remembers your choice. The group of the page you are on is always open when the page loads. If your menu is short, every group starts open.

## Figures

A row of figures, each with bars for the last days (or weeks) under it. Selecting a figure opens the full list.

| Figure | Who sees it | What it counts |
| --- | --- | --- |
| **Published today** | anyone who writes stories | stories first published today, on the newsroom's clock; a writer without *Edit anyone’s stories* counts only their own. Under it: how many more are scheduled for later today |
| **Page views today** | *See page counts and reports* | today's page views from the newsroom's own counters, and yesterday's |
| **Members** | *See members and stop a membership* | memberships that give access now (active or with a payment being retried), with this week's joins and cancellations; the bars are the last 12 weeks |
| **Moderation** | *Moderate comments and reports* | held comments plus open reports; red when a report is past the target (below) |

## Alerts

A strip under the figures, the most urgent first. Each one links to where it is handled.

- **Scheduled tasks are not running** (*Manage scheduled tasks* or *See system health and queues*): the scheduler has not run in the last five minutes, so nothing scheduled is published. See [Scheduled tasks](scheduled-tasks.md).
- **A report is past the target** (*Moderate comments and reports*; for listings, *Approve, refuse and remove listings; answer reports*): a report on a comment or a listing has waited longer than the newsroom's target for a decision. The DSA asks for timely decisions; the target is 24 hours unless the server sets another with `NEWSFORGE_REPORT_TARGET_HOURS`.
- **A webhook was switched off** (*Manage API keys and webhooks*): it failed 15 times in a row, so its receiver no longer hears from the newsroom. See [API](api.md).
- **An embargo lifts soon**: an embargoed story is published within the next 24 hours.
- **Listings wait for review** (*Approve, refuse and remove listings; answer reports*).
- **Live now** (*Post in their desk’s live coverage*): a live coverage is running; the link opens its console.

## Lists

- **Waiting for you**: drafts you may move on now. A story assigned to you, or one being edited or waiting for sign-off on a desk where you are an editor (on any desk with *Publish without the sign-offs the workflow asks for*). Your own stories wait for others, so they are not here unless assigned back to you. The oldest wait comes first.
- **Your stories in progress**: your own drafts and scheduled stories, last changed first.
- **Today's budget** (*See planning and pitch ideas*): the planning board's counts for today and what is still to come, by deadline, with your own assignments marked.
- **Most read today** (*See page counts and reports*): the five most read stories so far today.
- **Scheduled**: the next stories the scheduler publishes, embargoes marked.

A list with nothing in it is left out. If nothing at all applies to someone, the dashboard says that it fills in as the newsroom works.
