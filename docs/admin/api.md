# The API and webhooks

**Setări → API și webhook-uri** (Settings → API and webhooks, *Manage API keys and webhooks*, held by no role by default: the owner gives it to whoever looks after apps and partners) is where the newsroom lets its own apps and its partners read the site through the REST API, send drafts and images in, and be told when a story is published.

## Keys

A key is made by a person and acts as that person: it can never do more than they may, and it stops working the moment they lose *Manage API keys and webhooks* (the list then marks it *Inactivă*). When someone leaves, their keys go silent with them; make new ones under your own name.

**Cheie nouă** (New key) asks for:

- a **name** that says who uses it (*Aplicația mobilă*, *Preluare Agerpres*);
- when it **expires**: in 30 days, 90 days, a year, or never;
- **what it may do**, per resource: *read* (articles, sections, tags, topics, authors, pages, listings, images) and *write* (articles, images).
- **The full text of members-only articles** is a separate right. Without it, a members-only story comes through the API exactly as on the site: its first paragraphs, `"full_text": false`. Give it only to your own app, or to a partner you license the text to.

The key is shown **once**, right after it is made: copy it then. Newsforge keeps only a fingerprint of it, so a lost key cannot be shown again. Delete it and make a new one. Deleting (*Revocă*) takes effect at once.

## What the API does

The address is `https://your-site/api/v1`, and every request carries the key as a bearer token:

```sh
curl -H "Authorization: Bearer 12|nfk_…" https://your-site/api/v1/articles?category=4&per_page=10
```

| Resource | Read | Write |
|---|---|---|
| `articles` | live stories, filtered by edition, section (with its subsections), tag, topic, author, genre, published or updated since | creates and changes **drafts** |
| `categories`, `tags`, `topics`, `authors`, `pages` | as the site shows them | — |
| `listings` | live events, classifieds and jobs (never the poster's e-mail or phone) | — |
| `media` | one public image | uploads an image (`multipart/form-data`) |

- **Reading** shows only what is public on the site: no drafts, no scheduled or embargoed stories, no private images.
- **Writing** only ever makes or changes a draft, as the key's owner: the story then goes through the newsroom's workflow like any other. A published story is changed in the newsroom, never through the API (`409 not_a_draft`); a draft someone is editing answers `409 locked`. Story text is sent as HTML (`body_html`) and kept only as far as it maps to the editor's blocks; scripts and styles are dropped. A key whose owner may not write stories gets `403 not_permitted` even with the *write* right.
- Lists come in pages (`page`, `per_page` up to 100, `sort`), with `meta` (total, last page) and `links` (next, previous). An unknown parameter or field is an error (`422`), not ignored.
- Each key may make 600 calls a minute, and each address 300 (`NEWSFORGE_API_PER_MINUTE`, `NEWSFORGE_API_PER_MINUTE_PER_IP`); above that the answer is `429` with `Retry-After`.

Errors are JSON: `{"error": "insufficient_scope", "message": "…"}`, with `invalid_key` or `key_expired` (401), `key_owner_inactive`, `insufficient_scope` or `not_permitted` (403), `not_found` (404) and `not_allowed` (405).

### The reference

The page links the full reference, generated from the API itself, so it always matches the installed version: the **OpenAPI document** (`/api/v1/openapi.json`, for Swagger UI, Redoc or a code generator) and a **Postman collection** (`/api/v1/postman.json`, with the address and a key variable ready to fill). Add `?lang=ro` for the descriptions in Romanian. Both are public: they describe what the API offers, never what is in it.

## Webhooks

A webhook tells another system the moment something happens, instead of it asking every few minutes. **Adaugă un webhook** (Add a webhook) asks for:

- the **address**: a public `https://` address. Addresses inside your network (`localhost`, `10.…`, `192.168.…`) are refused, now and at every delivery;
- a **description**, for you;
- the **events**: `article.published` (also when a scheduled story's time comes), `article.updated` (a published story's details or a logged fix), `article.corrected` (a correction, clarification or update) and `article.unpublished`.

A delivery is a `POST` with a small JSON body: the story's id, edition, address, headline and dates, never its text (the receiver reads that through the API, with a key, so the paywall still holds):

```json
{
  "id": "6f1c…",
  "event": "article.published",
  "created_at": "2026-12-10T07:30:00Z",
  "data": {"id": 812, "locale": "ro", "url": "https://your-site/podul-de-la-agigea-se-inchide", "headline": "Podul de la Agigea se închide o lună", "published_at": "…", "modified_at": "…"}
}
```

### Checking the signature

When the webhook is made, its **signing secret** (`whsec_…`) is shown **once**: copy it into the receiving system. Every delivery carries the headers `Newsforge-Event`, `Newsforge-Delivery` (the same id on a retry, so the receiver can skip one it has already handled) and `Newsforge-Signature: t=1765351800,v1=…`, where `v1` is the HMAC-SHA256, keyed with the secret, of the timestamp, a dot and the raw body. Check it, and refuse a delivery more than five minutes old:

```php
[$t, $v1] = [null, null];
foreach (explode(',', $_SERVER['HTTP_NEWSFORGE_SIGNATURE'] ?? '') as $part) {
    [$k, $v] = array_pad(explode('=', $part, 2), 2, '');
    if ($k === 't') { $t = (int) $v; } elseif ($k === 'v1') { $v1 = $v; }
}
$body = file_get_contents('php://input');
$ok = $t !== null && $v1 !== null && abs(time() - $t) <= 300
    && hash_equals(hash_hmac('sha256', $t.'.'.$body, $secret), $v1);
```

**Cheie nouă** on the webhook's page replaces the secret (the old one stops at once).

### Deliveries and failures

The webhook's page lists its last 50 deliveries: event, when, state, the receiver's answer and the attempts. **Trimite un test** sends a `ping`.

- An answer in the 200s counts as delivered. Anything else, or no answer within 10 seconds, is tried again after 1, 5 and 30 minutes, then 2 and 6 hours. Redirects are not followed.
- A delivery that fails every time is marked failed; **Trimite din nou** sends it again.
- After **15 failed deliveries in a row** the webhook is switched off and its page says so. Fix the receiver, then switch it back on: the count starts again.
- Deliveries are kept 30 days (the *Clear old webhook deliveries* task, nightly).
