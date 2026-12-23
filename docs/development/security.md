# Security model

What protects what, and the risks Newsforge accepts on purpose. Read it before you add a route, a remote call, an upload or a page that shows text. Report vulnerabilities as `SECURITY.md` says, never in a public issue.

## Who is who

- **Staff** sign in at `/admin` (Fortify, `web` guard), with two-factor authentication required (`RequireTwoFactor`) and a 12-character minimum password. Sign-in is limited to five attempts a minute per account and IP address, and the two-factor challenge and password confirmation are rate limited too.
- **Readers** have their own guard (`reader`) and their own table: a reader session never opens the admin, and a staff session is never a reader.
- **API keys** are Sanctum tokens that act as the staff member who made them, never as more (see [The REST API](api.md)).

## Permissions

Every admin route carries `can:<permission>`, except a few: the dashboard, the settings index and each person's own notifications are open to every signed-in staff member (and show only what their permissions allow), and the listings queue checks its two permissions in the controller. A new admin route needs one or the other; `php artisan route:list` shows the middleware. Check permissions, never role names. Who may manage whom goes through `RoleGuard`: nobody grants more than they hold, nobody manages someone who holds a permission they lack, and only an owner manages an owner.

Horizon (`/horizon`) sits behind sign-in, two-factor authentication and `system.view`. The component kit (`/admin/kit`) exists only in `local` and `testing`.

## Text that is not ours

- **Blade escapes.** `{!! !!}` is only for HTML Newsforge built itself: story bodies (through `Content\Body\Renderer`, which keeps only the allow-listed nodes and marks of `Document::normalise()` and links that start with `http(s)://`, `mailto:`, `/` or `#`), escaped text with line breaks (`nl2br(e(...))`), and ad server tags built from a validated ad unit.
- **Embeds** load only after the reader clicks, and only from the providers in `Document::EMBED_HOSTS`, over https.
- **Scripts** never put request data into `innerHTML`; the two places that insert HTML (staff alerts, live posts) insert what the server rendered.
- **AI** gets stored text inside `<data>` blocks with `</data>` escaped, under rules that say it is material, not instructions (see [AI features](ai.md)).

## Requests Newsforge makes

Anything that fetches an address someone typed or imported goes through `Platform\Contracts\PublicWeb`:

- http and https only; each hop's host is resolved and the connection pinned to the checked address (no DNS rebinding); at most three redirects, each checked again; size and time limits.
- Only globally routable addresses (`PublicAddress::isPublic()`): no private, loopback, link-local, reserved or benchmark range, no shared address space (`100.64.0.0/10`, where Tailscale and other VPNs put their hosts), and no IPv6 form that carries an IPv4 address (`::/96`, `::ffff:0:0/96`, NAT64).

Drivers call their provider's own host, set in config or by an administrator. One exception is deliberate: the **OpenAI-compatible** AI provider may point at a host on the newsroom's own network, because a self-hosted model is the point of it. Only someone who may change the integrations can set it, and it must be an http(s) address.

## Requests Newsforge receives

- **CSRF** protects every `web` route; there are no exceptions. Incoming webhooks (`/webhooks/{family}/{driver}`) are outside the `web` group, stored as they arrived, verified by the driver (an HMAC compared in constant time, or the payment read back from the provider) and processed once on the queue.
- **Rate limits**: every public form and endpoint that writes has one, either as `throttle:` middleware or in the controller (reader sign-in per address and per account; tips with one limit for the whole site, because no address is ever stored).
- **Redirects** go only to this site's own paths: a `next` or `return` parameter must start with a single `/` and hold no backslash or control character. Ads go to their campaign's http(s) link.

## Files

- People without an account manage a monthly donation or a listing from a link in their e-mails: an HMAC of the record's id and their address with `APP_KEY`. The page is `noindex` and `no-store`; a listing's also sends `Referrer-Policy: no-referrer`. Opening the link changes nothing (mail scanners open links): every action is a POST. Rotating `APP_KEY` ends all such links.
- Uploads are checked by content type and size: images (JPEG, PNG, WebP, AVIF, GIF; no SVG) for media and listings, PDF and office documents for CVs (sent on by e-mail, never stored). Tip files may be anything; they are encrypted on the private disk and only ever downloaded as `application/octet-stream` with `nosniff`.
- The private disks (`local`, `private`) are never served over HTTP: embargoed media, tips and exports stay there until code hands them out.
- A WordPress export with a DOCTYPE or an entity declaration is refused (no XXE).

## Members-only text

Every read of story text goes through `Membership\Contracts\AccessPolicy`: the page, its Markdown copy, the API and the live posts. Feeds, search results and newsletters carry the standfirst only. Broadcasts carry ids, never text.

## Headers and cookies

`Platform\Http\Middleware\SecurityHeaders` sets `nosniff`, `X-Frame-Options: SAMEORIGIN`, `frame-ancestors 'self'`, `base-uri 'self'`, `object-src 'none'`, a referrer policy, a permissions policy and `Cross-Origin-Opener-Policy` on every response, and HSTS on https in production. A header a response sets itself wins (the tip form sends no referrer at all). There is no script `Content-Security-Policy` yet: ad servers and Alpine would need nonces first.

Session cookies are `HttpOnly`, `SameSite=Lax` and secure whenever `APP_URL` is https.

## Accepted risks

- **The OpenAI-compatible endpoint** can reach the newsroom's own network (see above).
- **Administrators are trusted** with what their permissions allow: an ad manager's campaign text is escaped, but someone who may change the integrations chooses which hosts Newsforge talks to.
- **No script CSP** (see above).
- **Ad servers and other third-party scripts** load only after consent, but once loaded they run with the page's rights.

## Reviews

| Date | Scope | Fixed |
|---|---|---|
| 10 December 2026 | The whole app before 1.0: routes and permissions, authentication, CSRF, rate limits, redirects, XSS (Blade, body renderer, embeds, scripts), SQL, mass assignment, uploads, outbound requests, webhooks, broadcasts, the paywall, the installer, Horizon, headers and cookies | Outbound requests could reach shared-address-space hosts (`100.64.0.0/10`, e.g. a Tailscale network) and benchmark ranges; a notification link could lead to a look-alike host; Horizon skipped the two-factor requirement; the local disk had signed `/storage` routes; no security headers; session cookies were secure only when configured; the OpenAI-compatible endpoint accepted any scheme; a lone carriage return was not escaped in `.ics` files |
