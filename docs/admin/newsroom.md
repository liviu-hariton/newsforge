# The newsroom's name, tagline and logos

**Settings → Newsroom** holds who publishes the site. Anyone with *Manage settings* can change it.

## Name and tagline

- **Name**: as readers know the newsroom. It ends every page title, heads the feeds and signs every e-mail.
- **Tagline**: one line under the name, shown in the footer, the RSS feeds, `llms.txt` and the site description search engines read. Each language edition has its own field; an edition left empty uses the main edition's tagline.
- **Published with Newsforge**: a small credit in the footer, linked to newsforge.eu. Switch it off whenever you like.

## Publisher

The legal name, public e-mail address, phone, address, founding year and profiles elsewhere (one `https://` address per line: social accounts, Wikipedia, the code repository). They appear on the ownership page required by the European Media Freedom Act (Art. 6) and in the `Organization` markup; empty fields are left out. The public e-mail address is also the contact in `/.well-known/security.txt` unless `SECURITY_CONTACT` is set in `.env`.

## Logos

The header shows the logo 40 pixels high in place of the name. Upload PNG, JPEG or WebP, up to 1 MB; a wide image with a transparent background works best. If the logo has dark lettering, add a second one with light lettering for readers who use the dark theme; without it the same logo is used in both.

SVG files are not accepted from the admin: an SVG can carry scripts that would run on the site's own address. A replaced or removed logo is deleted from storage, and each new upload gets a new file name so no browser keeps showing the old one.
