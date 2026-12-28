export function pastedTicket(text) {
    const match = text.trim().match(/^Ticket: ([a-f\d -]+)\r?\nName: ([^\r\n]{1,40})(?:\r?\nReport: [^\r\n]+\r?\nCopies: \d+(?:\r?\nExpires: [^\r\n]+)?)?$/i);
    return match ? { code: match[1], name: match[2] } : null;
}

// Use a single exact lookup. Searching report titles could accidentally match a code in the text.
export async function checkTicket(request, input, name, selectedId) {
    const code = input.replace(/[- ]/g, '').toUpperCase();
    if (!/^[A-F0-9]{12}$/.test(code)) throw new Error('Enter all 12 characters of the ticket code.');
    if (!name.trim()) throw new Error('Enter the name on the ticket.');

    const { status, order } = await request('verify', { code, name });
    if (status === 'paid') throw new Error('Already redeemed. Do not collect payment again.');
    if (status === 'cancelled') throw new Error('This ticket was cancelled.');
    if (status === 'expired') throw new Error('This ticket has expired.');
    if (!order || !['active', 'ready'].includes(status)) throw new Error('No matching ticket. Check the full name and code.');
    if (selectedId && order.id !== selectedId) throw new Error('This code belongs to a different booking.');
    return { order, code };
}
