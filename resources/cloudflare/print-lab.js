import { createHash } from 'node:crypto';
import { mkdirSync, readFileSync, realpathSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { createInterface } from 'node:readline/promises';
import { Writable } from 'node:stream';
import { isDeepStrictEqual } from 'node:util';
import { openPrintLab, printLabKey } from '../js/print-lab.js';

// A workspace's index points to its current version. Never import backups, deleted rows or other tables.
export function readPrintLab(directory) {
    const root = realpathSync(directory);
    const read = (...parts) => {
        const path = join(root, ...parts);
        if (realpathSync(path) !== path) throw new Error('Expected normal workspace files.');
        return readFileSync(path, 'utf8');
    };
    const index = JSON.parse(read('workspace.json'));
    if (index.format !== 'aayushman-folder' || index.databases?.length !== 1) {
        throw new Error('Select the dedicated LAB-REPO-PRINT workspace.');
    }
    const [ref] = index.databases;
    if (!/^[a-f0-9-]+$/i.test(ref.id) || !/^v-[a-f0-9-]+\.json$/i.test(ref.file)) {
        throw new Error('Invalid snapshot path.');
    }
    const source = read('databases', ref.id, ref.file);
    if (createHash('sha256').update(source).digest('hex') !== ref.hash) throw new Error('Workspace checksum mismatch.');
    const database = JSON.parse(source);
    const table = database.tables?.find(item => item.name === 'PRINT-LAB');
    if (database.id !== ref.id || database.name !== 'LAB-REPO-PRINT' || !table || !table.columns.length) {
        throw new Error('The requested PRINT-LAB table was not found.');
    }

    // Keep the original column and row order. Blank, false and zero are different values.
    const columns = table.columns.map(({ name, type }) => ({ name, type }));
    const rows = table.rows.map(row => table.columns.map(({ id }) => row.values[id] ?? null));
    return { columns, rows, saved: ref.saved };
}

export async function sealPrintLab(table, password) {
    const salt = crypto.getRandomValues(new Uint8Array(16));
    const iv = crypto.getRandomValues(new Uint8Array(12));
    const key = await printLabKey(password, salt);
    const encrypted = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, key, Buffer.from(JSON.stringify(table)));
    return 'PL1.' + [salt, iv, encrypted].map(bytes => Buffer.from(bytes).toString('base64')).join('.');
}

async function createSnapshot() {
    if (!process.argv[2] || !process.stdin.isTTY) throw new Error('Pass the workspace folder in an interactive terminal.');
    const table = readPrintLab(process.argv[2]);
    const destination = resolve(import.meta.dirname, '../../storage/app/private/lab-prints/print-lab.enc');

    // A hidden prompt keeps the password out of shell history, arguments and project files.
    const prompt = createInterface({
        input: process.stdin, terminal: true, historySize: 0,
        output: new Writable({ write(_chunk, _encoding, done) { done(); } }),
    });
    let password;
    try {
        process.stdout.write('PRINT-LAB password (hidden): ');
        password = await prompt.question('');
    } finally {
        prompt.close();
        process.stdout.write('\n');
    }
    if (password.length < 12) throw new Error('Use at least 12 characters.');
    const sealed = await sealPrintLab(table, password);
    if (!isDeepStrictEqual(await openPrintLab(sealed, password), table)) throw new Error('Snapshot verification failed.');
    mkdirSync(dirname(destination), { recursive: true });
    writeFileSync(destination, sealed, { flag: 'wx', mode: 0o600 });
    const saved = await openPrintLab(readFileSync(destination, 'utf8'), password);
    if (!isDeepStrictEqual(saved, readPrintLab(process.argv[2]))) throw new Error('The source changed. Check the workspace.');
    console.log('Verified all ' + saved.rows.length + ' rows and ' + saved.columns.length + ' columns in private storage.');
}

if (import.meta.main) {
    createSnapshot().catch(error => {
        console.error(error.code === 'EEXIST' ? 'A snapshot already exists. It was left unchanged.' :
            'Could not prepare the snapshot. Check the source folder, its integrity and the password length.');
        process.exitCode = 1;
    });
}
