// Checks the self-hosted web fonts (resources/fonts): every file must carry
// the characters Romanian and the EU's Latin-script languages need, starting
// with comma-below ș ț (U+0218–U+021B) and „ ” « ». Reads the WOFF2 files
// directly (Node's own Brotli), so it needs nothing installed.
// Run by `composer check`; scripts/fonts/subset.sh cuts the files.
import { brotliDecompressSync } from 'node:zlib';
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';

const REQUIRED = 'ăâîșțĂÂÎȘȚ„”“«»–—…€’áéíóöőüűčďěňřšťžůąćęłńśźżõäßàèìòùçñ';
const KNOWN_TAGS = ['cmap', 'head', 'hhea', 'hmtx', 'maxp', 'name', 'OS/2', 'post', 'cvt ', 'fpgm', 'glyf', 'loca', 'prep', 'CFF ', 'VORG', 'EBDT', 'EBLC', 'gasp', 'hdmx', 'kern', 'LTSH', 'PCLT', 'VDMX', 'vhea', 'vmtx', 'BASE', 'GDEF', 'GPOS', 'GSUB', 'EBSC', 'JSTF', 'MATH', 'CBDT', 'CBLC', 'COLR', 'CPAL', 'SVG ', 'sbix', 'acnt', 'avar', 'bdat', 'bloc', 'bsln', 'cvar', 'fdsc', 'feat', 'fmtx', 'fvar', 'gvar', 'hsty', 'just', 'lcar', 'mort', 'morx', 'opbd', 'prop', 'trak', 'Zapf', 'Silf', 'Glat', 'Gloc', 'Feat', 'Sill'];

function base128(buffer, state) {
    let value = 0;
    for (let i = 0; i < 5; i++) {
        const byte = buffer[state.at++];
        value = value * 128 + (byte & 0x7f);
        if ((byte & 0x80) === 0) return value;
    }
    throw new Error('bad UIntBase128');
}

/** The cmap table of a WOFF2 file (it is never transformed, so it is stored as is). */
function cmapOf(file) {
    const buffer = readFileSync(file);
    if (buffer.toString('latin1', 0, 4) !== 'wOF2') throw new Error('not a WOFF2 file');
    const tables = buffer.readUInt16BE(12);
    const compressedLength = buffer.readUInt32BE(20);
    const state = { at: 48 };
    const directory = [];
    for (let i = 0; i < tables; i++) {
        const flags = buffer[state.at++];
        let tag = KNOWN_TAGS[flags & 0x3f];
        if ((flags & 0x3f) === 63) { tag = buffer.toString('latin1', state.at, state.at + 4); state.at += 4; }
        const version = flags >> 6;
        const length = base128(buffer, state);
        const transformed = (tag === 'glyf' || tag === 'loca') ? version !== 3 : version !== 0;
        directory.push({ tag, length: transformed ? base128(buffer, state) : length });
    }
    const data = brotliDecompressSync(buffer.subarray(state.at, state.at + compressedLength));
    let offset = 0;
    for (const table of directory) {
        if (table.tag === 'cmap') return data.subarray(offset, offset + table.length);
        offset += table.length;
    }
    throw new Error('no cmap table');
}

/** The code points a cmap maps (formats 4 and 12). */
function codePoints(cmap) {
    const points = new Set();
    const count = cmap.readUInt16BE(2);
    for (let i = 0; i < count; i++) {
        const at = cmap.readUInt32BE(4 + i * 8 + 4);
        const format = cmap.readUInt16BE(at);
        if (format === 4) {
            const segments = cmap.readUInt16BE(at + 6) / 2;
            for (let s = 0; s < segments; s++) {
                const end = cmap.readUInt16BE(at + 14 + s * 2);
                const start = cmap.readUInt16BE(at + 16 + segments * 2 + s * 2);
                for (let c = start; c <= end && c !== 0xffff; c++) points.add(c);
            }
        } else if (format === 12) {
            const groups = cmap.readUInt32BE(at + 12);
            for (let g = 0; g < groups; g++) {
                const start = cmap.readUInt32BE(at + 16 + g * 12);
                const end = cmap.readUInt32BE(at + 20 + g * 12);
                for (let c = start; c <= end; c++) points.add(c);
            }
        }
    }
    return points;
}

const root = process.argv[2] ?? 'resources/fonts';
const files = readdirSync(root, { recursive: true }).filter((name) => String(name).endsWith('.woff2')).map((name) => join(root, String(name)));
let failed = false;

for (const file of files) {
    const points = codePoints(cmapOf(file));
    const missing = [...REQUIRED].filter((character) => !points.has(character.codePointAt(0)));
    if (missing.length > 0) {
        failed = true;
        console.error(`✗ ${file} is missing ${missing.join(' ')}`);
    } else {
        console.log(`✓ ${file} (${points.size} characters)`);
    }
}

if (files.length === 0) {
    console.error('✗ No fonts found in resources/fonts.');
    failed = true;
}

process.exit(failed ? 1 : 0);
