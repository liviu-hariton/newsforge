# Wire

**Wire** in the menu (*Read the wire and write stories from it*: editor-in-chief, desk editors, copy editors and reporters by default) collects stories from news agencies and partner feeds, for the newsroom to rewrite from. Nothing on the wire is on the site.

## Sources

**Settings → Wire sources** (*Manage wire sources and their keys*, editor-in-chief by default) lists the feeds the wire reads. For each source give:

- **Name**, as the desk knows it (*Agerpres*, *Reuters*, a partner's name).
- **Format**: *RSS or Atom* (with the full text from `content:encoded` when the feed has it), *ninjs* (the IPTC JSON format, versions 1 to 3), *NewsML-G2* (the IPTC XML format agencies use; text items only) or *Demo items* (two fixed stories, to try the desk without a contract).
- **Feed address**, as the agency gave it. Newsforge reads only addresses on the public internet.
- **Authorization header**, only if the agency gave you one (for example `Bearer abc123`). It is stored encrypted and never shown again; leave the field empty to keep it, or tick *Remove the stored key*.
- **Read every**: from 5 minutes to a day.

*Read now* reads a source at once and says how many new items it found. When a source fails, the source list and the wire say why (the feed refused the key, the address could not be reached, the feed is not in the chosen format). The scheduled task *Read the wire* runs every five minutes and reads the sources whose interval has passed.

Newsforge never reads a feed that declares a DOCTYPE or XML entities, and keeps wire copy as plain text: markup, scripts and embedded media are dropped. Wire copy is data to rewrite from; it is never sent to an AI assistant as instructions.

## The wire

The wire shows the newest items first: time, source, headline and summary. Search the headlines, or filter by source and by *New*, *Rewritten*, *Set aside* or *All*.

Open an item to read the full text, the link to the original, the language and the IPTC topics the agency gave it. Then:

- **Write a story from it** starts a draft with the item's headline and summary, with you as the writer (in the item's edition, or the one you choose when the site has several). The wire text stays beside the story in the editor, under *Wire copy from …*, to rewrite from; it is never copied into the story. The item moves to *Rewritten*, and opening it again leads to the same story.
- **Set aside** takes an item off the new list without deleting it; *Put back on the wire* returns it.

Items are kept for 30 days (the scheduled task *Clear the old wire*, at night); items a story was written from stay.

Check what your contract with the agency allows: some allow republishing the text as it is, most allow rewriting with credit. Credit the agency in the story as your style guide asks.
