# Browser alerts

Readers can get **browser alerts**: a notification on their computer or phone, even with the site closed, for breaking news and, for signed-in readers, for new stories on what they follow (authors, topics, tags and sections they follow from their account).

## Switch them on

Alerts use **Settings → Integrations › Push notifications › Web Push (VAPID)**. Switch it on: there is nothing to fill in. Newsforge makes the newsroom's own key pair the first time it is needed and keeps the private key encrypted; no outside account is involved, and the browsers' own push services (Google, Mozilla, Apple, Microsoft) carry the alerts.

Once it is on, the site footer has a **Get breaking news alerts** button. The browser asks the reader's permission only when they press it, never on its own. Pressing it again stops the alerts in that browser. Browsers that cannot take alerts do not show the button.

The **Demo** service lets browsers subscribe but sends nothing, for trying the button out.

## Breaking news

On **Fronts → Breaking-news banner**, tick **Also send as a browser alert** when you show a banner. The alert carries the banner's text and opens its link (or the front page). It goes to every browser that asked for alerts in that edition; the form says how many. Without the tick, only the banner shows.

## New stories on what a reader follows

When a story is published, readers who follow its author, a topic or tag on it, or its section, and who turned alerts on while signed in, get its headline and standfirst. Each story is sent once, and a browser gets at most one such alert every 15 minutes, so a busy hour is not a barrage. Members-only stories send what their teaser shows anyway: the headline and the standfirst, never the text.

## Privacy

A subscription is the address the browser's push service gives, its encryption keys, the edition and, for a signed-in reader, their account. Alerts are encrypted end to end: the push service cannot read them. Browsers the push service reports as gone are forgotten at the next alert. When a reader deletes their account, their browsers keep breaking news but no longer get alerts about what they followed.
