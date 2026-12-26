import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { DatabaseSync } from 'node:sqlite';
import test from 'node:test';
import offer from '../../config/lab_prints.json' with { type: 'json' };
import api from '../../resources/cloudflare/print-api.js';

const schema = readFileSync(new URL('../../resources/cloudflare/schema.sql', import.meta.url), 'utf8');
const origin = 'https://portfolio.test';

function booking() {
    return { requestId: crypto.randomUUID(), name: 'Sam', report: 'Database lab 4', copies: 2 };
}

// Run the Worker's SQL against a fresh SQLite database for each test, without a Cloudflare account.
function printDesk(t) {
    const db = new DatabaseSync(':memory:');
    t.after(() => db.close());
    db.exec(schema);
    const env = {
        ADMIN_KEY: crypto.randomUUID(),
        DB: {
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
        },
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
        const result = await send('login', { username: offer.owner_username, password: env.ADMIN_KEY });
        assert.equal(result.status, 200);
        assert.match(result.cookie, /Secure; HttpOnly; SameSite=Strict/);
        return result.cookie.split(';')[0];
    }
    return { db, env, send, signIn };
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
    const { send, signIn, db, env } = printDesk(t);
    const { data: { order } } = await send('book', booking());
    for (const action of ['list', 'ready', 'undo', 'cancel', 'redeem']) {
        assert.equal((await send(action, order)).status, 401);
    }
    for (const credentials of [
        { username: offer.owner_username, password: 'incorrect' },
        { password: env.ADMIN_KEY },
        { username: 'another-user', password: env.ADMIN_KEY },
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
    assert.equal((await send('redeem', { id, code: wrong, price: 137 }, cookie)).status, 409);
    for (const price of [0, 1.5, 100001]) {
        assert.equal((await send('redeem', { id, code, price }, cookie)).status, 400);
    }
    const pickup = { id, code: code.toLowerCase().match(/.{4}/g).join('-'), price: 137 };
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
        const { data: { order: { id, code } } } = await send('book', booking());
        if (filter === 'cancelled') assert.equal((await send('cancel', { id }, cookie)).status, 200);
        else db.prepare('UPDATE print_orders SET expires = 0 WHERE id = ?').run(id);
        assert.equal((await send('list', { filter }, cookie)).data.orders[0].id, id);
        assert.equal((await send('ready', { id }, cookie)).status, 409);
        assert.equal((await send('redeem', { id, code, price: 100 }, cookie)).status, 409);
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
    delete env.ADMIN_KEY;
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
