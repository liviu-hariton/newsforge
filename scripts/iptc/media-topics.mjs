// Builds app/Modules/Taxonomy/Vocabulary/media-topics.json from the IPTC Media Topics
// vocabulary (CC BY 4.0, https://iptc.org/standards/media-topics/) and the Romanian
// labels kept next to this script. Run: node scripts/iptc/media-topics.mjs
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const root = join(here, '..', '..');
const source = process.argv[2]
    ? JSON.parse(readFileSync(process.argv[2], 'utf8'))
    : await (await fetch('https://cv.iptc.org/newscodes/mediatopic?lang=en-GB&format=json')).json();
const romanian = JSON.parse(readFileSync(join(here, 'media-topics.ro.json'), 'utf8'));
const code = (uri) => uri.replace(/^.*[/:]/, '');
const concepts = new Map(source.conceptSet.filter((c) => !c.retired).map((c) => [code(c.qcode), c]));
const topics = [];

const walk = (id, parent, depth) => {
    const concept = concepts.get(id);

    if (!concept) {
        return;
    }

    const labels = { en: concept.prefLabel['en-GB'] };

    if (romanian[id]) {
        labels.ro = romanian[id];
    }

    topics.push({ code: id, parent, depth, labels });
    (concept.narrower ?? []).map(code).forEach((child) => walk(child, id, depth + 1));
};

source.hasTopConcept.map(code).forEach((id) => walk(id, null, 0));

writeFileSync(join(root, 'app/Modules/Taxonomy/Vocabulary/media-topics.json'), JSON.stringify({
    source: 'IPTC Media Topics, https://iptc.org/standards/media-topics/',
    licence: 'CC BY 4.0, IPTC (International Press Telecommunications Council); Romanian labels by the Newsforge project',
    released: source.dateReleased,
    topics,
}) + '\n');
console.log(`${topics.length} topics`);
