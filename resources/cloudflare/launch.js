import { spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { DatabaseSync } from 'node:sqlite';
import offer from '../../config/lab_prints.json' with { type: 'json' };
import { pickupLog } from '../js/pickup-log.js';

const root = resolve(import.meta.dirname, '../..');
const domain = 'https://aayushmankoirala.com.np';
const config = JSON.parse(readFileSync(resolve(import.meta.dirname, 'wrangler.jsonc'), 'utf8'));
const database = config.d1_databases[0].database_name;

// The dashboard editor accepts one module. Keep the owner verifier in a Worker secret.
export function dashboardBundle() {
    const worker = readFileSync(resolve(import.meta.dirname, 'print-api.js'), 'utf8');
    const configImport = "import offer from '../../config/lab_prints.json' with { type: 'json' };";
    if (!worker.startsWith(configImport)) throw new Error('Check the offer import before publishing.');
    return worker.replace(configImport, () => 'const offer = ' + JSON.stringify(offer) + ';');
}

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

// A scoped token can read its zone without access to the owner's profile or other accounts.
export async function zoneCredentials(token, send = fetch) {
    if (!/^[A-Za-z0-9_.-]{20,256}$/.test(token)) throw new Error('Check the Cloudflare API token.');
    const name = new URL(domain).hostname;
    const response = await send('https://api.cloudflare.com/client/v4/zones?name=' + name, {
        headers: { Authorization: 'Bearer ' + token }, redirect: 'error', signal: AbortSignal.timeout(15000),
    });
    const data = response.ok ? await response.json().catch(() => null) : null;
    const zone = data?.success && data.result?.length === 1 ? data.result[0] : null;
    if (zone?.name !== name || zone.status !== 'active' || !/^[a-f0-9]{32}$/i.test(zone.account?.id)) {
        throw new Error('No access to the active portfolio domain. Check the token and Zone Read permission.');
    }
    return { CLOUDFLARE_API_TOKEN: token, CLOUDFLARE_ACCOUNT_ID: zone.account.id };
}

function cloudflareCli(credentials = {}) {
    // Locate the pinned CLI once. Only Wrangler receives the token, never npm, PHP or the browser.
    const version = '4.177.0';
    const locate = process.platform === 'win32' ? 'where.exe' : 'which';
    const options = { cwd: import.meta.dirname, encoding: 'utf8', windowsHide: true };
    const lookup = spawnSync(process.execPath, [process.env.npm_execpath, 'exec', '--yes', '--prefer-offline',
        '--ignore-scripts', '--package=wrangler@' + version, '--', locate, 'wrangler'], options);
    if (lookup.status !== 0 || !lookup.stdout.trim()) throw new Error('Could not find Wrangler. Check npm access.');
    const directory = resolve(dirname(lookup.stdout.trim().split(/\r?\n/)[0]), '../wrangler');
    const pkg = JSON.parse(readFileSync(resolve(directory, 'package.json'), 'utf8'));
    if (pkg.name !== 'wrangler' || pkg.version !== version) throw new Error('Unexpected Wrangler version.');

    return (args, extra = {}) => {
        const result = spawnSync(process.execPath, [resolve(directory, 'bin/wrangler.js'),
            '--cwd', import.meta.dirname, ...args], {
            ...options,
            env: {
                ...process.env, WRANGLER_SEND_METRICS: 'false', WRANGLER_HIDE_BANNER: 'true',
                CLOUDFLARE_API_BASE_URL: 'https://api.cloudflare.com/client/v4', ...credentials, ...extra,
            },
        });
        if (result.status !== 0) {
            // Avoid printing account data, credentials or Wrangler debug output.
            throw new Error('Wrangler failed at ' + args.slice(0, 2).join(' ') + '. Check account access and connectivity.');
        }
        return result.stdout;
    };
}

// Keep database identifiers out of source control and secrets out of files and arguments.
function deployWorker(wrangler, id, password, dryRun = false) {
    mkdirSync(resolve(import.meta.dirname, '.wrangler'), { recursive: true });
    const generated = structuredClone(config);
    generated.d1_databases[0].database_id = id;
    generated.main = '../print-api.js';
    const path = dryRun ? '.wrangler/preview.json' : '.wrangler/online.json';
    writeFileSync(resolve(import.meta.dirname, path), JSON.stringify(generated));
    if (!dryRun) wrangler(['d1', 'execute', database, '--remote', '--file=schema.sql', '--yes', '--config', path]);
    const envFile = '.wrangler/online.env';
    writeFileSync(resolve(import.meta.dirname, envFile), 'ADMIN_DIGEST=$PRINT_OWNER_DIGEST\n');
    wrangler(['deploy', '--config', path, '--secrets-file', envFile, ...(dryRun ? ['--dry-run'] : [])], {
        PRINT_OWNER_DIGEST: createHash('sha256').update(password).digest('hex'),
    });
}

async function publish(password, token) {
    const wrangler = cloudflareCli(token ? await zoneCredentials(token) : {});
    if (!token && !JSON.parse(wrangler(['whoami', '--json'])).loggedIn) throw new Error('Please connect Wrangler first.');
    const list = () => JSON.parse(wrangler(['d1', 'list', '--json'])).find(db => db.name === database);
    let db = list();
    if (!db) {
        console.log('Creating the print orders database in Asia Pacific.');
        wrangler(['d1', 'create', database, '--location=apac', '--no-update-config']);
        db = list();
    }
    if (!db || !/^[a-f0-9-]{36}$/i.test(db.uuid)) throw new Error('Could not verify the D1 database.');

    console.log('Publishing the ticket API. GitHub Pages serves the portfolio and print forms.');
    deployWorker(wrangler, db.uuid, password);
}

// A static sign-in page alone does not prove that the private API is ready.
export async function verifyPrintApi(attempts = 1, send = fetch) {
    for (let attempt = 0; attempt < attempts; attempt++) {
        const response = await send(domain + '/api/prints/v1/list', {
            method: 'POST', redirect: 'error', signal: AbortSignal.timeout(15000),
            headers: { 'Content-Type': 'application/json', Origin: domain }, body: '{}',
        });
        if (response.status === 401 && response.headers.get('cache-control')?.includes('no-store')
            && response.headers.get('content-type')?.includes('application/json')) {
            const body = await response.json();
            if (body.error === 'Sign in to open the dashboard.' && !('orders' in body)) return;
        }
        if (response.ok || attempt + 1 === attempts) break;
        await new Promise(done => setTimeout(done, 4000));
    }
    throw new Error('Could not confirm a private print API. Import stopped before sign-in.');
}

async function launch() {
    if (process.argv[2] === '--dashboard-bundle') {
        const folder = resolve(import.meta.dirname, '.wrangler');
        mkdirSync(folder, { recursive: true });
        writeFileSync(resolve(folder, 'print-worker.txt'), dashboardBundle());
        console.log('Dashboard module ready in resources/cloudflare/.wrangler/print-worker.txt.');
        return;
    }
    if (process.argv[2] === '--dry-run') {
        deployWorker(cloudflareCli(), '00000000-0000-0000-0000-000000000000', crypto.randomUUID(), true);
        console.log('Worker deployment preview passed. No data uploaded.');
        return;
    }

    const preview = process.argv[2] === '--local-import';
    const importOnly = process.argv[2] === '--import';
    const useToken = process.argv[2] === '--publish-with-token';
    const deploy = process.argv[2] === '--publish' || useToken;
    if (!preview && !deploy && !importOnly) throw new Error('Choose --local-import, --import, --dashboard-bundle or --publish.');
    const [password, token, ...extra] = readFileSync(0, 'utf8').trim().split(/\r?\n/);
    if (extra.length || useToken !== Boolean(token)) throw new Error('Check the sign-in option and try again.');
    if (password.length !== 24) throw new Error('Missing protected dashboard login.');
    if (!preview) {
        const log = pickupLog({ getItem: () => null, setItem() {} }, { request: (_, task) => task() });
        await log.request('login', { username: offer.owner_username, password });
        log.lock();
    }

    const db = new DatabaseSync(resolve(root, 'database/database.sqlite'), { readOnly: true });
    const orders = readOrders(db);
    db.close();
    if (deploy) await publish(password, token);
    if (!preview) await verifyPrintApi(deploy ? 15 : 1);
    const result = await transferOrders(preview ? 'http://127.0.0.1:8793' : domain, password, orders);
    console.log(preview ? 'Local import complete.' : 'Cloudflare dashboard connected.', result);
}

if (import.meta.main) {
    launch().catch(error => {
        console.error(error.message);
        process.exitCode = 1;
    });
}
