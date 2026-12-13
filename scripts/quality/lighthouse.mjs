// Core Web Vitals budget (PLAN › Core Web Vitals): Lighthouse's mobile
// profile (mid-range phone, throttled network) on the public site's key page
// types. Lab data, so INP is judged by Total Blocking Time. Measures the
// built assets: stop the Vite dev server (`npm run dev`) first.
import { existsSync } from 'node:fs';
import { createServer } from 'node:http';
import { gzipSync } from 'node:zlib';
import * as chromeLauncher from 'chrome-launcher';
import lighthouse from 'lighthouse';
import { baseUrl, pages } from './pages.mjs';

const BUDGET = {
    'largest-contentful-paint': 2500, // ms
    'cumulative-layout-shift': 0.1,
    'total-blocking-time': 200, // ms, the lab stand-in for INP
};
const SCORES = { performance: 0.9, accessibility: 0.95, 'best-practices': 0.9, seo: 0.95 };
// Search is noindex by design, so it would fail the SEO score; the other types are measured.
const KEY = ['home', 'article', 'section', 'author'];
// Lab runs vary by a tenth of a second or so: each page is measured three times and judged on the median run.
const RUNS = Number(process.env.LIGHTHOUSE_RUNS ?? 3);

if (existsSync(new URL('../../public/hot', import.meta.url)) && !process.env.QUALITY_ALLOW_DEV) {
    console.log('The Vite dev server is running (public/hot): stop `npm run dev` and run `npm run build`, so Lighthouse measures what readers get.');
    process.exit(1);
}

let base = baseUrl();

// QUALITY_COMPRESS=1: gzip text in front of a server that does not (`php artisan serve`),
// as the production nginx does, so the budget judges what readers download.
let proxy = null;

if (process.env.QUALITY_COMPRESS) {
    const origin = base;
    proxy = createServer(async (request, response) => {
        const upstream = await fetch(origin + request.url, { headers: { accept: request.headers.accept ?? '*/*' }, redirect: 'manual' });
        const type = upstream.headers.get('content-type') ?? '';
        let body = Buffer.from(await upstream.arrayBuffer());

        // The app writes absolute URLs for the host it was asked for (the origin):
        // point them back at this proxy, or the CSS, JS and fonts would skip the compression.
        if (/text|javascript|json|xml|svg/.test(type)) {
            body = Buffer.from(body.toString('utf8').replaceAll(origin, `http://${request.headers.host}`));
        }

        const headers = Object.fromEntries([...upstream.headers].filter(([name]) => !['content-encoding', 'content-length', 'transfer-encoding', 'connection'].includes(name)));

        if (/text|javascript|json|xml|svg/.test(type) && body.length > 1024) {
            response.writeHead(upstream.status, { ...headers, 'content-encoding': 'gzip', vary: 'Accept-Encoding' });
            response.end(gzipSync(body));
        } else {
            response.writeHead(upstream.status, headers);
            response.end(body);
        }
    });
    await new Promise((resolve) => proxy.listen(0, '127.0.0.1', resolve));
    base = `http://127.0.0.1:${proxy.address().port}`;
}

const chrome = await chromeLauncher.launch({ chromeFlags: ['--headless=new', '--ignore-certificate-errors'] });
let failures = 0;

try {
    for (const page of (await pages(base, { admin: false })).filter((candidate) => KEY.includes(candidate.name))) {
        const runs = [];

        for (let run = 0; run < RUNS; run++) {
            runs.push((await lighthouse(page.url, { port: chrome.port, output: 'json', logLevel: 'error', onlyCategories: Object.keys(SCORES) })).lhr);
        }

        // The median run by LCP, the metric with the most spread.
        runs.sort((a, b) => a.audits['largest-contentful-paint'].numericValue - b.audits['largest-contentful-paint'].numericValue);
        const { audits, categories } = runs[Math.floor(runs.length / 2)];
        const problems = [];

        for (const [audit, limit] of Object.entries(BUDGET)) {
            const value = audits[audit]?.numericValue;

            if (value === undefined || value > limit) {
                problems.push(`${audit} ${value === undefined ? 'missing' : Math.round(value * 1000) / 1000} > ${limit}`);
            }
        }

        for (const [category, minimum] of Object.entries(SCORES)) {
            const score = categories[category]?.score ?? 0;

            if (score < minimum) {
                problems.push(`${category} ${Math.round(score * 100)} < ${minimum * 100}`);
            }
        }

        const summary = `LCP ${Math.round(audits['largest-contentful-paint'].numericValue)} ms · CLS ${audits['cumulative-layout-shift'].numericValue.toFixed(3)} · TBT ${Math.round(audits['total-blocking-time'].numericValue)} ms · `
            + Object.keys(SCORES).map((category) => `${category} ${Math.round((categories[category]?.score ?? 0) * 100)}`).join(' · ');

        if (problems.length === 0) {
            console.log(`✓ ${page.name}: ${summary}`);
        } else {
            failures += problems.length;
            console.log(`✗ ${page.name}: ${summary}\n    ${problems.join('\n    ')}`);
        }
    }
} finally {
    await chrome.kill();
    proxy?.close();
}

if (failures > 0) {
    console.log(`\n${failures} budget(s) missed.`);
    process.exit(1);
}

console.log('\nEvery page is within the Core Web Vitals budget.');
