# Reader photos

Readers who have an account can send the newsroom photos and video from **Send us photos** (`/trimite-foto`, or `/send-photos`; linked in the site footer and under *My account → My photos*). Nothing they send is public: files stay on the private disk until an editor adds a photo to the media library.

## What a reader sends

Up to five files at once, 60 MB in all: JPEG, PNG or WebP photos, MP4, MOV or WebM video. With them: what the picture shows, what happened, and optionally where and when. The reader also says:

- whether people can be recognised, and if so whether they agreed to be shown;
- how to be credited: with their name (*Photo: Mara Ionescu / reader*) or as *a reader*;
- that they took the pictures or have the right to send them, and that they allow the newsroom to use them.

The rights text readers agree to: they keep the copyright; the newsroom may, free of charge and not exclusively, publish the pictures with its stories, in its newsletters and on its social accounts, crop and shorten them, and keep them in its archive; the reader is credited as they chose, and can ask the newsroom not to use them until they are published. Each submission records when the reader agreed and which version of the text it was.

## Reviewing

**Reader photos** in the menu (*Review photos and video sent by readers*: editor-in-chief, desk editors and photographers by default) lists what came in, newest first, filtered by *New*, *Taken*, *Declined* or *All*. A submission's page shows each file, what the file says about itself (camera, when it was taken, the software that last saved it, whether it carries a location) to help verify it, the reader's description, name and e-mail address, the credit and what they said about recognisable people.

- **Add to the media library** copies a photo into the library with the reader's credit and description; it can then go in any story like other photos. The submission counts as taken. Video is watched here and, if used, uploaded the usual way.
- **Decision** sets the state and an optional note the reader sees under *My photos*.
- **Delete the submission** removes it and its files; copies already in the media library stay there.

Check recognisable people before publishing: a reader who says *Yes, and I did not ask them* is flagged on the page.

## Switching it off, and what is kept

*Where readers can send photos* on the same page switches the form off. It is also off while reader accounts are off.

Submissions not taken (new or declined) are deleted with their files after 180 days by the scheduled task *Delete old reader photos not taken*. A reader who deletes their account takes their submissions with them.

The upload limit needs PHP's `upload_max_filesize` and `post_max_size` at 64M or more, and the web server's request limit the same (the podcast upload needs this too).
