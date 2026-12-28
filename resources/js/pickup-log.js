import offer from '../../config/lab_prints.json' with { type: 'json' };
import ownerLock from './owner-lock.json' with { type: 'json' };

// In-person mode keeps a separate, encrypted log in each browser.
// The passphrase never goes to the server. Only the unlocked tab holds the key.
const storageName = 'aayushman.pickups.v1';
const encoder = new TextEncoder();
const normalizeCode = value => value.toUpperCase().replace(/[- ]/g, '');
const normalizeName = value => typeof value === 'string' ? value.trim().replace(/\s+/gu, ' ').toLowerCase() : '';

function matchesTicket(order, input) {
    return typeof input.code === 'string' && normalizeCode(input.code) === order.code
        && normalizeName(input.name) === normalizeName(order.name);
}
const random = length => crypto.getRandomValues(new Uint8Array(length));
const unpack = value => Uint8Array.from(atob(value), char => char.charCodeAt(0));

function pack(bytes) {
    let binary = '';
    for (let i = 0; i < bytes.length; i += 16384) {
        binary += String.fromCharCode(...bytes.subarray(i, i + 16384));
    }
    return btoa(binary);
}

function materialFor(password) {
    return crypto.subtle.importKey('raw', encoder.encode(password), 'PBKDF2', false, ['deriveKey']);
}

function keyFor(material, salt) {
    return crypto.subtle.deriveKey(
        { name: 'PBKDF2', hash: 'SHA-256', iterations: 600000, salt },
        material, { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt'],
    );
}

function category(order, now) {
    if (order.cancelled) return 'cancelled';
    if (order.paid) return 'paid';
    if (order.expires <= now) return 'expired';
    return order.ready ? 'ready' : 'active';
}

function list(orders, { filter = 'active', page = 0, search = '' }, now) {
    const summary = { active: 0, ready: 0, copies: 0, paisa: 0 };
    const midnight = Math.floor((now + 20700) / 86400) * 86400 - 20700;
    const matches = orders.filter(order => {
        const status = category(order, now);
        if (status === 'active' || status === 'ready') summary.active++;
        if (status === 'active') summary.copies += order.copies;
        if (status === 'ready') summary.ready++;
        if (order.paid >= midnight) summary.paisa += order.price * (100 - order.discount);
        return status === filter && (order.code === normalizeCode(search) ||
            (order.name + ' ' + order.report).toLowerCase().includes(search.toLowerCase()));
    });
    const start = page * 20;
    return { summary, now, more: matches.length > start + 20,
        orders: matches.slice(start, start + 20).map(({ code, ...order }) => order) };
}

function change(orders, action, input, now) {
    if (action === 'add') {
        const code = normalizeCode(input.code);
        const name = input.name.trim();
        const report = input.report.trim();
        const copies = Number(input.copies);
        if (!/^[0-9A-F]{12}$/.test(code)) throw new Error('Check the 12 characters on the ticket.');
        if (!name || !report || name.length > 40 || report.length > 100 ||
            !Number.isInteger(copies) || copies < 1 || copies > offer.max_copies) throw new Error('Check the name, report and copies.');
        if (orders.some(order => order.code === code)) throw new Error('That ticket is already in this log. Search for its code.');
        const expires = input.expires ?? now + offer.valid_days * 86400;
        if (!Number.isSafeInteger(expires) || expires <= now || expires > now + offer.valid_days * 86400 + 300) throw new Error('Check the expiry on the original ticket.');
        const order = { id: orders.length + 1, name, report, copies, code, created: now, expires, discount: offer.discount_percent };
        orders.unshift(order);
        return order;
    }
    const order = orders.find(order => order.id === input.id);
    if (!order || !['active', 'ready'].includes(category(order, now))) throw new Error('This ticket is no longer active.');
    if (action === 'ready') order.ready = now;
    else if (action === 'undo') order.ready = null;
    else if (action === 'cancel') order.cancelled = now;
    else if (action === 'redeem') {
        if (!matchesTicket(order, input)) throw new Error('The name and code do not match this ticket.');
        if (!Number.isInteger(input.price) || input.price < 1 || input.price > 100000) throw new Error('Check the original price.');
        order.price = input.price;
        order.paid = now;
    } else throw new Error('Unknown action.');
    return order;
}

function decrypt(record, key) {
    return crypto.subtle.decrypt({ name: 'AES-GCM', iv: unpack(record.iv) }, key, unpack(record.data));
}

// The published file holds a random key encrypted for the owner. It contains no orders.
// Even on a new device, both credentials must open it before we can create a local log.
async function ownerMaterial({ username, password }, sealedKey) {
    const name = typeof username === 'string' ? username.trim().toLowerCase() : '';
    const invalid = new Error('Check your username and password.');
    if (!name || name.includes('\0') || typeof password !== 'string' || !password) throw invalid;
    try {
        const passwordKey = await keyFor(await materialFor(name + '\0' + password), unpack(sealedKey.salt));
        const bytes = new Uint8Array(await decrypt(sealedKey, passwordKey));
        return await materialFor(pack(bytes));
    } catch {
        throw invalid;
    }
}

// A backup from another browser has its own salt. Only the signed-in owner can read it.
async function openBackup(file, material) {
    try {
        const record = JSON.parse(file);
        if (record.version !== 2 || unpack(record.salt).length !== 16 || unpack(record.iv).length !== 12) throw new Error();
        const key = await keyFor(material, unpack(record.salt));
        const buffer = await decrypt(record, key);
        const orders = JSON.parse(new TextDecoder().decode(buffer));
        if (!Array.isArray(orders) || !orders.every(validOrder)) throw new Error();
        return orders;
    } catch {
        throw new Error('Choose an encrypted pickup backup from this account. No tickets were changed.');
    }
}

function validOrder(order) {
    const date = value => Number.isSafeInteger(value) && value > 0 && value < 8640000000000;
    return typeof order?.code === 'string' && /^[0-9A-F]{12}$/.test(order.code)
        && typeof order.name === 'string' && order.name.trim() && [...order.name].length <= 40
        && typeof order.report === 'string' && order.report.trim() && [...order.report].length <= 100
        && Number.isSafeInteger(order.copies) && order.copies > 0
        && Number.isInteger(order.discount) && order.discount >= 0 && order.discount <= 100
        && date(order.created) && date(order.expires) && (order.ready == null || date(order.ready))
        && (order.cancelled == null || date(order.cancelled))
        && (order.paid == null ? order.price == null : date(order.paid) && order.cancelled == null
            && Number.isInteger(order.price) && order.price >= 1 && order.price <= 100000);
}

// Preserve the current device's payments and IDs. Never replace a ticket by restoring an older copy.
function mergeOrders(orders, incoming) {
    const known = new Set(orders.map(order => order.code));
    const before = orders.length;
    for (const ticket of incoming) {
        if (known.has(ticket.code)) continue;
        known.add(ticket.code);
        orders.push({ ...ticket, id: orders.length + 1 });
    }
    const added = orders.length - before;
    if (added) orders.sort((a, b) => b.created - a.created);
    return { added, skipped: incoming.length - added };
}

export function pickupLog(storage, locks, sealedKey = ownerLock) {
    let key;
    let material;
    let version = 0;
    function readRecord() {
        const stored = storage.getItem(storageName);
        if (stored === null) return null;
        try {
            const record = JSON.parse(stored);
            if (record?.salt && record.iv && record.data && (record.version === 2 || !('version' in record))) return record;
        } catch {
            // Never replace a damaged record with an empty one.
        }
        throw new Error('This pickup log could not be read. Keep your browser data intact.');
    }
    const needsMigration = () => {
        const record = readRecord();
        return Boolean(record && !record.version);
    };
    const lock = () => { key = material = null; version++; };
    const locked = () => Object.assign(new Error('Unlock this browser’s pickup log.'), { status: 401 });

    async function save(orders, salt, secret, current) {
        const iv = random(12);
        const bytes = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, secret, encoder.encode(JSON.stringify(orders)));
        if (current !== version) throw locked();
        try {
            storage.setItem(storageName, JSON.stringify({ version: 2, salt: pack(salt), iv: pack(iv), data: pack(new Uint8Array(bytes)) }));
        } catch {
            throw new Error('The change could not be saved. Check free space and browser storage permissions.');
        }
    }

    // Serialize writes so two tabs cannot record the same pickup twice.
    async function request(action, input = {}) {
        if (action === 'logout') return lock();
        if (!key && action !== 'login') throw locked();
        const current = version;
        return locks.request(storageName, async () => {
            const record = readRecord();
            const migrating = record && !record.version;
            if (action !== 'login' && (!record || migrating)) throw locked();
            const salt = record && !migrating ? unpack(record.salt) : random(16);
            const owner = action === 'login' ? await ownerMaterial(input, sealedKey) : material;
            const secret = action === 'login' ? await keyFor(owner, salt) : key;
            if (version !== current || !secret) throw locked();
            let orders = [];
            if (record) {
                try {
                    const readKey = migrating ? await keyFor(await materialFor(input.previousPassword), unpack(record.salt)) : secret;
                    const buffer = await decrypt(record, readKey);
                    orders = JSON.parse(new TextDecoder().decode(buffer));
                    if (!Array.isArray(orders)) throw new Error();
                } catch {
                    throw new Error(migrating
                        ? 'Check your previous pickup log passphrase. Your tickets are unchanged.'
                        : 'Unable to open the saved log. Your tickets are unchanged.');
                }
            }
            if (version !== current) throw locked();
            if (action === 'login') {
                if (!record || migrating) await save(orders, salt, secret, current);
                key = secret;
                material = owner;
                return;
            }
            const now = Math.floor(Date.now() / 1000);
            if (action === 'list') return list(orders, input, now);
            if (action === 'verify') {
                const order = orders.find(item => matchesTicket(item, input));
                if (!order) throw new Error('No matching ticket in this device log.');
                return { order, status: category(order, now), now };
            }
            if (action === 'backup') {
                return JSON.stringify({ version: 2, salt: record.salt, iv: record.iv, data: record.data });
            }
            if (action === 'import') {
                const incoming = await openBackup(input.file, owner);
                if (version !== current) throw locked();
                const result = mergeOrders(orders, incoming);
                if (result.added) await save(orders, salt, secret, current);
                return result;
            }
            const order = change(orders, action, input, now);
            await save(orders, salt, secret, current);
            return { order, now };
        });
    }
    return { needsMigration, request, lock };
}
