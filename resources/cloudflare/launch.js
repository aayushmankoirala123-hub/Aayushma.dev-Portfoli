import { spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { DatabaseSync } from 'node:sqlite';
import offer from '../../config/lab_prints.json' with { type: 'json' };
import { pickupLog } from '../js/pickup-log.js';

const root = resolve(import.meta.dirname, '../..');
const domain = 'https://aayushmankoirala.com.np';
const config = JSON.parse(readFileSync(resolve(import.meta.dirname, 'wrangler.jsonc'), 'utf8'));
const database = config.d1_databases[0].database_name;

// Read only print orders. Laravel's user accounts, session data and request keys stay on the PC.
export function readOrders(db) {
    return db.prepare(`
        SELECT code, name, report, copies, discount_percent AS discount,
            unixepoch(created_at) AS created, unixepoch(expires_at) AS expires,
            unixepoch(ready_at) AS ready, unixepoch(redeemed_at) AS paid, price_rupees AS price
        FROM lab_prints ORDER BY id
    `).all();
}

export async function transferOrders(origin, password, orders, send = fetch) {
    let cookie = '';
    async function post(action, body) {
        const result = await send(origin + '/api/prints/v1/' + action, {
            method: 'POST', redirect: 'error', signal: AbortSignal.timeout(15000),
            headers: { 'Content-Type': 'application/json', Origin: origin, Cookie: cookie },
            body: JSON.stringify(body),
        });
        if (!result.ok || !result.headers.get('content-type')?.includes('application/json')) {
            throw new Error('Print API ' + action + ' failed (HTTP ' + result.status + '). Safe to retry.');
        }
        if (action === 'login') {
            cookie = result.headers.get('set-cookie')?.split(';')[0] || '';
            if (!/^__Secure-printDesk=[a-f0-9]{64}$/.test(cookie)) throw new Error('Missing owner session.');
        }
        return result.json();
    }

    await post('login', { username: offer.owner_username, password });
    let added = 0;
    try {
        await post('list', {});
        for (const order of orders) {
            const result = await post('import', order);
            if (typeof result.added !== 'boolean') throw new Error('Import was not confirmed.');
            if (result.added) added++;
        }
        const { summary } = await post('list', {});
        return { imported: added, existing: orders.length - added, open: summary.active };
    } finally {
        await post('logout', {});
    }
}

function wrangler(args, extra = {}) {
    const result = spawnSync(process.execPath, [process.env.npm_execpath, 'exec', '--yes',
        '--package=wrangler@4.177.0', '--', 'wrangler', '--cwd', import.meta.dirname, ...args], {
        cwd: import.meta.dirname, encoding: 'utf8', windowsHide: true,
        env: { ...process.env, WRANGLER_SEND_METRICS: 'false', WRANGLER_HIDE_BANNER: 'true', ...extra },
    });
    if (result.status !== 0) {
        // Avoid printing account data, credentials or Wrangler debug output.
        throw new Error('Wrangler failed at ' + args.slice(0, 2).join(' ') + '. Check account access and connectivity.');
    }
    return result.stdout;
}

function buildSite() {
    const result = spawnSync('php', ['artisan', 'portfolio:publish', '--worker', '--no-interaction'], {
        cwd: root, windowsHide: true, stdio: ['ignore', 'inherit', 'inherit'],
    });
    if (result.status !== 0) throw new Error('Unable to render the print pages. Check the production Vite build.');
    const files = readdirSync(resolve(import.meta.dirname, '.wrangler/site'), { recursive: true, withFileTypes: true });
    if (files.some(item => item.isSymbolicLink()) || files.filter(item => item.isFile()).length !== 5) {
        throw new Error('Unexpected files in the public print build. Upload stopped.');
    }
}

// Keep database identifiers out of source control and secrets out of files and arguments.
function deployWorker(id, password, dryRun = false) {
    const generated = structuredClone(config);
    generated.d1_databases[0].database_id = id;
    generated.main = '../print-api.js';
    generated.assets.directory = './site';
    const path = '.wrangler/online.json';
    writeFileSync(resolve(import.meta.dirname, path), JSON.stringify(generated));
    if (!dryRun) wrangler(['d1', 'execute', database, '--remote', '--file=schema.sql', '--yes', '--config', path]);
    const envFile = '.wrangler/online.env';
    writeFileSync(resolve(import.meta.dirname, envFile), 'ADMIN_DIGEST=$PRINT_OWNER_DIGEST\n');
    wrangler(['deploy', '--config', path, '--secrets-file', envFile, ...(dryRun ? ['--dry-run'] : [])], {
        PRINT_OWNER_DIGEST: createHash('sha256').update(password).digest('hex'),
    });
}

async function publish(password) {
    if (!JSON.parse(wrangler(['whoami', '--json'])).loggedIn) throw new Error('Please connect Wrangler first.');
    const list = () => JSON.parse(wrangler(['d1', 'list', '--json'])).find(db => db.name === database);
    let db = list();
    if (!db) {
        console.log('Creating the print orders database in Asia Pacific.');
        wrangler(['d1', 'create', database, '--location=apac', '--no-update-config']);
        db = list();
    }
    if (!db || !/^[a-f0-9-]{36}$/i.test(db.uuid)) throw new Error('Could not verify the D1 database.');

    console.log('Publishing the online booking and dashboard routes.');
    deployWorker(db.uuid, password);
    for (let attempt = 0; attempt < 15; attempt++) {
        const page = await fetch(domain + '/lab-prints/', { redirect: 'error', signal: AbortSignal.timeout(15000) });
        if (page.ok && (await page.text()).includes('Book &amp; get my code')) return;
        await new Promise(done => setTimeout(done, 4000));
    }
    throw new Error('Online pages have not reached the domain yet. Retry after propagation.');
}

async function launch() {
    if (process.argv[2] === '--dry-run') {
        buildSite();
        deployWorker('00000000-0000-0000-0000-000000000000', crypto.randomUUID(), true);
        console.log('Worker deployment preview passed. No data uploaded.');
        return;
    }

    const preview = process.argv[2] === '--local-import';
    const deploy = process.argv[2] === '--publish';
    if (!preview && !deploy) throw new Error('Use --local-import for a rehearsal or --publish to connect Cloudflare.');
    if (deploy) buildSite();
    const password = readFileSync(0, 'utf8').trim();
    if (password.length !== 24) throw new Error('Missing protected dashboard login.');
    if (deploy) {
        const log = pickupLog({ getItem: () => null, setItem() {} }, { request: (_, task) => task() });
        await log.request('login', { username: offer.owner_username, password });
        log.lock();
    }

    const db = new DatabaseSync(resolve(root, 'database/database.sqlite'), { readOnly: true });
    const orders = readOrders(db);
    db.close();
    if (deploy) await publish(password);
    const result = await transferOrders(deploy ? domain : 'http://127.0.0.1:8793', password, orders);
    console.log(deploy ? 'Cloudflare dashboard connected.' : 'Local import complete.', result);
}

if (import.meta.main) {
    launch().catch(error => {
        console.error(error.message);
        process.exitCode = 1;
    });
}
