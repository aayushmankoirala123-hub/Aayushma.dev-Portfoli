import offer from '../../config/lab_prints.json' with { type: 'json' };

// In-person mode keeps a separate, encrypted log in each browser.
// The passphrase never goes to the server. Only the unlocked tab holds the key.
const storageName = 'aayushman.pickups.v1';
const encoder = new TextEncoder();
const normalizeCode = value => value.toUpperCase().replace(/[- ]/g, '');
const random = length => crypto.getRandomValues(new Uint8Array(length));
const unpack = value => Uint8Array.from(atob(value), char => char.charCodeAt(0));

function pack(bytes) {
    let binary = '';
    for (let i = 0; i < bytes.length; i += 16384) {
        binary += String.fromCharCode(...bytes.subarray(i, i + 16384));
    }
    return btoa(binary);
}

async function keyFor(password, salt) {
    const material = await crypto.subtle.importKey('raw', encoder.encode(password), 'PBKDF2', false, ['deriveKey']);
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
        const expires = input.expires || now + offer.valid_days * 86400;
        if (expires <= now || expires > now + offer.valid_days * 86400 + 300) throw new Error('Check the expiry on the original ticket.');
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
        if (normalizeCode(input.code) !== order.code) throw new Error('The code does not match this ticket.');
        if (!Number.isInteger(input.price) || input.price < 1 || input.price > 100000) throw new Error('Check the original price.');
        order.price = input.price;
        order.paid = now;
    } else throw new Error('Unknown action.');
    return order;
}

export function pickupLog(storage, locks) {
    let key;
    let version = 0;
    const exists = () => storage.getItem(storageName) !== null;
    const lock = () => { key = null; version++; };
    const locked = () => Object.assign(new Error('Unlock this browser’s pickup log.'), { status: 401 });

    async function save(orders, salt, secret, current) {
        const iv = random(12);
        const bytes = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, secret, encoder.encode(JSON.stringify(orders)));
        if (current !== version) throw locked();
        try {
            storage.setItem(storageName, JSON.stringify({ salt: pack(salt), iv: pack(iv), data: pack(new Uint8Array(bytes)) }));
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
            const record = JSON.parse(storage.getItem(storageName));
            const salt = record ? unpack(record.salt) : random(16);
            if (!record && (action !== 'login' || !input.create)) throw new Error('No pickup log found. Reload to set up this device.');
            if (action === 'login' && input.password.trim().length < 12) throw new Error('Use at least 12 characters.');
            const secret = action === 'login' ? await keyFor(input.password, salt) : key;
            if (version !== current || !secret) throw locked();
            let orders = [];
            if (record) {
                try {
                    const buffer = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: unpack(record.iv) }, secret, unpack(record.data));
                    orders = JSON.parse(new TextDecoder().decode(buffer));
                } catch {
                    throw new Error('Unable to unlock this log. Check your passphrase.');
                }
            }
            if (version !== current) throw locked();
            if (action === 'login') {
                if (!record) await save([], salt, secret, current);
                key = secret;
                return;
            }
            const now = Math.floor(Date.now() / 1000);
            if (action === 'list') return list(orders, input, now);
            const order = change(orders, action, input, now);
            await save(orders, salt, secret, current);
            return { order, now };
        });
    }
    return { exists, request, lock };
}
