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

/** @returns {Promise<Array<{name: string, url: string}>>} */
export async function pages(base, { admin = true } = {}) {
    const home = await fetch(`${base}/`).catch(() => null);

    if (home === null || !home.ok) {
        throw new Error(`No homepage at ${base}/: is the site running there?`);
    }

    const list = [{ name: 'home', url: `${base}/` }];

    if (admin) {
        list.push({ name: 'admin sign-in', url: `${base}/admin/login` });
    }

    return list;
}
