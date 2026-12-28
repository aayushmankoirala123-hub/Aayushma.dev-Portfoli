import assert from 'node:assert/strict';
import { parseLabCsv } from '../../public/print-lab.js';
import { checkTicket, pastedTicket } from '../../resources/js/ticket-check.js';
import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { DatabaseSync } from 'node:sqlite';
import test from 'node:test';
import offer from '../../config/lab_prints.json' with { type: 'json' };
import api from '../../resources/cloudflare/print-api.js';
import { sealPrintLab } from '../../resources/cloudflare/print-lab.js';
import { openPrintLab } from '../../resources/js/print-lab.js';
import { printApi } from '../../resources/js/print-service.js';
import { parseSharedTicket, whatsappDraft } from '../../resources/js/ticket-share.js';
import { dashboardBundle, readOrders, transferOrders, verifyPrintApi, zoneCredentials } from '../../resources/cloudflare/launch.js';

const schema = readFileSync(new URL('../../resources/cloudflare/schema.sql', import.meta.url), 'utf8');
const origin = 'https://portfolio.test';

function booking() {
    return { requestId: crypto.randomUUID(), name: 'Sam', report: 'Database lab 4', copies: 2 };
}

// Run the Worker's SQL against a fresh SQLite database for each test, without a Cloudflare account.
function d1(db) {
    return {
        prepare(sql) {
            const statement = db.prepare(sql);
            return {
                bind(...values) {
                    return {
                        first: () => statement.get(...values) ?? null,
                        run: () => statement.run(...values),
                        all: () => ({ results: statement.all(...values) }),
                    };
                },
            };
        },
        batch: statements => statements.map(statement => statement.all()),
    };
}

function printDesk(t) {
    const db = new DatabaseSync(':memory:');
    t.after(() => db.close());
    db.exec(schema);
    const password = crypto.randomUUID();
    const env = {
        ADMIN_DIGEST: createHash('sha256').update(password).digest('hex'),
        DB: d1(db),
    };

    async function send(action, body = {}, cookie = '', headers = {}) {
        const request = new Request(origin + '/api/prints/v1/' + action, {
            method: 'POST',
            headers: { Origin: origin, 'Content-Type': 'application/json', Cookie: cookie, ...headers },
            body: typeof body === 'string' ? body : JSON.stringify(body),
        });
        const response = await api.fetch(request, env);
        assert.match(response.headers.get('cache-control'), /no-store/);
        return { status: response.status, data: await response.json(), cookie: response.headers.get('set-cookie') };
    }
    async function signIn() {
        const result = await send('login', { username: offer.owner_username, password });
        assert.equal(result.status, 200);
        assert.match(result.cookie, /Secure; HttpOnly; SameSite=Strict/);
        return result.cookie.split(';')[0];
    }
    return { db, env, send, signIn, password };
}

test('a retry returns the original ticket, and a different student cannot read it by number', async t => {
    const { send, signIn } = printDesk(t);
    const request = booking();
    const { data: { order } } = await send('book', { ...request, discount: 100, price: 1 });
    assert.match(order.code, /^[A-F0-9]{12}$/);
    assert.equal(order.price, null);
    assert.equal(order.discount, 10);
    assert.equal(order.expires - order.created, 7 * 86400);
    assert.deepEqual((await send('book', request)).data.order, order);
    assert.equal((await send('book', { ...request, name: 'Another name' })).status, 409);
    assert.equal((await send('ticket', { id: order.id, code: order.code })).status, 400);
    assert.equal((await send('ticket', booking())).status, 404);
    assert.deepEqual((await send('ticket', { requestId: request.requestId })).data.order, order);

    const { data } = await send('list', {}, await signIn());
    assert.equal(data.summary.active, 1);
    assert.equal(data.summary.copies, 2);
    assert.equal(data.orders.length, 1);
    assert.equal(data.orders[0].name, request.name);
    for (const field of ['code', 'request_key', 'requestId']) assert.ok(!(field in data.orders[0]));
});

test('only the owner can manage orders and sign-out revokes the session', async t => {
    const { send, signIn, db, password } = printDesk(t);
    const { data: { order } } = await send('book', booking());
    for (const action of ['list', 'verify', 'print-lab', 'ready', 'undo', 'cancel', 'redeem']) {
        assert.equal((await send(action, order)).status, 401);
    }
    for (const credentials of [
        { username: offer.owner_username, password: 'incorrect' },
        { password },
        { username: 'another-user', password },
    ]) {
        const denied = await send('login', credentials);
        assert.equal(denied.status, 401);
        assert.equal(denied.cookie, null);
    }
    const cookie = await signIn();
    assert.equal((await send('list', {}, cookie)).status, 200);
    const logout = await send('logout', {}, cookie);
    assert.match(logout.cookie, /Max-Age=0/);
    assert.equal((await send('list', {}, cookie)).status, 401);
    const other = await signIn();
    db.exec('UPDATE owner_sessions SET expires = 0');
    assert.equal((await send('list', {}, other)).status, 401);
});

test('a pasted ticket fills only the code and name', () => {
    assert.deepEqual(pastedTicket('Ticket: 0123-4567-ABCD\r\nName: Sample'), { code: '0123-4567-ABCD', name: 'Sample' });
    assert.equal(pastedTicket('Ticket: 0123-4567-ABCD'), null);
    assert.equal(pastedTicket('Ticket: 0123-4567-ABCD\nName: First\nName: Second'), null);
});

test('a read-only owner check requires the right code and name even if a report contains the code', async t => {
    const { send, signIn } = printDesk(t);
    const cookie = await signIn();
    const request = async (action, body) => {
        assert.equal(action, 'verify');
        return (await send(action, body, cookie)).data;
    };
    const { data: { order } } = await send('book', { ...booking(), name: 'Test User', report: 'Lab 0000-0000-0000' });
    await assert.rejects(checkTicket(request, 'bad', order.name), /12 characters/);
    await assert.rejects(checkTicket(request, '000000000000', order.name), /No matching/);
    await assert.rejects(checkTicket(request, order.code, 'Different'), /No matching/);
    await assert.rejects(checkTicket(request, order.code, order.name, order.id + 1), /different booking/);
    const match = await checkTicket(request, order.code.toLowerCase(), ' test   user ');
    assert.equal(match.order.id, order.id);
    assert.equal(match.order.paid, null);
    await send('ready', { id: order.id }, cookie);
    assert.ok((await checkTicket(request, order.code, order.name)).order.ready);
    await send('redeem', { id: order.id, name: order.name, code: order.code, price: 100 }, cookie);
    await assert.rejects(checkTicket(request, order.code, order.name), /Already redeemed/);
});

test('PRINT-LAB needs an owner session and a separate password, and cannot change bookings', async t => {
    const { send, signIn, env, password } = printDesk(t);
    const cookie = await signIn();
    const bookingRequest = booking();
    const { data: { order } } = await send('book', bookingRequest);
    const original = {
        saved: '2026-01-01T10:00:00.000Z',
        columns: ['Name', 'Roll', 'Status', 'Paid', 'Amount'].map(name => ({ name, type: 'text' })),
        rows: [['Test student', '001', false, null, 0], ['Other student', null, true, false, 60]],
    };
    const key = crypto.randomUUID();
    assert.equal((await send('print-lab', {}, cookie)).status, 404);
    env.PRINT_LAB = JSON.stringify(original);
    assert.equal((await send('print-lab', {}, cookie)).status, 404);
    env.PRINT_LAB = await sealPrintLab(original, key);
    assert.equal((await send('print-lab')).status, 401);
    const { data } = await send('print-lab', { rows: [], id: order.id }, cookie);
    assert.deepEqual(data, { snapshot: env.PRINT_LAB });
    assert.ok(!data.snapshot.includes('Test student'));
    await assert.rejects(openPrintLab(data.snapshot, password));
    const altered = data.snapshot.split('.');
    altered[3] = (altered[3][0] === 'A' ? 'Z' : 'A') + altered[3].slice(1);
    await assert.rejects(openPrintLab(altered.join('.'), key));
    assert.deepEqual(await openPrintLab(data.snapshot, key), original);
    assert.deepEqual((await send('ticket', bookingRequest)).data.order, order);
    assert.equal((await send('list', {}, cookie)).data.summary.active, 1);
    await send('logout', {}, cookie);
    assert.equal((await send('print-lab', {}, cookie)).status, 401);
});

test('WhatsApp opens a chat chooser with just the four visible ticket fields', () => {
    const url = new URL(whatsappDraft({
        ...booking(), name: 'Sam & दीप', report: 'C# & SQL', code: 'ABCD-1234-FFFF', price: 120, phone: '12345',
    }));
    assert.equal(url.origin, 'https://wa.me');
    assert.equal(url.pathname, '/');
    assert.deepEqual([...url.searchParams.keys()], ['text']);
    assert.equal(url.searchParams.get('text'), 'Ticket: ABCD-1234-FFFF\nName: Sam & दीप\nReport: C# & SQL\nCopies: 2');
    assert.equal(url.hash, '');
});

test('pasted WhatsApp details and older device tickets are only a shortcut for filling fields', () => {
    const ticket = { code: 'ABCD-1234-5678', name: 'Sam & दीप', report: 'C# lab', copies: '2' };
    const message = new URL(whatsappDraft(ticket)).searchParams.get('text');
    assert.deepEqual(pastedTicket(message), { code: ticket.code, name: ticket.name });
    assert.deepEqual(parseSharedTicket(message.replaceAll('\n', '\r\n')), { ...ticket, expires: undefined });
    const expires = '2027-01-02T10:00:00.000Z';
    assert.deepEqual(parseSharedTicket(message + '\nExpires: ' + expires), { ...ticket, expires });
    for (const input of [null, ticket.code, message + '\nPaid: yes', message.replace('ABCD', 'XX'), message.repeat(6)]) {
        assert.equal(parseSharedTicket(input), null);
    }
});

test('checking both fields is read-only and an invalid pair cannot authorize payment', async t => {
    const { send, signIn } = printDesk(t);
    const cookie = await signIn();
    const request = { ...booking(), name: 'Sam Rai' };
    const { data: { order } } = await send('book', request);
    const { id, code } = order;
    const pair = { code: code.toLowerCase().match(/.{4}/g).join(' '), name: '  SAM   rai ' };
    for (const invalid of [{ code }, { name: pair.name }, { ...pair, name: 'Sam' }, { ...pair, code: 'invalid' }]) {
        const response = await send('verify', invalid, cookie);
        assert.equal(response.status, 404);
        assert.equal(response.data.order, undefined);
        assert.equal((await send('redeem', { ...invalid, id, price: 100 }, cookie)).status, 409);
    }
    assert.equal((await send('redeem', { ...pair, id: id + 1, price: 100 }, cookie)).status, 409);
    const result = await send('verify', pair, cookie);
    assert.equal(result.status, 200);
    assert.equal(result.data.status, 'active');
    assert.equal(result.data.order.id, id);
    for (const field of ['code', 'request_key', 'requestId']) assert.ok(!(field in result.data.order));
    assert.deepEqual((await send('ticket', request)).data.order, order);
    await send('ready', { id }, cookie);
    assert.equal((await send('verify', pair, cookie)).data.status, 'ready');
    assert.equal((await send('redeem', { ...pair, id, price: 100 }, cookie)).status, 200);
    assert.equal((await send('verify', pair, cookie)).data.status, 'paid');
    assert.equal((await send('redeem', { ...pair, id, price: 90 }, cookie)).status, 409);
    assert.equal((await send('ticket', request)).data.order.price, 100);
});

test('ready, undo and payment update the student view, and only one payment can succeed', async t => {
    const { send, signIn } = printDesk(t);
    const cookie = await signIn();
    const request = booking();
    const { data: { order } } = await send('book', request);
    const { id, code } = order;
    assert.equal((await send('ready', { id }, cookie)).status, 200);
    assert.ok((await send('ticket', request)).data.order.ready);
    const ready = (await send('list', { filter: 'ready', search: code }, cookie)).data;
    assert.equal(ready.summary.ready, 1);
    assert.equal(ready.summary.copies, 0);
    assert.equal(ready.orders[0].id, id);
    assert.equal((await send('undo', { id }, cookie)).data.order.ready, null);
    const wrong = (code[0] === 'A' ? 'B' : 'A') + code.slice(1);
    assert.equal((await send('redeem', { id, name: order.name, code: wrong, price: 137 }, cookie)).status, 409);
    for (const price of [0, 1.5, 100001]) {
        assert.equal((await send('redeem', { id, name: order.name, code, price }, cookie)).status, 400);
    }
    const pickup = { id, name: order.name, code: code.toLowerCase().match(/.{4}/g).join('-'), price: 137 };
    const results = await Promise.all([send('redeem', pickup, cookie), send('redeem', pickup, cookie)]);
    assert.deepEqual(results.map(r => r.status).sort(), [200, 409]);
    assert.equal((await send('cancel', { id }, cookie)).status, 409);
    const paid = (await send('list', { filter: 'paid' }, cookie)).data;
    assert.equal(paid.summary.paisa, 12330);
    assert.equal(paid.summary.active, 0);
    assert.equal(paid.summary.paid, 1);
    assert.equal((await send('ticket', request)).data.order.price, 137);
});

test('cancelled and expired tickets stay out of the queue and cannot be redeemed', async t => {
    const { send, signIn, db } = printDesk(t);
    const cookie = await signIn();
    for (const filter of ['cancelled', 'expired']) {
        const { data: { order: { id, code, name } } } = await send('book', booking());
        if (filter === 'cancelled') assert.equal((await send('cancel', { id }, cookie)).status, 200);
        else db.prepare('UPDATE print_orders SET expires = 0 WHERE id = ?').run(id);
        assert.equal((await send('list', { filter }, cookie)).data.orders[0].id, id);
        assert.equal((await send('ready', { id }, cookie)).status, 409);
        assert.equal((await send('verify', { name, code }, cookie)).data.status, filter);
        assert.equal((await send('redeem', { id, name, code, price: 100 }, cookie)).status, 409);
    }
    assert.equal((await send('list', {}, cookie)).data.orders.length, 0);
});

test('invalid or cross-site submissions and missing configuration never issue a ticket', async t => {
    const { send, env, db } = printDesk(t);
    for (const values of [{ name: '  ' }, { report: 'x'.repeat(101) }, { copies: 11 }, { copies: 1.5 }, { requestId: '' }]) {
        assert.equal((await send('book', { ...booking(), ...values })).status, 400);
    }
    assert.equal((await send('book', 'bad json')).status, 400);
    assert.equal((await send('book', 'x'.repeat(4097))).status, 413);
    assert.equal((await send('book', booking(), '', { Origin: 'https://other.test' })).status, 403);
    assert.equal((await send('book', booking(), '', { 'Content-Type': 'text/plain' })).status, 403);
    delete env.ADMIN_DIGEST;
    assert.equal((await send('book', booking())).status, 503);
    assert.equal(db.prepare('SELECT COUNT(*) AS count FROM print_orders').get().count, 0);
});

test('login and booking limits are independent for classmates on the same network', async t => {
    const { send } = printDesk(t);
    for (let attempt = 0; attempt < 8; attempt++) assert.equal((await send('login')).status, 401);
    assert.equal((await send('login')).status, 429);
    assert.equal((await send('book', booking())).status, 200);
    assert.equal((await send('login', {}, '', { 'CF-Connecting-IP': '192.0.2.1' })).status, 401);
});

test('only an owner can import a Laravel order and a second import cannot reverse a payment', async t => {
    const { send, signIn } = printDesk(t);
    const created = Math.floor(Date.now() / 1000) - 3600;
    const order = {
        code: 'ABCD1234CAFE', name: "Sam's", report: 'Physics & chemistry', copies: 2, discount: 10,
        created, expires: created + 604800, ready: null, paid: null, price: null,
    };
    assert.equal((await send('import', order)).status, 401);
    const cookie = await signIn();
    for (const invalid of [{ code: 'wrong' }, { price: 100 }, { discount: 101 }, { expires: created - 1 }, { ready: -1 }]) {
        assert.equal((await send('import', { ...order, ...invalid }, cookie)).status, 400);
    }
    assert.deepEqual((await send('import', order, cookie)).data, { added: true });
    const list = (await send('list', {}, cookie)).data;
    assert.equal(list.summary.active, 1);
    assert.equal(list.orders[0].report, order.report);
    assert.equal((await send('redeem', { id: list.orders[0].id, name: order.name, code: order.code, price: 120 }, cookie)).status, 200);
    assert.deepEqual((await send('import', order, cookie)).data, { added: false });
    assert.equal((await send('import', { ...order, report: 'Different' }, cookie)).status, 409);
    const earlier = { ...order, code: 'FFEE00112233', price: 80, paid: created + 60, ready: created + 30 };
    assert.deepEqual((await send('import', earlier, cookie)).data, { added: true });
    const paid = (await send('list', { filter: 'paid' }, cookie)).data.orders;
    assert.deepEqual(paid.map(row => row.price), [120, 80]);
    assert.equal((await send('list', {}, cookie)).data.summary.active, 0);
    assert.equal((await send('ticket', { requestId: order.code })).status, 400);
});

test('a Laravel transfer reaches the same queue as new student tickets and closes its owner session', async t => {
    const { db, env, password, signIn, send } = printDesk(t);
    db.exec(`CREATE TABLE lab_prints (id, name, report, copies, code, discount_percent, created_at, expires_at, ready_at,
        redeemed_at, price_rupees, request_key);
        INSERT INTO lab_prints VALUES (1, 'Sam', 'Software lab', 1, 'A1B2C3D4E5F6', 10,
        datetime('now'), datetime('now', '+7 days'), NULL, NULL, NULL, 'local-only');`);
    const orders = readOrders(db);
    assert.equal(orders.length, 1);
    assert.ok(!('request_key' in orders[0]));
    const transport = (url, options) => api.fetch(new Request(url, options), env);
    await assert.rejects(transferOrders(origin, 'incorrect-password', orders, transport), /401/);
    assert.equal(db.prepare('SELECT COUNT(*) AS total FROM print_orders').get().total, 0);
    const first = await transferOrders(origin, password, orders, transport);
    assert.deepEqual(first, { imported: 1, existing: 0, open: 1 });
    assert.deepEqual(await transferOrders(origin, password, orders, transport), { imported: 0, existing: 1, open: 1 });
    assert.equal(db.prepare('SELECT COUNT(*) AS total FROM owner_sessions').get().total, 0);
    const cookie = await signIn();
    const before = await send('list', {}, cookie);
    assert.equal(before.data.orders.length, 1);
    const bookingResponse = await send('book', booking());
    assert.equal(bookingResponse.status, 200);
    const after = await send('list', {}, cookie);
    assert.equal(after.data.orders.length, 2);
    assert.equal(after.data.orders[0].id, bookingResponse.data.order.id);
});

test('browser requests keep owner credentials and order details on this site', async t => {
    const transport = t.mock.method(globalThis, 'fetch', async (url, options) => {
        assert.equal(url, '/api/prints/v1/login');
        assert.equal(options.mode, 'same-origin');
        assert.equal(options.redirect, 'error');
        assert.equal(options.credentials, 'same-origin');
        assert.equal(options.cache, 'no-store');
        assert.equal(options.referrerPolicy, 'no-referrer');
        return Response.json({ signedIn: true });
    });
    assert.deepEqual(await printApi('login', { username: 'sample', password: 'fixture' }), { signedIn: true });
    assert.equal(transport.mock.callCount(), 1);
});

test('a limited deploy token is checked only at Cloudflare and selects the active portfolio account', async () => {
    const token = crypto.randomUUID();
    const id = 'a'.repeat(32);
    const name = 'aayushmankoirala.com.np';
    const credentials = await zoneCredentials(token, async (url, options) => {
        assert.equal(url, 'https://api.cloudflare.com/client/v4/zones?name=' + name);
        assert.equal(options.redirect, 'error');
        assert.equal(options.headers.Authorization, 'Bearer ' + token);
        return Response.json({ success: true, result: [{ name, status: 'active', account: { id } }] });
    });
    assert.deepEqual(credentials, { CLOUDFLARE_ACCOUNT_ID: id, CLOUDFLARE_API_TOKEN: token });
});

test('the dashboard bundle accepts same-site bookings and keeps preview domains out of the queue', async t => {
    const source = dashboardBundle();
    assert.doesNotMatch(source, /^import |CLOUDFLARE_API_TOKEN|dashboard-login|owner-lock/m);
    const worker = (await import('data:text/javascript;base64,' + Buffer.from(source).toString('base64'))).default;
    const { env, signIn, send } = printDesk(t);
    const post = site => worker.fetch(new Request(site + '/api/prints/v1/book', {
        method: 'POST', headers: { Origin: site, 'Content-Type': 'application/json' }, body: JSON.stringify(booking()),
    }), env);
    assert.equal((await post('https://print.example.workers.dev')).status, 404);
    assert.equal((await post('https://aayushmankoirala.com.np')).status, 200);
    assert.equal((await send('list', {}, await signIn())).data.summary.active, 1);
});

test('the import checks for a private API before sending the dashboard login', async t => {
    const { env } = printDesk(t);
    await verifyPrintApi(1, async (url, options) => {
        assert.equal(url, 'https://aayushmankoirala.com.np/api/prints/v1/list');
        assert.equal(options.body, '{}');
        assert.equal(options.redirect, 'error');
        return api.fetch(new Request(url, options), env);
    });
    for (const response of [
        new Response('<h1>Sign in</h1>'),
        Response.json({ orders: [] }),
        Response.json({ error: 'Sign in to open the dashboard.' }, { status: 401 }),
        Response.json({ error: 'Sign in to open the dashboard.', orders: [] },
            { status: 401, headers: { 'Cache-Control': 'no-store' } }),
    ]) {
        await assert.rejects(verifyPrintApi(1, async () => response), /stopped before sign-in/);
    }
});

test('an inaccessible, ambiguous or incorrect zone stops deployment without revealing credentials', async () => {
    const token = crypto.randomUUID();
    const zone = { name: 'aayushmankoirala.com.np', status: 'active', account: { id: 'b'.repeat(32) } };
    for (const result of [[], [zone, zone], [{ ...zone, status: 'pending' }], [{ ...zone, name: 'other.test' }],
        [{ ...zone, account: {} }], [{ ...zone, account: { id: 'invalid' } }]]) {
        await assert.rejects(zoneCredentials(token, async () => Response.json({ success: true, result })), /No access/);
    }
    await assert.rejects(zoneCredentials(token, async () => new Response(token, { status: 403 })),
        error => error.message.includes('No access') && !error.message.includes(token));
    await assert.rejects(zoneCredentials('invalid', () => assert.fail('Do not send malformed credentials')), /Check/);
});

function printLab(t) {
    const desk = printDesk(t);
    const privateDb = new DatabaseSync(':memory:');
    t.after(() => privateDb.close());
    privateDb.exec(readFileSync(new URL('../../resources/cloudflare/print-lab.sql', import.meta.url), 'utf8'));
    desk.env.PRIVATE_DB = d1(privateDb);
    desk.env.DATABASE_PASSWORD = crypto.randomUUID();
    return { ...desk, privateDb };
}

const labels = ['One', 'Two', 'Three', 'Four', 'Five'];
const cells = ['001', '', 'X, Y', 'Example', ''];

test('CSV preview preserves blank cells, quotes and line breaks, and rejects the wrong table shape', () => {
    const csv = '\uFEFFOne,Two,Three,Four,Five\r\n001,,"X, Y","a ""quote""\nline",\r\n';
    assert.deepEqual(parseLabCsv(csv), { labels, rows: [['001', '', 'X, Y', 'a "quote"\nline', '']] });
    assert.throws(() => parseLabCsv(csv, [...labels].reverse()), /match/);
    assert.throws(() => parseLabCsv('A,B,C,D,E\n1,2,3\n'), /row 2/);
    assert.throws(() => parseLabCsv('A,B,C,D,E\n1,2,3,4,"'), /Unclosed/);
    assert.throws(() => parseLabCsv('A,B,C,D,E\n' + '1,2,3,4,5\n'.repeat(51)), /50/);
});

test('database access fails closed without a binding, owner session or independent database password', async t => {
    const { send, signIn, env } = printDesk(t);
    assert.equal((await send('database', { op: 'list' })).status, 401);
    const cookie = await signIn();
    assert.equal((await send('database', { op: 'list' }, cookie)).status, 503);
    env.PRIVATE_DB = env.DB;
    assert.equal((await send('database', { op: 'unlock' }, cookie)).status, 503);
    assert.equal((await send('list', {}, cookie)).status, 200);
});

test('five failed unlocks cause a timed block even across owner sessions and IP addresses', async t => {
    const { send, signIn, env, privateDb } = printLab(t);
    const cookie = await signIn();
    for (let i = 1; i <= 5; i++) {
        const response = await send('database', { op: 'unlock', password: crypto.randomUUID() }, cookie);
        assert.equal(response.status, i === 5 ? 429 : 403);
    }
    const valid = { op: 'unlock', password: env.DATABASE_PASSWORD };
    const blocked = await send('database', valid, await signIn(), { 'CF-Connecting-IP': '192.0.2.1' });
    assert.equal(blocked.status, 429);
    assert.ok(blocked.data.retryAfter > 0 && blocked.data.retryAfter <= 900);
    privateDb.exec('UPDATE lab_attempts SET expires = 0');
    assert.equal((await send('database', valid, cookie)).status, 200);
});

test('database keys are tied to one owner session, revocable and short-lived', async t => {
    const { send, signIn, env, privateDb } = printLab(t);
    const cookie = await signIn();
    assert.deepEqual((await send('database', { op: 'status' }, cookie)).data, { configured: true });
    const unlock = async () => (await send('database', { op: 'unlock', password: env.DATABASE_PASSWORD }, cookie)).data.key;
    const key = await unlock();
    assert.equal((await send('database', { op: 'list' }, cookie)).status, 403);
    assert.equal((await send('database', { op: 'list', key }, await signIn())).status, 403);
    assert.equal((await send('database', { op: 'lock', key }, cookie)).status, 200);
    assert.equal((await send('database', { op: 'list', key }, cookie)).status, 403);
    const expired = await unlock();
    privateDb.exec('UPDATE lab_sessions SET expires = 0');
    assert.equal((await send('database', { op: 'list', key: expired }, cookie)).status, 403);
    const last = await unlock();
    await send('logout', {}, cookie);
    assert.equal((await send('database', { op: 'list', key: last }, cookie)).status, 401);
});

test('import, edit, trash and restore preserve repeated rows and leave the booking database intact', async t => {
    const { send, signIn, db, env } = printLab(t);
    assert.equal((await send('book', booking())).status, 200);
    const before = db.prepare('SELECT * FROM print_orders').all();
    const cookie = await signIn();
    const { data: { key } } = await send('database', { op: 'unlock', password: env.DATABASE_PASSWORD }, cookie);
    const lab = (op, data = {}) => send('database', { op, key, ...data }, cookie);
    const data = { labels, rows: [cells, cells] };
    assert.equal((await lab('import', { labels, rows: [cells, ['bad']] })).status, 400);
    assert.equal((await lab('list')).data.labels, null);
    assert.deepEqual((await lab('import', data)).data, { added: 2, skipped: 0 });
    assert.equal((await lab('import', { ...data, labels: labels.slice().reverse() })).status, 409);
    const row = (await lab('list')).data.rows[0];
    assert.deepEqual(row.cells, cells);
    assert.equal((await lab('edit', { ...row, cells: ['New', '', '', '', ''] })).status, 200);
    assert.equal((await lab('delete', row)).status, 409);
    assert.equal((await lab('delete', { id: row.id, revision: 2 })).status, 200);
    assert.deepEqual((await lab('import', data)).data, { added: 0, skipped: 2 });
    assert.equal((await lab('list')).data.rows.length, 1);
    const removed = (await lab('list', { trash: true })).data.rows[0];
    assert.equal(removed.cells[0], 'New');
    assert.equal((await lab('restore', removed)).status, 200);
    const manual = { labels, rows: [cells], requestId: crypto.randomUUID() };
    assert.equal((await lab('add', manual)).data.added, 1);
    assert.equal((await lab('add', manual)).data.skipped, 1);
    assert.equal((await lab('list')).data.rows.length, 3);
    assert.deepEqual(db.prepare('SELECT * FROM print_orders').all(), before);
});
