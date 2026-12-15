# Writing and publishing stories

**Articole** in the admin sidebar lists the stories you may work on. Writers (reporters, photographers, contributors) see their own; editors with *Modifică articolele oricui* see everyone's and can tick *Doar ale mele*.

## The editor

- **Headline**, with a counter that turns red past 90 characters, and a **standfirst**: one or two sentences on what happened and why it matters.
- **Key points** (optional): three to five short sentences, one per line, shown in a box at the top of the story for readers in a hurry. Everyone sees them, members-only stories included, like the standfirst.
- **The text.** Write as in any editor. The toolbar has bold, italic, links, section headings, lists and quotes; **Adaugă un bloc**, or typing **/** at the start of an empty line, adds an image, a gallery, external content (a video, a post, a map), a pull quote, a fact box, a table or a divider.
- Images come from the media library; each keeps its caption and credit, and you can write a caption just for this story.
- External content (YouTube, Vimeo, X, Facebook, Instagram, TikTok, Spotify, SoundCloud, Datawrapper, Flourish, maps) loads on the site only when the reader presses *Încarcă*, so nothing reaches those services before that.
- Text pasted with cedilla letters (ş ţ) gets the correct comma-below letters (ș ț).

The side panel holds the story's choices: **genre** (news, opinion, analysis, interview, explainer, review, recipe, obituary, sponsored content, press release; some genres add their own fields, such as the sponsor or the review's rating), **category**, **authors** in byline order, **tags** (type them, separated by commas; new tags are created), **topics and series**, the **lead image** and **Members only**. The SEO tab has the address, the search title and description, the subheadline, the social texts and up to three [IPTC Media Topics](categories-and-tags.md#iptc-media-topics); when the newsroom has switched on AI suggestions, it also proposes search titles, descriptions and standfirsts to pick from (see [AI features](ai.md)).

## Publishing

- **Publică acum** publishes the story at its address; **Programează** publishes it at the date and time you choose. Publishing needs *Publică orice articol* (editors-in-chief, desk editors) or, for your own story, *Publică propriile articole*.
- Embargoed images used in the story are released with it.
- **Retrage articolul** takes a published story down: its address answers *gone*, so search engines drop it. A scheduled story can be cancelled the same way; it becomes a draft again.
- Changing the address of a published story keeps the old one working: it sends readers to the new one.

## Corrections and updates

After publication, a change readers should know about is a **correction** (an error fixed), a **clarification** (missing context added) or an **update** (new information). Add it under *Corecturi și actualizări*: the note appears on the story with its date and on the corrections page, and the story's "updated" date moves. Typos are fixed directly; the change stays in the history.

## History and editions

Every save keeps a version. **Istoric** lists them with who saved and when; *Revino la această versiune* brings an earlier one back, and the history keeps the text in between.

With several language editions, *Începe varianta EN* creates the story's English version as a draft with the text to translate. Once both are published, each links to the other for search engines (hreflang). With the AI **Translation** feature on, *Translate into EN with AI* creates the same draft already translated, with your glossary; read it against the original before you publish (see [AI › Translation](ai.md#translation)).

## Authors and pages

**Autori** holds the bylines: staff with an account, contributors or agencies, each with a page at `/autor/{name}` (bio, expertise, contact and profiles). **Pagini** holds the standing pages. A page with a role (about, contact, masthead, ethics policy, corrections policy, ownership and funding, accessibility statement…) is linked from the site's footer.

## Versions and what changed

Every save is kept as a version (**History** tab). **See the changes** opens what that save changed: removed words struck through, added words underlined, with edited paragraphs compared word by word. Switch between *The version before* and *The current version* to compare it with what came before or with the story as it is now. Other changes (address, section, lead image, bylines, search and social texts) are listed beside the text. **Restore this version** brings it back; the version you replace stays in the history.

## Embargo and taking down on time

A scheduled story is invisible until its time: it is not on the site, in search, in feeds, in the sitemaps or in the Markdown versions, and its address does not exist yet. For stories under a source's embargo (a report, a court decision), switch on **Embargo** before pressing **Schedule**: the story shows as *Embargo until …* on the planning board, and the editor warns you if any of its images is already public (an image uploaded as *embargoed* in the media library stays private until the story is released). At the scheduled time the scheduled task *Publish scheduled stories* releases the story and its images.

**Take down automatically at** removes a published story at a set time, for example a notice with an end date. The address then answers *gone* (410), and search engines are told.


## Taking a story down for a legal reason

For a court order, a defamation or copyright claim, or a privacy request you must honour, people with *Take stories down for legal reasons* (the editor-in-chief by default) have **Take down for a legal reason…** in the editor's publishing tab. It asks for the reason, an optional reference (a case number, the date of a letter) and a note for the archive, and whether the story's address should say that it was removed for legal reasons.

- The story leaves the site at once: its address answers *gone* (410), with the short notice *We removed this story on … for legal reasons* when you chose it, and nothing about the story itself. It leaves search, the feeds and the sitemaps as any taken-down story does.
- A frozen copy of what readers saw (texts, authors, dates, address) goes to **Stories → Legal archive**, with the reason, the reference, the note and who took it down. It cannot be changed or deleted from the admin.
- The story is locked: nobody can edit, correct, publish or delete it, until someone with the same right **lifts the takedown** in the archive, with a note on why. The story then stays off the site but can be edited and published again; the takedown and its copy stay in the archive.

For an ordinary mistake, add a correction instead: a takedown is for when the law, not the newsroom, decides. Images are not removed with the story; if a request covers a photo too, remove it from the media library.

## Listen to this story

With a **Text to speech** service on (**Settings → Integrations › Text to speech**: OpenAI, Google Gemini, Mistral, ElevenLabs or OpenRouter, with the newsroom's own key, and an optional model and voice), every story gets a spoken version once it is published: the headline, the standfirst and the text, read by an AI voice. Readers find a **Listen to this story** player under the byline, labelled *AI voice*; the MP3 file also says so in its tags (AI Act, Article 50).

- The audio is made in the background a minute or two after publishing, and made again after every change to the text, a correction or an update. Until the new audio is ready, the player is hidden: it never reads an older text.
- Members-only stories keep their audio for members: the player and the file follow the same access rules as the text.
- Running live coverage is not narrated, and stories over about 5,000 words are refused (the cost grows with every character; providers charge by the character).
- The **Publish** tab of the editor shows whether the story has audio, or why not.

The **Demo** service makes a second of silence per passage, for trying the player out. Switching the service off stops new audio; audio already made keeps playing.
