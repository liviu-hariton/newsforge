// npm audit for `composer check`: fails on any advisory of moderate severity or
// worse, except those in npm-audit-allow.json, each with a reason and an expiry.
// An expired entry counts again, so an allowance is never forgotten.
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const LEVELS = ['info', 'low', 'moderate', 'high', 'critical'];
const minimum = LEVELS.indexOf('moderate');
const today = new Date().toISOString().slice(0, 10);
const allowed = JSON.parse(readFileSync(new URL('./npm-audit-allow.json', import.meta.url), 'utf8'));

let report;
try {
    report = execFileSync('npm', ['audit', '--json'], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] });
} catch (error) {
    // npm audit exits non-zero when it finds anything; its JSON is still on stdout.
    report = error.stdout;
}

const { vulnerabilities = {} } = JSON.parse(report || '{}');
const advisories = new Map();
for (const vulnerability of Object.values(vulnerabilities)) {
    for (const via of vulnerability.via) {
        if (typeof via === 'object' && LEVELS.indexOf(via.severity) >= minimum) {
            const id = via.url?.split('/').pop() ?? String(via.source);
            advisories.set(id, { id, package: via.name, severity: via.severity, title: via.title });
        }
    }
}

const failures = [];
for (const advisory of advisories.values()) {
    const entry = allowed.find((item) => item.advisory === advisory.id);
    if (entry && entry.until >= today) {
        console.log(`allowed until ${entry.until}: ${advisory.id} (${advisory.package}, ${advisory.severity})`);
    } else {
        failures.push(`${advisory.id} ${advisory.package} (${advisory.severity}): ${advisory.title}${entry ? ` — allowance expired ${entry.until}` : ''}`);
    }
}

for (const entry of allowed) {
    if (!advisories.has(entry.advisory)) {
        console.log(`no longer reported, remove from npm-audit-allow.json: ${entry.advisory}`);
    }
}

if (failures.length > 0) {
    console.error(`npm audit: ${failures.length} advisory(ies)\n- ${failures.join('\n- ')}`);
    process.exit(1);
}

console.log('npm audit: no advisories outside the allowlist');
