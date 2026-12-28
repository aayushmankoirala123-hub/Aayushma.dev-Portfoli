// No phone number, private lookup reference, payment information or automatic send.
export function whatsappDraft({ code, name, report, copies }) {
    const message = ['Ticket: ' + code, 'Name: ' + name, 'Report: ' + report, 'Copies: ' + copies].join('\n');
    return 'https://wa.me/?text=' + encodeURIComponent(message);
}

// Pasted text is a typing shortcut. The dashboard always asks the database for the actual order.
export function parseSharedTicket(text) {
    if (typeof text !== 'string' || text.length > 500) return null;
    const match = text.trim().replace(/\r\n?/g, '\n').match(
        /^Ticket: ([\dA-F -]{12,20})\nName: (.{1,40})\nReport: (.{1,100})\nCopies: (\d+)(?:\nExpires: (\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.000Z))?$/i
    );
    if (!match) return null;
    const [, code, name, report, copies, expires] = match;
    if (code.replace(/[- ]/g, '').length !== 12 || !name.trim() || !report.trim()) return null;
    return { code, name, report, copies, expires };
}

export function setupTicketShare(ticket) {
    const options = document.getElementById('share-options');
    if (!options) return;
    document.getElementById('choose-chat').addEventListener('click', () => {
        if (options.hidden || !options.open || document.getElementById('online-ticket')?.hidden) return;
        const code = document.getElementById('ticket-code').textContent.trim();
        if (!/^[A-F0-9]{4}(-[A-F0-9]{4}){2}$/.test(code)) return;
        const text = field => ticket.querySelector('[data-' + field + ']').textContent.trim().replace(/\s+/g, ' ');
        const link = whatsappDraft({ code, name: text('name'), report: text('report'), copies: text('copies') });
        window.open(link, '_blank', 'noopener,noreferrer');
    });
}
