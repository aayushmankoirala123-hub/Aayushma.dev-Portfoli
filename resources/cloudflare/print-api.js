import offer from '../../config/lab_prints.json' with { type: 'json' };

// Keep the owner's session cookie on the print API, away from ordinary portfolio requests.
const base = '/api/prints/v1/';
const cookieName = '__Secure-printDesk';
const day = 86400;
const encoder = new TextEncoder();
const orderColumns = 'id, name, report, copies, discount, created, expires, ready, paid, price, cancelled';

function response(data, status = 200, cookie) {
    const headers = {
        'Cache-Control': 'private, no-store',
        'X-Content-Type-Options': 'nosniff',
        'Cross-Origin-Resource-Policy': 'same-origin',
    };
    if (cookie !== undefined) {
        headers['Set-Cookie'] = cookieName + '=' + cookie + '; Secure; HttpOnly; SameSite=Strict; Path=' + base + '; Max-Age=' + (cookie ? 7 * day : 0);
    }
    return Response.json(data, { status, headers });
}

const fail = (error, status = 400) => response({ error }, status);
const hex = bytes => Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');

async function hash(value) {
    return hex(new Uint8Array(await crypto.subtle.digest('SHA-256', encoder.encode(value))));
}

function clean(value, max) {
    if (typeof value !== 'string') return null;
    const text = value.trim().replace(/\s+/gu, ' ');
    return text && text.length <= max && !/[\x00-\x1f\x7f]/u.test(text) ? text : null;
}

async function withinLimit(env, ip, action, now, max) {
    const until = (Math.floor(now / 600) + 1) * 600;
    // Do not store raw addresses. A classroom may share a single connection.
    const bucket = await hash([env.ADMIN_DIGEST, ip, action, until].join('|'));
    const counter = await env.DB.prepare(`
        INSERT INTO print_limits (bucket, hits, expires) VALUES (?, 1, ?)
        ON CONFLICT(bucket) DO UPDATE SET hits = hits + 1 WHERE hits < ? RETURNING hits
    `).bind(bucket, until, max).first();
    if (!counter) return false;
    if (counter.hits === 1) {
        await env.DB.prepare('DELETE FROM print_limits WHERE expires <= ?').bind(now).run();
    }
    return true;
}

async function login(env, body, now) {
    // The owner uses a randomly generated 192-bit secret. Only its digest is deployed.
    const username = typeof body.username === 'string' ? body.username.trim().toLowerCase() : '';
    const input = typeof body.password === 'string' ? body.password : '';
    if (!input || await hash(input) !== env.ADMIN_DIGEST || username !== offer.owner_username) {
        return fail('Check your username and password.', 401);
    }
    const token = hex(crypto.getRandomValues(new Uint8Array(32)));
    const tokenHash = await hash(env.ADMIN_DIGEST + ':' + token);
    await env.DB.batch([
        env.DB.prepare('DELETE FROM owner_sessions WHERE expires <= ?').bind(now),
        env.DB.prepare('INSERT INTO owner_sessions (token_hash, expires) VALUES (?, ?)').bind(tokenHash, now + 7 * day),
    ]);
    return response({ signedIn: true }, 200, token);
}

async function studentOrder(env, body, now, create) {
    const key = body.requestId;
    if (typeof key !== 'string' || !/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/.test(key)) {
        return fail('The request reference is missing. Reload and try again.');
    }
    const requestKey = await hash(key);
    const name = clean(body.name, 40);
    const report = clean(body.report, 100);
    if (create) {
        if (!name || !report || !Number.isInteger(body.copies) || body.copies < 1 || body.copies > offer.max_copies) {
            return fail('Enter a name, a report title and 1 to ' + offer.max_copies + ' copies.');
        }
        const code = hex(crypto.getRandomValues(new Uint8Array(6))).toUpperCase();
        // The unique request key makes a retry safe after a lost response.
        await env.DB.prepare(`
            INSERT INTO print_orders (request_key, code, name, report, copies, discount, created, expires)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT(request_key) DO NOTHING
        `).bind(requestKey, code, name, report, body.copies, offer.discount_percent, now, now + offer.valid_days * day).run();
    }
    const order = await env.DB.prepare('SELECT code, ' + orderColumns + ' FROM print_orders WHERE request_key = ?')
        .bind(requestKey).first();
    if (!order) return fail('No booking was found for this reference.', 404);
    if (create && (order.name !== name || order.report !== report || order.copies !== body.copies)) {
        return fail('This request already has a ticket. Refresh before booking again.', 409);
    }
    return response({ order, now });
}

// Only the signed-in owner can transfer legacy orders. Importing twice cannot roll back a payment.
async function importOrder(env, body, now) {
    const { code, copies, discount, created, expires, ready, paid, price } = body;
    const name = clean(body.name, 40);
    const report = clean(body.report, 100);
    const validTime = value => Number.isSafeInteger(value) && value > 0 && value <= now + 300;
    if (!name || !report || typeof code !== 'string' || !/^[A-F0-9]{12}$/.test(code)
        || !Number.isInteger(copies) || copies < 1 || copies > 1000
        || !Number.isInteger(discount) || discount < 0 || discount > 100
        || !validTime(created) || !Number.isSafeInteger(expires) || expires <= created || expires > created + 365 * day
        || (ready !== null && (!validTime(ready) || ready < created))
        || (paid === null ? price !== null : !validTime(paid) || paid < created
            || !Number.isInteger(price) || price < 1 || price > 100000)) {
        return fail('Check the original order and payment details.');
    }

    // Imported orders have no web lookup token. A student cannot retrieve one with a ticket code.
    const reference = 'laravel:' + code;
    const inserted = await env.DB.prepare(`
        INSERT INTO print_orders (request_key, code, name, report, copies, discount, created, expires, ready, paid, price)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT(code) DO NOTHING RETURNING id
    `).bind(reference, code, name, report, copies, discount, created, expires, ready, paid, price).first();
    if (inserted) return response({ added: true });
    const existing = await env.DB.prepare(`
        SELECT id FROM print_orders WHERE request_key = ? AND code = ? AND name = ? AND report = ?
            AND copies = ? AND discount = ? AND created = ? AND expires = ?
    `).bind(reference, code, name, report, copies, discount, created, expires).first();
    return existing ? response({ added: false }) : fail('An existing ticket uses this code. Nothing overwritten.', 409);
}

async function dashboard(env, body, now) {
    const filters = {
        active: 'paid IS NULL AND cancelled IS NULL AND expires > ? AND ready IS NULL',
        ready: 'paid IS NULL AND cancelled IS NULL AND expires > ? AND ready IS NOT NULL',
        paid: 'paid IS NOT NULL AND paid <= ?',
        expired: 'paid IS NULL AND cancelled IS NULL AND expires <= ?',
        cancelled: 'cancelled IS NOT NULL AND cancelled <= ?',
    };
    const filter = typeof body.filter === 'string' && Object.hasOwn(filters, body.filter) ? body.filter : 'active';
    const offset = Number.isInteger(body.page) && body.page >= 0 && body.page < 10000 ? body.page * 20 : 0;
    const term = clean(body.search, 100) || '';
    const search = term ? ' AND (instr(lower(name), lower(?)) > 0 OR instr(lower(report), lower(?)) > 0 OR code = ?)' : '';
    const values = term ? [term, term, term.replace(/[- ]/g, '').toUpperCase()] : [];
    const sort = { ready: 'ready', paid: 'paid', expired: 'expires', cancelled: 'cancelled', active: 'id' }[filter];
    // Each placeholder receives a bound value. The filter and sort are from our allowlist.
    const orders = env.DB.prepare('SELECT ' + orderColumns + ' FROM print_orders WHERE ' + filters[filter] + search +
        ' ORDER BY ' + sort + ' DESC, id DESC LIMIT 21 OFFSET ?').bind(now, ...values, offset);
    const nepalOffset = 20700;
    const today = Math.floor((now + nepalOffset) / day) * day - nepalOffset;
    const [rows, queue, cash] = await env.DB.batch([
        orders,
        env.DB.prepare(`SELECT COUNT(*) AS active, COUNT(ready) AS ready,
            COALESCE(SUM(CASE WHEN ready IS NULL THEN copies ELSE 0 END), 0) AS copies
            FROM print_orders WHERE paid IS NULL AND cancelled IS NULL AND expires > ?`).bind(now),
        env.DB.prepare('SELECT COUNT(*) AS paid, COALESCE(SUM(price * (100 - discount)), 0) AS paisa FROM print_orders WHERE paid >= ?').bind(today),
    ]);
    return response({
        orders: rows.results.slice(0, 20), more: rows.results.length > 20, now,
        summary: { ...queue.results[0], ...cash.results[0] },
    });
}

// Only the authenticated owner may look up a name and code. Never trust a screenshot's status.
async function matchingTicket(env, body) {
    const code = typeof body.code === 'string' ? body.code.replace(/[- ]/g, '').toUpperCase() : '';
    const name = clean(body.name, 40);
    if (!name || !/^[0-9A-F]{12}$/.test(code)) return null;
    const order = await env.DB.prepare('SELECT ' + orderColumns + ' FROM print_orders WHERE code = ?')
        .bind(code).first();
    return order && order.name.normalize().toLowerCase() === name.normalize().toLowerCase() ? { code, order } : null;
}

async function verifyTicket(env, body, now) {
    const match = await matchingTicket(env, body);
    if (!match) return fail('No matching ticket. Check the full name and code.', 404);
    const { order } = match;
    const status = order.paid ? 'paid' : order.cancelled ? 'cancelled' : order.expires <= now ? 'expired'
        : order.ready ? 'ready' : 'active';
    return response({ status, order, now });
}

async function manage(env, action, body, now) {
    if (!Number.isSafeInteger(body.id) || body.id < 1) return fail('Select a booking.');
    const changes = { ready: 'ready = ?', undo: 'ready = NULL', cancel: 'cancelled = ?', redeem: 'paid = ?, price = ?' };
    if (!Object.hasOwn(changes, action)) return fail('Unknown action.', 404);
    const args = action === 'undo' ? [] : [now];
    const identity = [];
    let guard = '';
    if (action === 'redeem') {
        if (!Number.isInteger(body.price) || body.price < 1 || body.price > 100000) return fail('Enter a price between Rs. 1 and 100,000.');
        const match = await matchingTicket(env, body);
        if (!match || match.order.id !== body.id) return fail('The name and code do not match this booking.', 409);
        if (match.order.paid) return fail('Already used. No second payment was recorded.', 409);
        args.push(body.price);
        guard = ' AND code = ? AND name = ?';
        identity.push(match.code, match.order.name);
    } else if (action === 'ready') {
        guard = ' AND ready IS NULL';
    } else if (action === 'undo') {
        guard = ' AND ready IS NOT NULL';
    }
    args.push(body.id, now, ...identity);

    // Only one phone can redeem a code, even if two payment taps arrive at once.
    const updated = await env.DB.prepare('UPDATE print_orders SET ' + changes[action] +
        ' WHERE id = ? AND expires > ? AND paid IS NULL AND cancelled IS NULL' + guard + ' RETURNING ' + orderColumns)
        .bind(...args).first();
    if (!updated) return fail('The ticket does not match or the booking has already changed. Refresh and check the ticket.', 409);
    return response({ order: updated, now });
}

// PRINT-LAB is a separate D1 binding. Never fall back to the booking database.
function labCells(cells) {
    return Array.isArray(cells) && cells.length === 5 && cells.every(value =>
        typeof value === 'string' && value.length <= 1000 && !value.includes('\0'));
}

function labColumns(labels) {
    return labCells(labels) && labels.every(value => value.trim() && value.length <= 80)
        && new Set(labels.map(value => value.trim().toLowerCase())).size === 5;
}

async function unlockLab(env, body, owner, now) {
    const db = env.PRIVATE_DB;
    // Reserve an attempt atomically before checking the password. Rejected retries
    // cannot extend a lockout. The fifth unsuccessful attempt starts a 15-minute block.
    const attempt = await db.prepare(`
        INSERT INTO lab_attempts (id, attempts, expires) VALUES (1, 1, ?)
        ON CONFLICT(id) DO UPDATE SET
            attempts = CASE WHEN expires <= ? THEN 1 ELSE attempts + 1 END,
            expires = CASE WHEN expires <= ? OR attempts = 4 THEN excluded.expires ELSE expires END
        WHERE expires <= ? OR attempts < 5
        RETURNING attempts, expires
    `).bind(now + 900, now, now, now).first();
    const blocked = until => {
        const seconds = Math.max(1, until - now);
        const result = response({ error: 'Too many attempts. Try again in ' + Math.ceil(seconds / 60) + ' min.', retryAfter: seconds }, 429);
        result.headers.set('Retry-After', String(seconds));
        return result;
    };
    if (!attempt) {
        const limit = await db.prepare('SELECT expires FROM lab_attempts WHERE id = ?').bind(1).first();
        return blocked(limit?.expires ?? now + 900);
    }
    const candidate = typeof body.password === 'string' && body.password.length <= 256 ? body.password : '';
    const actual = await hash(candidate);
    const expected = await hash(env.DATABASE_PASSWORD);
    let difference = 0;
    for (let i = 0; i < expected.length; i++) difference |= actual.charCodeAt(i) ^ expected.charCodeAt(i);
    if (difference) return attempt.attempts === 5 ? blocked(attempt.expires) : fail('Database password incorrect.', 403);

    const key = hex(crypto.getRandomValues(new Uint8Array(32)));
    const sessionHash = await hash(env.DATABASE_PASSWORD + ':' + key);
    await db.batch([
        db.prepare('DELETE FROM lab_attempts WHERE id = ?').bind(1),
        db.prepare('DELETE FROM lab_sessions WHERE expires <= ?').bind(now),
        db.prepare('INSERT OR REPLACE INTO lab_sessions (owner_hash, session_hash, expires) VALUES (?, ?, ?)')
            .bind(owner, sessionHash, now + 600),
    ]);
    return response({ key, lifetime: 600 });
}

async function saveLabRows(db, body) {
    const { labels, rows } = body;
    if (!labColumns(labels) || !Array.isArray(rows) || !rows.length || rows.length > 50 ||
        !rows.every(row => labCells(row) && row.some(value => value.trim()))) {
        return fail('Supply five unique headings and 1–50 non-empty rows of five text values.');
    }
    const header = JSON.stringify(labels);
    const existing = await db.prepare('SELECT labels FROM lab_columns WHERE id = ?').bind(1).first();
    if (existing && existing.labels !== header) return fail('The five columns must match the existing table, in order.', 409);

    // Preserve repeated rows within an export. Retrying the file cannot overwrite
    // an edit or bring a deleted row back. Manual additions have a separate retry ID.
    const occurrences = new Map();
    const entries = [];
    if (body.op === 'add' && (rows.length !== 1 || typeof body.requestId !== 'string' ||
        !/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/.test(body.requestId))) {
        return fail('Invalid add request.');
    }
    for (const row of rows) {
        const cells = JSON.stringify(row);
        const ordinal = occurrences.get(cells) ?? 0;
        occurrences.set(cells, ordinal + 1);
        const source = body.op === 'add' ? 'manual:' + body.requestId : await hash(cells + ':' + ordinal);
        entries.push({ cells, source });
    }
    // One transaction, even for an entire file. A conflicting first header aborts
    // the batch through the foreign key instead of mixing up columns.
    const [, result] = await db.batch([
        db.prepare('INSERT INTO lab_columns (id, labels) VALUES (1, ?) ON CONFLICT(id) DO NOTHING').bind(header),
        db.prepare(`INSERT INTO lab_rows (labels, cells, source_key)
            SELECT ?, json_extract(value, '$.cells'), json_extract(value, '$.source')
            FROM json_each(?) WHERE true ON CONFLICT(source_key) DO NOTHING RETURNING id`)
            .bind(header, JSON.stringify(entries)),
    ]);
    const added = result.results.length;
    return response({ added, skipped: rows.length - added });
}

async function labDatabase(env, body, owner, now) {
    if (!env.PRIVATE_DB || typeof env.DATABASE_PASSWORD !== 'string' ||
        env.DATABASE_PASSWORD.length < 20 || env.DATABASE_PASSWORD.length > 256 ||
        await hash(env.DATABASE_PASSWORD) === env.ADMIN_DIGEST) {
        return fail('Private database is not configured. Bookings are unaffected.', 503);
    }
    const db = env.PRIVATE_DB;
    if (body.op === 'status') {
        await db.prepare('SELECT id FROM lab_columns WHERE id = ?').bind(1).first();
        return response({ configured: true });
    }
    if (body.op === 'unlock') return unlockLab(env, body, owner, now);
    if (typeof body.key !== 'string' || !/^[a-f0-9]{64}$/.test(body.key)) return fail('Unlock the database again.', 403);
    const sessionHash = await hash(env.DATABASE_PASSWORD + ':' + body.key);
    if (body.op === 'lock') {
        await db.prepare('DELETE FROM lab_sessions WHERE owner_hash = ? AND session_hash = ?').bind(owner, sessionHash).run();
        return response({ locked: true });
    }
    const session = await db.prepare('SELECT 1 FROM lab_sessions WHERE owner_hash = ? AND session_hash = ? AND expires > ?')
        .bind(owner, sessionHash, now).first();
    if (!session) return fail('Unlock the database again.', 403);

    if (body.op === 'list') {
        const page = Number.isSafeInteger(body.page) && body.page >= 0 && body.page < 10000 ? body.page : 0;
        const columns = await db.prepare('SELECT labels FROM lab_columns WHERE id = ?').bind(1).first();
        const condition = body.trash === true ? 'deleted IS NOT NULL' : 'deleted IS NULL';
        const data = await db.prepare('SELECT id, cells, revision FROM lab_rows WHERE ' + condition + ' ORDER BY id DESC LIMIT 21 OFFSET ?')
            .bind(page * 20).all();
        return response({
            labels: columns ? JSON.parse(columns.labels) : null,
            rows: data.results.slice(0, 20).map(row => ({ ...row, cells: JSON.parse(row.cells) })),
            more: data.results.length > 20,
        });
    }
    if (body.op === 'add' || body.op === 'import') return saveLabRows(db, body);
    if (!Number.isSafeInteger(body.id) || !Number.isSafeInteger(body.revision)) return fail('Select a saved row.');
    let statement;
    if (body.op === 'edit') {
        if (!labCells(body.cells) || !body.cells.some(value => value.trim())) return fail('Enter five cells with at least one value.');
        statement = db.prepare('UPDATE lab_rows SET cells = ?, revision = revision + 1 WHERE id = ? AND revision = ? AND deleted IS NULL RETURNING id')
            .bind(JSON.stringify(body.cells), body.id, body.revision);
    } else if (body.op === 'delete' || body.op === 'restore') {
        const remove = body.op === 'delete';
        statement = db.prepare('UPDATE lab_rows SET deleted = ?, revision = revision + 1 WHERE id = ? AND revision = ? AND deleted IS ' +
            (remove ? 'NULL' : 'NOT NULL') + ' RETURNING id').bind(remove ? now : null, body.id, body.revision);
    } else {
        return fail('Unknown database action.', 404);
    }
    const row = await statement.first();
    return row ? response({ saved: true }) : fail('This row has changed. Refresh and check it again.', 409);
}

async function dispatch(request, env) {
    const url = new URL(request.url);
    // Only the portfolio route should accept real bookings, never a workers.dev preview.
    if (url.hostname.endsWith('.workers.dev') || !url.pathname.startsWith(base)) return fail('Not found.', 404);
    if (request.method !== 'POST') return fail('POST required.', 405);
    if (request.headers.get('Origin') !== url.origin ||
        request.headers.get('Content-Type')?.split(';')[0] !== 'application/json') {
        return fail('Open the booking page on this site and try again.', 403);
    }
    if (!env.DB || !/^[0-9a-f]{64}$/.test(env.ADMIN_DIGEST)) return fail('The print desk is not configured yet.', 503);
    const action = url.pathname.slice(base.length);
    if (action === 'database' && !request.headers.get('Cookie')?.includes(cookieName + '=')) {
        return fail('Sign in to open the dashboard.', 401);
    }
    const limit = action === 'database' ? 65536 : 4096;
    if (Number(request.headers.get('Content-Length')) > limit) return fail('Request too large.', 413);
    const raw = await request.text();
    if (raw.length > limit || encoder.encode(raw).length > limit) return fail('Request too large.', 413);
    let body;
    try {
        body = JSON.parse(raw);
    } catch {
        return fail('Invalid request.');
    }
    if (!body || typeof body !== 'object' || Array.isArray(body)) return fail('Invalid request.');

    const now = Math.floor(Date.now() / 1000);
    if (action === 'login' || action === 'book') {
        const ip = request.headers.get('CF-Connecting-IP') || 'local';
        if (!await withinLimit(env, ip, action, now, action === 'login' ? 8 : 60)) {
            const seconds = 600 - (now % 600);
            const result = response({ error: 'Too many attempts. Try again in ' + Math.ceil(seconds / 60) + ' min.', retryAfter: seconds }, 429);
            result.headers.set('Retry-After', String(seconds));
            return result;
        }
        if (action === 'login') return login(env, body, now);
        return studentOrder(env, body, now, true);
    }
    if (action === 'ticket') return studentOrder(env, body, now, false);

    const cookie = (request.headers.get('Cookie') || '').split(';').map(part => part.trim())
        .find(part => part.startsWith(cookieName + '='));
    const token = cookie?.slice(cookieName.length + 1) || '';
    if (!/^[a-f0-9]{64}$/.test(token)) return fail('Sign in to open the dashboard.', 401);
    const tokenHash = await hash(env.ADMIN_DIGEST + ':' + token);
    if (action === 'logout') {
        await env.DB.prepare('DELETE FROM owner_sessions WHERE token_hash = ?').bind(tokenHash).run();
        return response({ signedIn: false }, 200, '');
    }
    const session = await env.DB.prepare('SELECT 1 FROM owner_sessions WHERE token_hash = ? AND expires > ?').bind(tokenHash, now).first();
    if (!session) return fail('Please sign in again.', 401);
    if (action === 'database') return labDatabase(env, body, tokenHash, now);
    // PRINT_LAB is a separately encrypted Worker secret. It never enters the booking tables or public build.
    if (action === 'print-lab') {
        if (!env.PRINT_LAB?.startsWith('PL1.')) return fail('No private snapshot is configured.', 404);
        return response({ snapshot: env.PRINT_LAB });
    }
    if (action === 'import') return importOrder(env, body, now);
    if (action === 'verify') return verifyTicket(env, body, now);
    if (action === 'list') return dashboard(env, body, now);
    return manage(env, action, body, now);
}

export default {
    async fetch(request, env) {
        try {
            return await dispatch(request, env);
        } catch {
            // Never include a database error, credentials or a student's details in a response.
            return fail('The print service is unavailable. Please try again shortly.', 503);
        }
    },
};
