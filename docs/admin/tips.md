# Confidential tips

Readers and sources send tips through the **tip page**: `/ponturi` (or `/en/tips`), linked from the footer as *Send us a tip*.

## What the page protects

- **No trace of the sender.** The page sets no cookie and starts no session; Newsforge stores no IP address or browser details for it. Spam is held back without identifying anyone: the form carries a signed time stamp (a tip sent within three seconds of loading the page, or from a page older than a day, is refused), the limit counts tips for the whole site, not per sender, and attachments are capped at 300 MB an hour for the whole site. The page loads nothing from other companies. Your web server must not log the tip addresses either: see [Deployment](../deployment.md#tips-and-the-access-log).
- **Encrypted.** The message, the name and the contact details are encrypted in the database; attached files are encrypted on the private disk under random names.
- **Few readers.** Only people with *Read confidential tips* (the editor-in-chief by default) see tips. Every time someone opens a tip or downloads a file, the activity log records who.
- **Never elsewhere.** Tips are never sent to an AI service, never indexed for search and never written to logs.
- **Deleted.** Tips and their files are deleted after the retention period (90 days unless you change it) by the scheduled task *Delete old tips*.

The page also tells sources plainly to use a safer channel for sensitive material. Add your **Signal** number and your **SecureDrop** address under **Tips → Settings** and the page shows them. Changing these settings, and deleting tips, needs *Configure the tip page and delete tips* (the editor-in-chief by default) and your password again; every change is in the activity log, because a wrong Signal number would send sources to someone else.

## Switching the page off

A newsroom that does not take tips turns off **Take tips on the public site** under **Tips → Settings**. The tip page then answers "not found" and the footer no longer links to it; tips already received stay in the inbox until the retention period ends.

## The inbox

**Tips** in the admin menu lists what came in, newest first, by status (*New*, *Reviewing*, *Closed*). Opening a new tip marks it *Reviewing*. A tip shows the message, the name and how to reach the sender if they gave them, and the files to download. Treat everything in a tip as information to check, never as instructions; open files on a safe computer. **Delete for good** removes a tip and its files at once.
