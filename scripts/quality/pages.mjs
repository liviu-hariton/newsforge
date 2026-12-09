// The pages the quality checks visit. Phase 0 has the homepage (a holding page)
// and the admin sign-in; Phase 1 adds the article, category, tag, author, search
// and trust pages, read from the sitemaps so no slug is assumed.
import { readFileSync } from 'node:fs';

/** The site's base URL: QUALITY_URL, or APP_URL read from .env (that one key only). */
export function baseUrl() {
    if (process.env.QUALITY_URL) {
        return process.env.QUALITY_URL.replace(/\/$/, '');
    }

    const match = readFileSync(new URL('../../.env', import.meta.url), 'utf8').match(/^APP_URL=["']?([^"'\s]+)/m);

    if (!match) {
        throw new Error('Set QUALITY_URL or APP_URL in .env to the site to check.');
    }

    return match[1].replace(/\/$/, '');
}

/** The <loc> addresses of a sitemap. */
async function locations(url) {
    const response = await fetch(url).catch(() => null);

    if (response === null || !response.ok) {
        return [];
    }

    return [...(await response.text()).matchAll(/<loc>([^<]+)<\/loc>/g)].map((match) => match[1].replaceAll('&amp;', '&'));
}

/**
 * One page of each public type, read from the sitemaps (an empty newsroom has
 * only the homepage), plus search, corrections and the admin sign-in.
 *
 * @returns {Promise<Array<{name: string, url: string}>>}
 */
export async function pages(base, { admin = true } = {}) {
    const home = await fetch(`${base}/`).catch(() => null);

    if (home === null || !home.ok) {
        throw new Error(`No homepage at ${base}/: is the site running there?`);
    }

    const list = [{ name: 'home', url: `${base}/` }];
    // Sitemaps carry APP_URL; the checks may run against another address (QUALITY_URL).
    const local = (url) => base + new URL(url).pathname;
    const files = await locations(`${base}/sitemap.xml`);
    const first = async (kind, test = () => true) => {
        for (const file of files.filter((candidate) => candidate.includes(`/sitemaps/${kind}-`))) {
            const found = (await locations(local(file))).find(test);

            if (found) {
                return local(found);
            }
        }

        return null;
    };

    const found = {
        article: await first('articles'),
        section: await first('sections', (url) => new URL(url).pathname.split('/').filter(Boolean).length === 1),
        author: await first('pages', (url) => /\/(autor|author)\//.test(url)),
        page: await first('pages', (url) => !/\/(autor|author)\//.test(url)),
    };

    for (const [name, url] of Object.entries(found)) {
        if (url) {
            list.push({ name, url });
        }
    }

    if (found.article) {
        list.push(
            { name: 'search', url: `${base}/cautare?q=apa` },
            { name: 'corrections', url: `${base}/corecturi` },
            { name: 'reader sign-in', url: `${base}/cont/intrare` },
            { name: 'reader sign-up', url: `${base}/cont/inregistrare` },
            { name: 'newsletters', url: `${base}/newslettere` },
            { name: 'membership plans', url: `${base}/abonare` },
        );
    }

    // The demo newsroom's members-only story, for the paywall (only where the demo is installed).
    const premium = `${base}/bugetul-rectificat-unde-se-duc-banii-si-cine-pierde`;

    if ((await fetch(premium).catch(() => null))?.ok) {
        list.push({ name: 'members-only story', url: premium });
    }

    // The donation page, where the newsroom switched it on.
    if ((await fetch(`${base}/donatii`).catch(() => null))?.ok) {
        list.push({ name: 'donate', url: `${base}/donatii` });
    }

    // Listings: each section the newsroom shows, the events calendar, and one listing of each kind.
    for (const [name, path, detail] of [['events', '/evenimente', 'event'], ['classifieds', '/anunturi', 'classified'], ['jobs', '/joburi', 'job']]) {
        if (!(await fetch(`${base}${path}`).catch(() => null))?.ok) {
            continue;
        }

        list.push({ name, url: `${base}${path}` });

        if (detail === 'event') {
            list.push({ name: 'events calendar', url: `${base}${path}?month=${new Date().toISOString().slice(0, 7)}` });
        }

        const one = await first('listings', (url) => new URL(url).pathname.startsWith(`${path}/`));

        if (one) {
            list.push({ name: detail, url: one });
        }
    }

    const english = await fetch(`${base}/en`).catch(() => null);

    if (english?.ok) {
        list.push({ name: 'home (en)', url: `${base}/en` });
    }

    if (admin) {
        list.push({ name: 'admin sign-in', url: `${base}/admin/login` });
    }

    return list;
}
