import { clearTicketImage, prepareTicketImage } from './ticket-image.js';

// Same readable format as LabPrint::displayCode(). This is a request reference.
// The owner must accept the message before the code can be redeemed.
function newCode() {
    const bytes = crypto.getRandomValues(new Uint8Array(6));
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    return hex.toUpperCase().match(/.{4}/g).join('-');
}

export function requestMessage({ code, name, report, copies }) {
    return ['Ticket: ' + code, 'Name: ' + name, 'Report: ' + report, 'Copies: ' + copies].join('\r\n');
}

export function setupPrintRequest(form, ticket) {
    if (!globalThis.crypto?.getRandomValues) return;

    const start = document.getElementById('request-start');
    const review = document.getElementById('request-review');
    const email = document.getElementById('request-email');
    const copy = review.querySelector('[data-copy]');
    const status = document.getElementById('copy-status');
    const name = form.elements.namedItem('name');
    const report = form.elements.namedItem('report');
    const copies = form.elements.namedItem('copies');
    const storageKey = 'aayushman.print-request';

    function showRequest(request) {
        // Keep student text out of HTML, page URLs and analytics.
        ticket.querySelector('[data-name]').textContent = request.name;
        ticket.querySelector('[data-report]').textContent = request.report;
        ticket.querySelector('[data-copies]').textContent = request.copies;
        ticket.querySelector('#ticket-code').textContent = request.code;
        const body = requestMessage(request);
        copy.dataset.copy = body;
        email.href = 'mailto:' + email.dataset.email + '?subject=Lab%20print%20request%20' +
            request.code + '&body=' + encodeURIComponent(body);

        start.hidden = true;
        review.hidden = false;
        document.getElementById('review-heading').focus({ preventScroll: true });
        window.scrollTo({ top: 0, behavior: 'instant' });
        prepareTicketImage(ticket).catch(() => {
            document.getElementById('image-error').hidden = false;
        });
    }

    function returnToForm(clear) {
        try {
            sessionStorage.removeItem(storageKey);
        } catch {
            // Some browsers disallow storage even in the current tab.
        }
        if (clear) form.reset();
        clearTicketImage();
        document.getElementById('image-error').hidden = true;
        ticket.querySelectorAll('dd, #ticket-code').forEach(field => { field.textContent = ''; });
        status.textContent = '';
        copy.dataset.copy = '';
        email.removeAttribute('href');
        review.hidden = true;
        start.hidden = false;
        name.focus();
    }

    for (const field of [name, report]) {
        field.addEventListener('input', () => field.setCustomValidity(''));
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (start.hidden) return;
        for (const field of [name, report]) {
            field.value = field.value.replace(/\s+/gu, ' ').trim();
            if (!field.value) {
                field.setCustomValidity('Please enter more than spaces.');
                field.reportValidity();
                return;
            }
        }
        const request = { code: newCode(), name: name.value, report: report.value, copies: copies.value };
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(request));
        } catch {
            // Saving the PNG and sending the message both work without storage.
        }
        showRequest(request);
    });

    document.getElementById('edit-request').addEventListener('click', () => returnToForm(false));
    document.getElementById('new-request').addEventListener('click', () => returnToForm(true));
    document.getElementById('request-fallback').hidden = true;
    form.hidden = false;

    // A refresh or a return from a mail app should keep the same request code.
    let saved;
    try {
        saved = JSON.parse(sessionStorage.getItem(storageKey));
    } catch {
        return;
    }
    if (!saved || typeof saved.code !== 'string' || !/^[A-F0-9]{4}(-[A-F0-9]{4}){2}$/.test(saved.code)) return;
    for (const field of [name, report]) {
        const value = saved[field.name];
        if (typeof value !== 'string' || !value.trim() || value.length > field.maxLength || /[\r\n]/.test(value)) return;
    }
    if (!Array.from(copies.options).some(option => option.value === saved.copies)) return;
    name.value = saved.name;
    report.value = saved.report;
    copies.value = saved.copies;
    showRequest(saved);
}
