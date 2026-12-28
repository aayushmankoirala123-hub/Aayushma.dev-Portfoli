import { clearTicketImage, prepareTicketImage } from './ticket-image.js';
import { nepalTime, printApi, rupees } from './print-service.js';

export function setupPrintRequest(form, ticket) {
    const get = id => document.getElementById(id);
    const start = get('online-booking');
    const view = get('online-ticket');
    const error = get('booking-error');
    const message = get('ticket-message');
    const submit = form.querySelector('button[type="submit"]');
    const latest = get('latest-ticket');
    const refresh = get('refresh-ticket');
    const copy = view.querySelector('[data-copy]');
    const inPerson = form.hasAttribute('data-pickup-days');
    const share = get('share-options');
    const buttonText = submit.querySelector('span').textContent;
    const key = 'aayushman.order-reference';
    let reference = '';
    let pending = '';
    let loading = false;
    let revision = 0;
    let ticketDetails = '';

    get('share-ticket')?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(ticketDetails);
            message.textContent = 'Ticket copied. Paste it into a message to Aayushman.';
        } catch {
            message.classList.add('whitespace-pre-line', 'select-all');
            message.textContent = ticketDetails;
        }
    });

    // Store just an unguessable lookup reference in this tab, never personal details or a price.
    function remember(id) {
        reference = id;
        latest.hidden = !id;
        try {
            if (id) sessionStorage.setItem(key, id);
            else sessionStorage.removeItem(key);
        } catch {
            // A student can still save the image in private browsing.
        }
    }

    function show({ order, now }) {
        const status = inPerson ? 'Show in class' : order.paid ? 'Paid' : order.cancelled ? 'Cancelled' :
            order.expires <= now ? 'Expired' : order.ready ? 'Ready for pickup' : 'In the print queue';
        get('ticket-heading').textContent = status === 'In the print queue' ? 'Booking received!' : status;
        get('ticket-note').textContent = inPerson ? 'Save this ticket. Your order starts when you show me the code in class.' : order.paid
            ? 'Paid ' + rupees(order.price * (100 - order.discount)) + '. Thank you!'
            : order.cancelled || order.expires <= now
                ? 'This ticket is no longer active.'
                : 'Your order is in my dashboard. Save this ticket and show it at pickup.';
        for (const field of ['name', 'report', 'copies']) {
            ticket.querySelector('[data-' + field + ']').textContent = order[field];
        }
        const code = order.code.match(/.{4}/g).join('-');
        get('ticket-code').textContent = code;
        if (inPerson) {
            ticketDetails = ['Ticket: ' + code, 'Name: ' + order.name, 'Report: ' + order.report,
                'Copies: ' + order.copies, 'Expires: ' + new Date(order.expires * 1000).toISOString()].join('\n');
        }
        copy.dataset.copy = code;
        copy.hidden = Boolean(order.paid || order.cancelled || order.expires <= now);
        if (share) {
            share.open = false;
            share.hidden = copy.hidden;
        }
        get('copy-status').textContent = '';
        ticket.dataset.kind = order.paid ? 'receipt' : 'ticket';
        ticket.querySelector('[data-ticket-title]').textContent = 'Lab print ' + ticket.dataset.kind;
        ticket.querySelector('[data-payment]').hidden = !order.paid;
        if (order.paid) {
            ticket.querySelector('[data-original]').textContent = rupees(order.price * 100);
            ticket.querySelector('[data-offer]').textContent = order.discount + '% off';
            ticket.querySelector('[data-saving]').textContent = '− ' + rupees(order.price * order.discount);
            ticket.querySelector('[data-due]').textContent = rupees(order.price * (100 - order.discount));
        }
        ticket.querySelector('[data-discount]').textContent = order.discount + '% off';
        ticket.querySelector('[data-status]').textContent = status;
        const dateLabel = order.paid ? 'Paid ' : order.cancelled ? 'Cancelled ' : order.expires <= now ? 'Expired ' : 'Valid until ';
        ticket.querySelector('[data-date]').textContent = dateLabel + nepalTime(order.paid || order.cancelled || order.expires) + ' Nepal time';
        message.textContent = '';
        start.hidden = true;
        view.hidden = false;
        clearTicketImage();
        prepareTicketImage(ticket).catch(() => {
            message.textContent = 'Use Print / Save PDF or take a screenshot to keep this ticket.';
        });
    }

    async function loadTicket() {
        if (loading || !reference) return;
        loading = true;
        latest.disabled = refresh.disabled = true;
        const current = revision;
        const id = reference;
        const wasHidden = view.hidden;
        try {
            const result = await printApi('ticket', { requestId: id });
            if (current !== revision || id !== reference || (!wasHidden && view.hidden)) return;
            pending = '';
            show(result);
            if (wasHidden) get('ticket-heading').focus();
            else message.textContent = 'Status updated.';
        } catch (err) {
            if (current !== revision) return;
            if (err.status === 404) remember('');
            (view.hidden ? error : message).textContent = err.message;
        } finally {
            if (current === revision) {
                loading = false;
                latest.disabled = refresh.disabled = false;
            }
        }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (loading || start.hidden) return;
        const data = new FormData(form);
        const name = data.get('name').trim();
        const report = data.get('report').trim();
        if (!name || !report) {
            error.textContent = 'Enter both a name and a report title.';
            return;
        }

        // An in-person reference is never a confirmation of an online order.
        // Never fall back to this mode if a real booking request times out.
        if (inPerson) {
            const now = Math.floor(Date.now() / 1000);
            const code = Array.from(crypto.getRandomValues(new Uint8Array(6)),
                byte => byte.toString(16).padStart(2, '0')).join('').toUpperCase();
            show({ now, order: {
                name, report, copies: Number(data.get('copies')), code,
                discount: Number(form.dataset.offer), expires: now + Number(form.dataset.pickupDays) * 86400,
            } });
            get('ticket-heading').focus();
            return;
        }

        // Keep the same ID if the connection drops after the database has written the order.
        const current = revision;
        pending ||= crypto.randomUUID();
        loading = true;
        submit.disabled = true;
        submit.querySelector('span').textContent = 'Booking…';
        error.textContent = '';
        remember(pending);
        try {
            const result = await printApi('book', { name, report, copies: Number(data.get('copies')), requestId: pending });
            if (current !== revision) return;
            pending = '';
            show(result);
            get('ticket-heading').focus({ preventScroll: true });
            window.scrollTo({ top: 0, behavior: 'instant' });
        } catch (err) {
            if (current !== revision) return;
            error.textContent = err.message;
            if (err.status === 400 || err.status === 429) remember('');
        } finally {
            if (current === revision) {
                loading = false;
                submit.disabled = false;
                submit.querySelector('span').textContent = buttonText;
            }
        }
    });

    function returnToForm(forget, focus = true) {
        revision++;
        loading = latest.disabled = refresh.disabled = submit.disabled = false;
        submit.querySelector('span').textContent = buttonText;
        if (forget) remember('');
        pending = '';
        form.reset();
        error.textContent = '';
        clearTicketImage();
        ticket.querySelectorAll('dd, #ticket-code, [data-status], [data-date]').forEach(el => { el.textContent = ''; });
        if (share) share.open = false;
        copy.dataset.copy = ticketDetails = get('copy-status').textContent = '';
        get('ticket-note').textContent = message.textContent = '';
        start.hidden = false;
        view.hidden = true;
        if (focus) form.elements.namedItem('name').focus();
    }

    function restoreLatest() {
        if (inPerson) return;
        try {
            reference = sessionStorage.getItem(key) || '';
        } catch {
            reference = '';
        }
        pending = reference;
        latest.hidden = !reference;
        if (reference) loadTicket();
    }

    latest.addEventListener('click', loadTicket);
    refresh.addEventListener('click', loadTicket);
    get('new-booking').addEventListener('click', () => returnToForm(false));
    get('forget-ticket').addEventListener('click', () => returnToForm(true));
    submit.disabled = false;
    // Back and Forward can restore an older page after a ticket was forgotten in this tab.
    window.addEventListener('pagehide', () => {
        returnToForm(false, false);
        reference = '';
        latest.hidden = true;
    });
    window.addEventListener('pageshow', event => { if (event.persisted) restoreLatest(); });
    restoreLatest();
}
