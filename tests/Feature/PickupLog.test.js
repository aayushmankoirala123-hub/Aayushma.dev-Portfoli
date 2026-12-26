import assert from 'node:assert/strict';
import { createCipheriv, pbkdf2Sync, randomBytes } from 'node:crypto';
import test from 'node:test';
import { pickupLog } from '../../resources/js/pickup-log.js';

const ticket = { code: '1234-ABCD-9876', name: 'Test Student', report: 'Practice lab', copies: '2' };

// Independent test credentials and records, never the owner's real password or orders.
const credentials = { username: 'practice', password: crypto.randomUUID() };
function seal(password, bytes) {
    const salt = randomBytes(16);
    const iv = randomBytes(12);
    const key = pbkdf2Sync(password, salt, 600000, 32, 'sha256');
    const cipher = createCipheriv('aes-256-gcm', key, iv);
    const data = Buffer.concat([cipher.update(bytes), cipher.final(), cipher.getAuthTag()]);
    return { salt: salt.toString('base64'), iv: iv.toString('base64'), data: data.toString('base64') };
}
const sealedKey = seal(credentials.username + '\0' + credentials.password, randomBytes(32));

function device() {
    const storage = {
        data: null,
        getItem() { return this.data; },
        setItem(name, value) { this.data = value; },
    };
    const locks = { request: (name, task) => task() };
    return { storage, log: pickupLog(storage, locks, sealedKey), reload: () => pickupLog(storage, locks, sealedKey) };
}

test('a new browser requires the owner login even if someone asks to create a log', async () => {
    const { storage, log } = device();
    for (const input of [
        { password: credentials.password },
        { ...credentials, password: crypto.randomUUID(), create: true },
        { ...credentials, username: 'another-user' },
    ]) {
        await assert.rejects(log.request('login', input), /username and password/);
        await assert.rejects(log.request('list'), { status: 401 });
        assert.equal(storage.data, null);
    }
    await log.request('login', { ...credentials, username: ' Practice ' });
    assert.equal((await log.request('list')).summary.active, 0);
    assert.equal(JSON.parse(storage.data).version, 2);
});

test('a locked phone log has no readable orders and reopens with the owner login', async () => {
    const { log, storage, reload } = device();
    const { password } = credentials;
    await assert.rejects(log.request('list'), { status: 401 });
    await log.request('login', credentials);
    await log.request('add', ticket);
    assert.equal(log.needsMigration(), false);
    for (const secret of [password, ticket.name, ticket.report, ticket.code]) assert.ok(!storage.data.includes(secret));
    await log.request('logout');
    await assert.rejects(log.request('list'), { status: 401 });
    const other = reload();
    const previous = storage.data;
    await assert.rejects(other.request('login', { ...credentials, password: crypto.randomUUID() }), /username and password/);
    assert.equal(storage.data, previous);
    await other.request('login', credentials);
    const { orders } = await other.request('list', { search: ticket.code });
    assert.equal(orders[0].name, ticket.name);
    assert.ok(!('code' in orders[0]));
});

test('an old pickup log needs its old passphrase only once, without losing orders', async () => {
    const { storage, log, reload } = device();
    const previousPassword = crypto.randomUUID();
    const orders = [{ ...ticket, id: 1, expires: Math.floor(Date.now() / 1000) + 1000 }];
    const original = JSON.stringify(seal(previousPassword, Buffer.from(JSON.stringify(orders))));
    storage.data = original;
    assert.equal(log.needsMigration(), true);
    await assert.rejects(log.request('login', { ...credentials, previousPassword: 'wrong' }), /previous/);
    await assert.rejects(log.request('login', { ...credentials, username: 'someone', previousPassword }), /username/);
    assert.equal(storage.data, original);
    await log.request('login', { ...credentials, previousPassword });
    assert.equal(log.needsMigration(), false);
    const other = reload();
    await other.request('login', credentials);
    assert.equal((await other.request('list')).orders[0].report, ticket.report);
});

test('locking during login and unreadable browser data never overwrite the log', async () => {
    const { storage, log } = device();
    const pending = log.request('login', credentials);
    log.lock();
    await assert.rejects(pending, { status: 401 });
    assert.equal(storage.data, null);
    storage.data = 'null';
    await assert.rejects(log.request('login', credentials), /could not be read/);
    assert.equal(storage.data, 'null');
});

test('manual entry rejects duplicate and expired codes, and records a single discounted pickup', async () => {
    const { log } = device();
    await log.request('login', credentials);
    await assert.rejects(log.request('add', { ...ticket, expires: 1 }), /expiry/);
    const { order: { id } } = await log.request('add', ticket);
    await assert.rejects(log.request('add', ticket), /already/);
    await log.request('ready', { id });
    assert.equal((await log.request('list', { filter: 'ready' })).summary.ready, 1);
    await log.request('undo', { id });
    await assert.rejects(log.request('redeem', { id, price: 137, code: 'wrong' }), /match/);
    const payment = { id, price: 137, code: ticket.code };
    await log.request('redeem', payment);
    await assert.rejects(log.request('redeem', payment), /no longer active/);
    const { summary } = await log.request('list');
    assert.equal(summary.paisa, 12330);
    assert.equal(summary.active, 0);
});
