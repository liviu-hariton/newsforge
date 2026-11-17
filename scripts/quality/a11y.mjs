// Accessibility check (PLAN › EAA, DESIGN.md §12): axe-core with the WCAG 2.1
// A and AA rules on the public page types and the admin sign-in, at
// desktop and phone width. Any violation fails `composer check`.
// Runs in the Chrome installed on the machine (no browser download).
import AxeBuilder from '@axe-core/playwright';
import { chromium } from 'playwright';
import { baseUrl, pages } from './pages.mjs';

const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'];
// Light and dark themes both: the colour tokens differ, so contrast is checked in each.
const VIEWPORTS = {
    desktop: { viewport: { width: 1280, height: 900 }, colorScheme: 'light' },
    phone: { viewport: { width: 390, height: 844 }, colorScheme: 'light' },
    'desktop, dark': { viewport: { width: 1280, height: 900 }, colorScheme: 'dark' },
};

const base = baseUrl();
const browser = await chromium.launch({ channel: 'chrome' }).catch(() => chromium.launch());
let failures = 0;

try {
    for (const page of await pages(base)) {
        for (const [label, { viewport, colorScheme }] of Object.entries(VIEWPORTS)) {
            const context = await browser.newContext({ viewport, colorScheme, ignoreHTTPSErrors: true, locale: 'ro-RO' });
            const tab = await context.newPage();
            const response = await tab.goto(page.url, { waitUntil: 'networkidle' });

            if (!response || response.status() >= 400) {
                console.log(`✗ ${page.name} (${label}): ${page.url} answered ${response?.status() ?? 'nothing'}`);
                failures++;
                await context.close();
                continue;
            }

            const { violations } = await new AxeBuilder({ page: tab }).withTags(TAGS).analyze();

            if (violations.length === 0) {
                console.log(`✓ ${page.name} (${label})`);
            } else {
                failures += violations.length;
                console.log(`✗ ${page.name} (${label}): ${page.url}`);

                for (const violation of violations) {
                    console.log(`    ${violation.impact ?? ''} ${violation.id}: ${violation.help} (${violation.nodes.length}×)`);

                    for (const node of violation.nodes.slice(0, 3)) {
                        console.log(`      ${node.target.join(' ')}`);
                    }
                }
            }

            await context.close();
        }
    }
} finally {
    await browser.close();
}

if (failures > 0) {
    console.log(`\n${failures} accessibility problem(s).`);
    process.exit(1);
}

console.log('\nNo WCAG 2.1 AA violations found.');
