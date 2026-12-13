# The newsroom's name, logos, time zone and languages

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

## Time zone

Publication times, schedules, the planning board and dates on the site use the newsroom's time zone, set in the install wizard. Times are stored with their zone, so a new time zone changes how they read, never when they happen: a story scheduled for 09:00 Bucharest time still publishes at that moment. An install from before 1.0 keeps `APP_TIMEZONE` from `.env` until the field is saved.

## E-mail sender

The address and name the newsroom's e-mails come from. Use an address on the newsroom's own domain with SPF and DKIM set up, or messages land in spam. Empty fields keep `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` from `.env`. The mail server itself (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`) is set in `.env` only.

## Languages

**Settings → Languages** switches language editions on and off. The main edition, at the bare address, is chosen in the install wizard and cannot change. Switching an edition off hides its pages from readers; its stories, menus and sections stay and come back when you switch it on again.

Editions are the languages readers see. The admin's own language is each person's choice, in [Account and security](account-security.md#the-admins-language).
