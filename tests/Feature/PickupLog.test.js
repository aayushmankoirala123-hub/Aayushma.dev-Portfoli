import assert from 'node:assert/strict';
import test from 'node:test';
import { pickupLog } from '../../resources/js/pickup-log.js';

const ticket = { code: '1234-ABCD-9876', name: 'Test Student', report: 'Practice lab', copies: '2' };

function device() {
    const storage = {
        data: null,
        getItem() { return this.data; },
        setItem(name, value) { this.data = value; },
    };
    const locks = { request: (name, task) => task() };
    return { storage, log: pickupLog(storage, locks), reload: () => pickupLog(storage, locks) };
}

test('a locked phone log has no readable orders and opens again with its own passphrase', async () => {
    const { log, storage, reload } = device();
    const password = crypto.randomUUID();
    assert.equal(log.exists(), false);
    await assert.rejects(log.request('list'), { status: 401 });
    await assert.rejects(log.request('login', { password: 'short', create: true }), /12 characters/);
    await log.request('login', { password, create: true });
    await log.request('add', ticket);
    assert.equal(log.exists(), true);
    for (const secret of [password, ticket.name, ticket.report, ticket.code]) assert.ok(!storage.data.includes(secret));
    await log.request('logout');
    await assert.rejects(log.request('list'), { status: 401 });
    const other = reload();
    const previous = storage.data;
    await assert.rejects(other.request('login', { password: crypto.randomUUID() }), /Unable to unlock/);
    assert.equal(storage.data, previous);
    await other.request('login', { password });
    const { orders } = await other.request('list', { search: ticket.code });
    assert.equal(orders[0].name, ticket.name);
    assert.ok(!('code' in orders[0]));
});

test('manual entry rejects duplicate and expired codes, and records a single discounted pickup', async () => {
    const { log } = device();
    await log.request('login', { password: crypto.randomUUID(), create: true });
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
