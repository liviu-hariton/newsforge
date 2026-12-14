# Notifications

The bell at the top of the admin tells you when something needs you. The red number counts the ones you have not opened; click one to go to the story or the planning board, and it is marked read. **All notifications** lists them all, with **Mark all as read**.

## What you are told about

| Notification | Who gets it |
|---|---|
| **You were assigned a story** | The reporter or photographer a planner gives an assignment to, with the deadline and the angle |
| **A story is waiting for your sign-off** | The desk editors (and the roles named in the desk's sign-offs) when a story is sent to sign-off |
| **A story was sent back to you** | The story's writers, with the note explaining why |
| **A story is ready to publish** | The desk editors, when the last sign-off is given |
| **Someone took over editing** | The person who was editing, when a colleague takes over |
| **An AI feature is close to its monthly budget** | The people who manage AI, at 80% of a feature's monthly budget |

Nobody is notified about their own action.

## Choosing how

**Which notifications I get** (from the bell or the notifications page) has a row per notification:

- **In the app**: always.
- **E-mail**: on by default for assignments, sign-off requests and stories sent back.
- **Browser**: a desktop notification while the admin is open in another tab. Press **Allow notifications** once so the browser may show them. This needs Reverb running; without it the bell still updates when you open it.

Notifications that go out by e-mail are sent in the background, so a slow mail server never holds up saving or publishing.

## In Slack or Microsoft Teams

The newsroom can also post notifications to a team chat channel: **Settings → Integrations → Team chat**.

1. In Slack, add an *incoming webhook* to the channel. In Microsoft Teams, open the channel's **Workflows** and choose *Post to a channel when a webhook request is received*.
2. Copy the webhook address into **Slack** or **Microsoft Teams** in Newsforge, switch it on and tick the notifications the channel gets (for example *Waiting for sign-off* and *Ready to publish*).
3. **Test the connection**: a test message arrives in the channel.

The channel gets one message per event, in the newsroom's main language, with the headline, the details and a button to open the story, whoever the notification is for. Ticking a kind for the channel changes nothing for the people who get it in the admin. The webhook address is stored encrypted: anyone who has it can post to the channel.
