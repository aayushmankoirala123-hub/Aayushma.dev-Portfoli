const normalizeName = name => name.trim().replace(/\s+/gu, ' ').normalize().toLowerCase();

export function pastedTicket(text) {
    const match = text.trim().match(/^Ticket: ([a-f\d -]+)\r?\nName: ([^\r\n]{1,40})(?:\r?\nReport: [^\r\n]+\r?\nCopies: \d+(?:\r?\nExpires: [^\r\n]+)?)?$/i);
    return match ? { code: match[1], name: match[2] } : null;
}

// The signed-in list supports exact codes and free-text matches, but never returns codes.
// Exclude text matches and retry with a different format if a title contains the code.
async function findByCode(request, filter, code) {
    const formatted = code.match(/.{4}/g).join('-');
    for (const search of [formatted, code]) {
        const { orders, more } = await request('list', { filter, search });
        const matches = orders.filter(order =>
            !(order.name + ' ' + order.report).toUpperCase().includes(search));
        if (matches.length === 1 && !more) return matches[0];
        if (!orders.length) return null;
    }
    throw new Error('Could not confirm an exact code. Check the booking list before proceeding.');
}

export async function checkTicket(request, input, name, selectedId) {
    const code = input.replace(/[- ]/g, '').toUpperCase();
    if (!/^[A-F0-9]{12}$/.test(code)) throw new Error('Enter all 12 characters of the ticket code.');
    if (!name.trim()) throw new Error('Enter the name on the ticket.');

    for (const filter of ['active', 'ready', 'paid', 'cancelled', 'expired']) {
        const order = await findByCode(request, filter, code);
        if (!order) continue;
        if (normalizeName(order.name) !== normalizeName(name)) throw new Error('The name does not match this code.');
        if (filter === 'paid') throw new Error('Already redeemed. Do not collect payment again.');
        if (filter === 'cancelled') throw new Error('This ticket was cancelled.');
        if (filter === 'expired') throw new Error('This ticket has expired.');
        if (selectedId && order.id !== selectedId) throw new Error('This code belongs to a different booking.');
        return { order, code };
    }
    throw new Error('Ticket not found. Check the code and try again.');
}
