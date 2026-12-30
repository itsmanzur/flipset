const fs = require('fs');
const path = require('path');

const pluginRoot = path.resolve(__dirname, '..');
const poFile = path.join(pluginRoot, 'translations-src/flipset-bn_BD.po');
const moFile = path.join(pluginRoot, 'translations-src/flipset-bn_BD.mo');

const content = fs.readFileSync(poFile, 'utf8');
const lines = content.split(/\r?\n/);

let entries = [];

function unescapeStr(str) {
    const map = { n: '\n', t: '\t', r: '\r' };
    return str.replace(/\\(.)/g, (_, c) => map[c] || c);
}

// One entry: { ctxt, id, plural, strs, fuzzy }. A new one starts at msgctxt, or at msgid without it.
let current = null;
let append = null;
let fuzzy = false;

function finish() {
    if (current && current.id !== null && !current.fuzzy && current.strs.some(s => s !== '')) {
        // The .mo key: context, EOT, singular, NUL, plural. Plural forms are joined with NUL.
        const key = (current.ctxt === null ? '' : current.ctxt + '\u0004') + current.id + (current.plural === null ? '' : '\0' + current.plural);
        entries.push({ id: key, str: current.strs.join('\0') });
    }
    current = null;
    append = null;
}

function start() {
    finish();
    current = { ctxt: null, id: null, plural: null, strs: [], fuzzy };
    fuzzy = false;
}

for (const line of lines) {
    const match = line.match(/^(?:(msgctxt|msgid_plural|msgid|msgstr)(?:\[(\d+)\])?\s+)?"(.*)"\s*$/);
    if (!match) {
        if (/^#,.*\bfuzzy\b/.test(line)) {
            fuzzy = true;
        }
        continue;
    }
    const [, keyword, index, raw] = match;
    const text = unescapeStr(raw);
    if (!keyword) {
        if (append) {
            append(text);
        }
    } else if (keyword === 'msgctxt') {
        start();
        current.ctxt = text;
        append = t => { current.ctxt += t; };
    } else if (keyword === 'msgid') {
        if (!current || current.id !== null) {
            start();
        }
        current.id = text;
        append = t => { current.id += t; };
    } else if (keyword === 'msgid_plural') {
        current.plural = text;
        append = t => { current.plural += t; };
    } else {
        const n = Number(index || 0);
        current.strs[n] = text;
        append = t => { current.strs[n] += t; };
    }
}
finish();

entries.sort((a, b) => Buffer.compare(Buffer.from(a.id), Buffer.from(b.id)));

const numStrings = entries.length;
const originalsTableOffset = 28;
const translationsTableOffset = originalsTableOffset + numStrings * 8;
let currentStringOffset = translationsTableOffset + numStrings * 8;

const originalBuffers = entries.map(e => Buffer.from(e.id, 'utf8'));
const translationBuffers = entries.map(e => Buffer.from(e.str, 'utf8'));

const header = Buffer.alloc(28);
header.writeUInt32LE(0x950412de, 0); // Magic
header.writeUInt32LE(0, 4); // Revision
header.writeUInt32LE(numStrings, 8); // Number of strings
header.writeUInt32LE(originalsTableOffset, 12); // Offset of originals table
header.writeUInt32LE(translationsTableOffset, 16); // Offset of translations table
header.writeUInt32LE(0, 20); // Hash table size
header.writeUInt32LE(translationsTableOffset + numStrings * 8, 24); // Hash table offset; WordPress before 6.5 rejects 0

const originalsTable = Buffer.alloc(numStrings * 8);
const translationsTable = Buffer.alloc(numStrings * 8);

const dataBuffers = [];

for (let i = 0; i < numStrings; i++) {
    const origBuf = originalBuffers[i];
    originalsTable.writeUInt32LE(origBuf.length, i * 8);
    originalsTable.writeUInt32LE(currentStringOffset, i * 8 + 4);
    dataBuffers.push(origBuf, Buffer.from([0]));
    currentStringOffset += origBuf.length + 1;
}

for (let i = 0; i < numStrings; i++) {
    const transBuf = translationBuffers[i];
    translationsTable.writeUInt32LE(transBuf.length, i * 8);
    translationsTable.writeUInt32LE(currentStringOffset, i * 8 + 4);
    dataBuffers.push(transBuf, Buffer.from([0]));
    currentStringOffset += transBuf.length + 1;
}

const finalBuffer = Buffer.concat([header, originalsTable, translationsTable, ...dataBuffers]);
fs.writeFileSync(moFile, finalBuffer);
console.log(`Successfully compiled ${numStrings} strings into ${moFile} (${finalBuffer.length} bytes)`);
