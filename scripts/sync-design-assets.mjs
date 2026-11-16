// Copies design assets from their sources into the app, cleaned for shipping:
//   - icons listed in resources/icons/manifest.json → resources/icons/{tabler,nf}/<name>.svg
//     (inner drawing only: no wrapper attributes, no bounding-box path, no metadata)
//   - the symbol (light and dark) and the favicon → public/newsforge/, with the
//     embedded C2PA metadata stripped (the originals in _docs/design keep it)
//   - PNG favicons, the apple-touch icon and the web-app icons, rendered from the
//     symbol in the local Chrome (playwright), plus favicon.ico from the hinted 16 px mark
// Run with `npm run assets`. The output is committed, so production needs no Node.
import { mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const design = join(root, '_docs/design');
const manifest = JSON.parse(readFileSync(join(root, 'resources/icons/manifest.json'), 'utf8'));

const stripMetadata = (svg) =>
    svg
        .replace(/<metadata>[\s\S]*?<\/metadata>/g, '')
        .replace(/\s+xmlns:c2pa="[^"]*"/g, '')
        .trim();

const innerDrawing = (svg) => {
    const body = stripMetadata(svg).match(/<svg[^>]*>([\s\S]*)<\/svg>/)?.[1];
    if (body === undefined) {
        throw new Error('Not an SVG file');
    }

    return body
        .replace(/<title>[\s\S]*?<\/title>/g, '')
        .replace(/<path stroke="none" d="M0 0h24v24H0z" fill="none"\s*\/>/g, '')
        .replace(/\s*\n\s*/g, '')
        .trim();
};

const writeIcons = (set, names, source) => {
    const target = join(root, 'resources/icons', set);
    rmSync(target, { recursive: true, force: true });
    mkdirSync(target, { recursive: true });

    for (const name of names) {
        writeFileSync(join(target, `${name}.svg`), `${innerDrawing(readFileSync(source(name), 'utf8'))}\n`);
    }

    console.log(`${names.length} ${set} icons → resources/icons/${set}`);
};

writeIcons('tabler', manifest.tabler, (name) => join(root, 'node_modules/@tabler/icons/icons/outline', `${name}.svg`));
writeIcons('nf', manifest.nf, (name) => join(design, 'icons', `${name}.svg`));

const brand = join(root, 'public/newsforge');
mkdirSync(brand, { recursive: true });

for (const file of ['newsforge-symbol.svg', 'newsforge-symbol-dark.svg', 'favicon.svg']) {
    writeFileSync(join(brand, file), `${stripMetadata(readFileSync(join(design, 'brand', file), 'utf8'))}\n`);
}

// Raster icons, drawn by Chrome from the clean SVGs.
const browser = await chromium.launch({ channel: 'chrome' });
const page = await browser.newPage();
const render = async (svgFile, size, padding = 0, background = 'transparent') => {
    const svg = readFileSync(join(brand, svgFile), 'utf8');
    const inner = size - padding * 2;
    await page.setViewportSize({ width: size, height: size });
    await page.setContent(
        `<html><body style="margin:0;background:${background}"><div style="width:${size}px;height:${size}px;display:grid;place-items:center">` +
            svg.replace('<svg ', `<svg style="width:${inner}px;height:${inner}px;display:block" `) +
            '</div></body></html>',
    );

    return page.screenshot({ omitBackground: background === 'transparent', type: 'png' });
};

const pngs = {
    'favicon-32.png': await render('newsforge-symbol.svg', 32),
    'apple-touch-icon.png': await render('newsforge-symbol.svg', 180, 0, '#15191F'),
    'icon-192.png': await render('newsforge-symbol.svg', 192),
    'icon-512.png': await render('newsforge-symbol.svg', 512),
    // Maskable: the tile inside the 80 % safe zone on the tile's own ink.
    'icon-maskable-512.png': await render('newsforge-symbol.svg', 512, 52, '#15191F'),
};
for (const [file, png] of Object.entries(pngs)) {
    writeFileSync(join(brand, file), png);
}

// favicon.ico with one PNG-encoded 16 px and one 32 px image (ICO allows PNG entries).
const hinted = stripMetadata(readFileSync(join(design, 'brand/favicon-16-hinted.svg'), 'utf8'));
writeFileSync(join(brand, '.favicon-16.svg'), hinted);
const ico16 = await render('.favicon-16.svg', 16);
rmSync(join(brand, '.favicon-16.svg'));
const images = [ico16, pngs['favicon-32.png']];
const header = Buffer.alloc(6 + images.length * 16);
header.writeUInt16LE(0, 0);
header.writeUInt16LE(1, 2);
header.writeUInt16LE(images.length, 4);
let offset = header.length;
images.forEach((png, i) => {
    const size = i === 0 ? 16 : 32;
    const entry = 6 + i * 16;
    header.writeUInt8(size, entry);
    header.writeUInt8(size, entry + 1);
    header.writeUInt16LE(1, entry + 4);
    header.writeUInt16LE(32, entry + 6);
    header.writeUInt32LE(png.length, entry + 8);
    header.writeUInt32LE(offset, entry + 12);
    offset += png.length;
});
writeFileSync(join(brand, 'favicon.ico'), Buffer.concat([header, ...images]));
await browser.close();

writeFileSync(
    join(brand, 'site.webmanifest'),
    `${JSON.stringify(
        {
            name: 'Newsforge',
            short_name: 'Newsforge',
            icons: [
                { src: '/newsforge/icon-192.png', sizes: '192x192', type: 'image/png' },
                { src: '/newsforge/icon-512.png', sizes: '512x512', type: 'image/png' },
                { src: '/newsforge/icon-maskable-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
            ],
            theme_color: '#FAF9F7',
            background_color: '#FAF9F7',
            display: 'standalone',
            start_url: '/admin',
        },
        null,
        4,
    )}\n`,
);

console.log('Symbol, favicons and web-app icons → public/newsforge');
