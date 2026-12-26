import { nepalTime, printApi, rupees } from './print-service.js';

export function setupDesk() {
    const get = id => document.getElementById(id);
    const login = get('owner-login');
    const logout = get('desk-logout');
    const content = get('desk-content');
    const rows = get('orders');
    const error = get('desk-error');
    const feedback = get('desk-feedback');
    const dialog = get('desk-dialog');
    const confirm = get('confirm-action');
    const filters = document.querySelectorAll('[data-filter]');
    const query = { filter: 'active', page: 0, search: '' };
    const ownerEvents = 'BroadcastChannel' in window ? new BroadcastChannel('aayushman.print-owner') : null;
    let selection;
    let revision = 0;
    let updating = false;
    let changing = false;

    function signedIn(active) {
        get('desk-login').hidden = active;
        content.hidden = logout.hidden = !active;
        login.querySelector('button').disabled = active;
        if (active) return;
        revision++;
        login.reset();
        rows.replaceChildren();
        dialog.close();
        confirm.reset();
        selection = null;
        get('desk-query').value = query.search = '';
        query.page = 0;
        feedback.textContent = get('action-order').textContent = '';
        document.querySelectorAll('[data-total], #original, #saving, #due').forEach(node => { node.textContent = ''; });
    }

    // A payment dialog pauses polling, so tell other tabs immediately when this session ends.
    ownerEvents?.addEventListener('message', event => {
        if (event.data === 'logout') signedIn(false);
    });

    function renderOrder(order) {
        const row = get('order-row').content.firstElementChild.cloneNode(true);
        row.dataset.order = order.id;
        const label = query.filter;
        const paid = label === 'paid';
        const editable = label === 'active' || label === 'ready';
        row.querySelector('[data-report]').textContent = order.report;
        row.querySelector('[data-student]').textContent = order.name + ' · ' + order.copies + (order.copies === 1 ? ' copy' : ' copies');
        const date = order.paid || order.cancelled || (label === 'expired' ? order.expires : order.ready || order.created);
        const prefix = { active: 'Booked', ready: 'Ready', paid: 'Paid', expired: 'Expired', cancelled: 'Cancelled' }[label];
        row.querySelector('[data-time]').textContent = prefix + ' ' + nepalTime(date) +
            (paid ? ' · ' + rupees(order.price * (100 - order.discount)) : '');
        const show = { ready: label === 'active', undo: label === 'ready', redeem: editable, cancel: editable, receipt: paid };
        for (const button of row.querySelectorAll('button')) {
            const action = button.dataset.action;
            button.hidden = !show[action];
            button.addEventListener('click', () => {
                if (action === 'ready' || action === 'undo') change(action, order);
                else openDialog(action, order);
            });
        }
        return row;
    }

    // A late response must not replace a different filter or a newer payment.
    async function refresh(silent = false) {
        if (silent && (updating || changing || dialog.open || content.hidden || document.hidden)) return;
        const request = ++revision;
        updating = true;
        if (!silent) {
            rows.replaceChildren();
            get('order-pages').hidden = true;
            get('desk-sync').textContent = 'Checking bookings…';
        }
        try {
            const data = await printApi('list', query);
            if (request !== revision) return;
            signedIn(true);
            error.textContent = '';
            for (const item of document.querySelectorAll('[data-total]')) {
                const key = item.dataset.total;
                item.textContent = key === 'paisa' ? rupees(data.summary.paisa) : data.summary[key];
            }
            get('desk-sync').textContent = 'Updated ' + nepalTime(data.now) + ' Nepal time · Refreshes every 20 seconds';
            if (query.page > 0 && !data.orders.length) {
                query.page--;
                return refresh();
            }
            // Keep focus on the same action while someone is using the keyboard.
            const focused = rows.contains(document.activeElement) ? document.activeElement : null;
            const orderId = focused?.closest('li')?.dataset.order;
            rows.replaceChildren(...data.orders.map(renderOrder));
            if (!data.orders.length) {
                const empty = document.createElement('li');
                empty.className = 'py-12 text-center text-muted';
                empty.textContent = query.search ? 'No matches in this list.' : 'No bookings in this list yet.';
                rows.append(empty);
            }
            if (orderId) rows.querySelector('[data-order="' + orderId + '"] [data-action="' + focused.dataset.action + '"]')?.focus({ preventScroll: true });
            get('order-pages').hidden = query.page === 0 && !data.more;
            get('page-number').textContent = 'Page ' + (query.page + 1);
            get('previous-page').disabled = query.page === 0;
            get('next-page').disabled = !data.more;
        } catch (err) {
            if (request !== revision) return;
            if (err.status === 401) signedIn(false);
            else {
                error.textContent = err.message;
                get('desk-sync').textContent = 'Refresh failed. Check your connection.';
                // Only enable password entry after the print API confirms that it is listening.
                if (content.hidden) {
                    login.querySelector('button').disabled = true;
                    error.textContent += ' Reload to try again.';
                }
            }
        } finally {
            if (request === revision || content.hidden) updating = false;
        }
    }

    function updateTotals() {
        const price = selection.action === 'receipt' ? selection.order.price : get('pickup-price').valueAsNumber;
        const discount = selection.order.discount;
        get('amounts').hidden = !Number.isInteger(price) || price < 1 || price > 100000;
        if (get('amounts').hidden) return;
        get('original').textContent = rupees(price * 100);
        get('discount-label').textContent = discount + '% off';
        get('saving').textContent = '− ' + rupees(price * discount);
        get('due-label').textContent = selection.action === 'receipt' ? 'Paid' : 'Amount due';
        get('due').textContent = rupees(price * (100 - discount));
    }

    function openDialog(action, order) {
        if (changing) return;
        selection = { action, order };
        confirm.reset();
        get('action-error').textContent = '';
        get('action-title').textContent = { redeem: 'Ticket pickup', cancel: 'Cancel booking?', receipt: 'Payment details' }[action];
        get('action-order').textContent = order.name + ' · ' + order.report + ' · ' + order.copies +
            (order.copies === 1 ? ' copy' : ' copies') + (action === 'cancel' ? '. This will invalidate the ticket.' : '');
        get('pickup-fields').disabled = get('pickup-fields').hidden = action !== 'redeem';
        get('apply-action').textContent = { redeem: 'Confirm payment', cancel: 'Cancel this booking', receipt: 'Close' }[action];
        updateTotals();
        dialog.showModal();
        if (action === 'redeem') get('pickup-code').focus();
    }

    async function change(action, order) {
        if (changing) return;
        changing = true;
        revision++;
        updating = false;
        const data = { id: order.id };
        if (action === 'redeem') {
            data.code = get('pickup-code').value;
            data.price = get('pickup-price').valueAsNumber;
        }
        get('apply-action').disabled = logout.disabled = true;
        feedback.textContent = error.textContent = get('action-error').textContent = '';
        try {
            const result = await printApi(action, data);
            if (content.hidden) return;
            dialog.close();
            const messages = {
                ready: 'Ready for pickup', undo: 'Moved back to New', cancel: 'Booking cancelled',
                redeem: 'Paid ' + rupees(result.order.price * (100 - order.discount)),
            };
            feedback.textContent = order.name + ' · ' + messages[action];
            await refresh();
        } catch (err) {
            if (content.hidden) return;
            if (err.status === 401) signedIn(false);
            (dialog.open ? get('action-error') : error).textContent = err.message;
        } finally {
            get('apply-action').disabled = logout.disabled = false;
            changing = false;
        }
    }

    login.addEventListener('submit', async event => {
        event.preventDefault();
        const button = login.querySelector('button');
        if (button.disabled) return;
        button.disabled = true;
        error.textContent = '';
        try {
            await printApi('login', { password: get('owner-key').value });
            login.reset();
            await refresh();
        } catch (err) {
            error.textContent = err.message;
        } finally {
            button.disabled = !content.hidden;
        }
    });
    logout.addEventListener('click', async () => {
        if (changing) return;
        logout.disabled = true;
        revision++;
        try {
            await printApi('logout');
        } catch (err) {
            if (err.status !== 401) {
                error.textContent = 'Sign out could not be confirmed. Reconnect and retry.';
                return;
            }
        } finally {
            logout.disabled = false;
        }
        signedIn(false);
        error.textContent = '';
        ownerEvents?.postMessage('logout');
    });
    get('pickup-price').addEventListener('input', updateTotals);
    get('close-action').addEventListener('click', () => dialog.close());
    confirm.addEventListener('submit', event => {
        event.preventDefault();
        if (selection.action === 'receipt') dialog.close();
        else change(selection.action, selection.order);
    });
    for (const button of filters) {
        button.addEventListener('click', () => {
            for (const other of filters) other.setAttribute('aria-pressed', String(other === button));
            query.filter = button.dataset.filter;
            query.page = 0;
            feedback.textContent = '';
            refresh();
        });
    }
    get('find-order').addEventListener('submit', event => {
        event.preventDefault();
        query.search = get('desk-query').value.trim();
        query.page = 0;
        refresh();
    });
    get('desk-query').addEventListener('input', event => {
        if (!event.target.value && query.search) {
            query.search = '';
            query.page = 0;
            refresh();
        }
    });
    get('previous-page').addEventListener('click', () => { query.page--; refresh(); });
    get('next-page').addEventListener('click', () => { query.page++; refresh(); });
    get('refresh-desk').addEventListener('click', () => refresh());
    document.addEventListener('visibilitychange', () => refresh(true));
    window.addEventListener('pagehide', () => signedIn(false));
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
    setInterval(() => refresh(true), 20000);
    refresh();
}
