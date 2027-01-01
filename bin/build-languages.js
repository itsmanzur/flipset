// Turns translations-src/*.po into the files that ship in languages/: one .mo per language
// (PHP strings) and one .json per language and editor script (JavaScript strings).
// Run it after changing a .po: node bin/build-languages.js
const fs = require('fs');
const path = require('path');

const domain = 'flipset';
// Script handle => the source file its strings come from.
const scripts = {
    'flipset-block-editor': 'assets/js/flipset-block.js',
    'flipset-library-block-editor': 'assets/js/flipset-library-block.js',
    'flipset-video-block-editor': 'assets/js/flipset-video-block.js',
};

const pluginRoot = path.resolve(__dirname, '..');
const srcDir = path.join(pluginRoot, 'translations-src');
const outDir = path.join(pluginRoot, 'languages');

function unescapeStr(str) {
    const map = { n: '\n', t: '\t', r: '\r' };
    return str.replace(/\\(.)/g, (_, c) => map[c] || c);
}

function parsePo(content) {
    const lines = content.split(/\r?\n/);
    const entries = [];
    let missing = 0;

    // One entry: { ctxt, id, plural, strs, fuzzy }. A new one starts at msgctxt, or at msgid without it.
    let current = null;
    let append = null;
    let fuzzy = false;
    let files = [];

    function finish() {
        if (current && current.id !== null && !current.fuzzy && current.strs.some(s => s !== '')) {
            // The .mo key: context, EOT, singular, NUL, plural. Plural forms are joined with NUL.
            const key = (current.ctxt === null ? '' : current.ctxt + '\u0004') + current.id + (current.plural === null ? '' : '\0' + current.plural);
            entries.push({ ...current, key, str: current.strs.join('\0') });
        } else if (current && current.id) {
            missing++;
        }
        current = null;
        append = null;
    }

    function start() {
        finish();
        current = { ctxt: null, id: null, plural: null, strs: [], fuzzy, files };
        fuzzy = false;
        files = [];
    }

    for (const line of lines) {
        const match = line.match(/^(?:(msgctxt|msgid_plural|msgid|msgstr)(?:\[(\d+)\])?\s+)?"(.*)"\s*$/);
        if (!match) {
            if (/^#,.*\bfuzzy\b/.test(line)) {
                fuzzy = true;
            } else if (line.startsWith('#: ')) {
                files.push(...line.slice(3).trim().split(/\s+/).map(ref => ref.replace(/:\d+$/, '')));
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

    return { entries, missing };
}

function buildMo(entries) {
    entries.sort((a, b) => Buffer.compare(Buffer.from(a.key), Buffer.from(b.key)));

    const numStrings = entries.length;
    const originalsTableOffset = 28;
    const translationsTableOffset = originalsTableOffset + numStrings * 8;
    let currentStringOffset = translationsTableOffset + numStrings * 8;

    const originalBuffers = entries.map(e => Buffer.from(e.key, 'utf8'));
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

    return Buffer.concat([header, originalsTable, translationsTable, ...dataBuffers]);
}

// The format wp.i18n reads (Jed 1.x).
function buildJson(entries, file, locale, pluralForms) {
    const messages = { '': { domain: 'messages', lang: locale, 'plural-forms': pluralForms } };
    for (const e of entries.filter(entry => entry.files.includes(file))) {
        messages[(e.ctxt === null ? '' : e.ctxt + '\u0004') + e.id] = e.strs;
    }
    return JSON.stringify({ domain: 'messages', locale_data: { messages } });
}

const sources = fs.readdirSync(srcDir)
    .map(name => name.match(new RegExp(`^${domain}-([a-z]{2,3}(?:_[A-Z]{2})?)\\.po$`)))
    .filter(Boolean);

for (const [name, locale] of sources) {
    const { entries, missing } = parsePo(fs.readFileSync(path.join(srcDir, name), 'utf8'));
    const pluralForms = entries.find(e => e.id === '').str.match(/Plural-Forms:\s*(.*)/)[1].trim();

    fs.writeFileSync(path.join(outDir, `${domain}-${locale}.mo`), buildMo(entries));
    for (const [handle, file] of Object.entries(scripts)) {
        fs.writeFileSync(path.join(outDir, `${domain}-${locale}-${handle}.json`), buildJson(entries, file, locale, pluralForms));
    }
    console.log(`${locale}: ${entries.length - 1} strings${missing ? `, ${missing} not translated` : ''}`);
}
