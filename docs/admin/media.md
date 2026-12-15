# Media library

**Media** in the admin sidebar holds every image the newsroom uses. Uploading and browsing need *Încarcă și folosește imagini din bibliotecă* (reporters, photographers, contributors and editors by default). You can change and delete your own uploads; changing or deleting anyone's needs *Modifică și șterge orice imagine* (editors-in-chief, desk editors, photographers).

## Uploading

Choose up to 20 files at once: JPG, PNG, WebP, AVIF or GIF, up to 40 MB each and at least 200 px on each side. The title, caption, credit (or byline), copyright, source and keywords the photographer or agency wrote into the file (IPTC) are filled in for you.

Tick **Sub embargo** for images that must stay secret until a story is published: they go to private storage, have no public address, and are released together with the story. Staff still see them in the admin.

## Editing an image

- **Alternative text**: what the image shows, for readers who cannot see it. One per language edition. With the *Alt text* AI feature on, **Propune text alternativ** proposes it from the picture (see [AI features](ai.md#editing-aids)).
- **Caption**, **credit**, **rights** and **source**, as shown under the image on the site.
- **Licence ends on**: images whose licence has ended are flagged in the library; the filter *Licence ending within 30 days* lists those to replace soon.
- **Generated or substantially altered with AI**: the site labels such images (EU AI Act, Article 50).
- **Focal point**: click the image where the subject is. Every crop keeps it in frame: 16:9 for leads and heroes, 3:2 for cards, 1:1 for avatars and 4:5 for portrait galleries. The previews show each crop as you click; the sizes are cut again in the background when you save.

**Where it appears** lists the stories and pages using the image. An image still in use cannot be deleted.

## Sizes and formats

The file you upload is never published. It stays in private storage because it can carry the camera's EXIF data, GPS position included, which could reveal where a photographer or a source was. Readers only ever get the sizes, re-encoded without that metadata.


Each crop is made in a few widths (for example 640, 1024 and 1600 px for 16:9) as AVIF and WebP, never wider than the original. Pages pick the right size for the reader's screen, so a phone downloads a small file.

## Content Credentials (C2PA)

Some cameras (Leica, Sony, Nikon and others), editing tools (Photoshop, Lightroom) and agencies sign their images with **Content Credentials**: a C2PA manifest inside the file that records where the image came from and what was done to it.

When you upload such an image, Newsforge:

- keeps the original exactly as it was uploaded, manifest included, on the private disk;
- shows what the manifest says on the image's page, under **Content Credentials**: who signed it, the tool that made it and the recorded steps (created, cropped, colours adjusted…);
- marks the image as **AI-generated** when the manifest says generative AI made or changed it. You can switch the mark off if you know better.

Newsforge does not check the signature itself. To check it, use **Download the original** on the image's page and open the file at [contentcredentials.org/verify](https://contentcredentials.org/verify).

The sizes on the site are new files cut from the original, without the manifest: a manifest describes one exact file, so it would no longer match a resized copy. Signing the published sizes with the newsroom's own certificate is planned for a later release.
