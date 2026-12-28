import { nepalTime, printApi as cloudApi, rupees } from './print-service.js';
import { parseSharedTicket } from './ticket-share.js';
import { setupPrintLab } from './print-lab.js';
import { checkTicket, pastedTicket } from './ticket-check.js';

export async function setupDesk() {
    const get = id => document.getElementById(id);
    const login = get('owner-login');
    const signIn = login.querySelector('button[type="submit"]');
    const logout = get('desk-logout');
    const content = get('desk-content');
    const rows = get('orders');
    const error = get('desk-error');
    const feedback = get('desk-feedback');
    const dialog = get('desk-dialog');
    const confirm = get('confirm-action');
    const filters = document.querySelectorAll('[data-filter]');
    const entry = get('add-ticket');
    const local = get('online-desk').hasAttribute('data-pickup-log');
    let log;
    if (local) {
        if (!navigator.locks || !crypto.subtle) throw new Error('Unsupported browser');
        const { pickupLog } = await import('./pickup-log.js');
        log = pickupLog(localStorage, navigator.locks);
    }
    const printApi = local ? log.request : cloudApi;
    const lockTable = local ? null : setupPrintLab(get('print-lab-original'), () => cloudApi('print-lab'), () => signedIn(false));
    const check = get('check-ticket');
    const resultText = get('check-result');
    const review = get('review-pickup');
    let checkedTicket;
    let checkVersion = 0;
    const query = { filter: 'active', page: 0, search: '' };
    const ownerEvents = 'BroadcastChannel' in window ? new BroadcastChannel(local ? 'aayushman.pickup-log' : 'aayushman.print-owner') : null;
    let selection;
    let revision = 0;
    let updating = false;
    let changing = false;

    function clearCheck() {
        checkVersion++;
        checkedTicket = null;
        review.hidden = true;
        resultText.textContent = '';
        check.querySelector('button').disabled = false;
    }

    // Checking never takes payment. A late response must not validate an edited input.
    check.addEventListener('input', clearCheck);
    get('check-code').addEventListener('paste', event => {
        const ticket = pastedTicket(event.clipboardData?.getData('text/plain') ?? '');
        if (!ticket) return;
        event.preventDefault();
        clearCheck();
        get('check-code').value = ticket.code;
        get('check-name').value = ticket.name;
        resultText.textContent = 'Name and code filled. Select Check ticket to verify them.';
    });
    check.addEventListener('submit', async event => {
        event.preventDefault();
        if (content.hidden || changing) return;
        clearCheck();
        const version = checkVersion;
        const input = { name: get('check-name').value, code: get('check-code').value };
        check.querySelector('button').disabled = true;
        resultText.textContent = 'Checking…';
        try {
            const { status, order, now } = await printApi('verify', input);
            if (version !== checkVersion || content.hidden) return;
            const labels = {
                active: 'Unused · In the queue', ready: 'Unused · Ready for pickup',
                paid: 'Already used · Payment recorded', expired: 'Expired · Cannot redeem',
                cancelled: 'Cancelled · Cannot redeem',
            };
            if (!Object.hasOwn(labels, status)) throw new Error('Status unavailable. Check again.');
            resultText.textContent = (local ? 'Device record' : 'Online record') + ' matched · ' + labels[status] +
                ' · ' + order.report + ' · ' + order.copies + (order.copies === 1 ? ' copy' : ' copies') +
                ' · Checked ' + nepalTime(now);
            if (status === 'active' || status === 'ready') {
                checkedTicket = { input, order };
                review.hidden = false;
            }
        } catch (err) {
            if (version !== checkVersion) return;
            if (err.status === 401) signedIn(false);
            else resultText.textContent = err.message;
        } finally {
            if (version === checkVersion) check.querySelector('button').disabled = false;
        }
    });
    review.addEventListener('click', () => {
        if (!checkedTicket || changing || content.hidden) return;
        openDialog('redeem', checkedTicket.order);
        get('pickup-code').value = checkedTicket.input.code;
        get('pickup-name').value = checkedTicket.input.name;
        verify(selection);
    });

    function signedIn(active) {
        get('desk-login').hidden = active;
        content.hidden = logout.hidden = !active;
        signIn.disabled = active;
        if (active) return;
        lockTable?.();
        check.reset();
        clearCheck();
        revision++;
        login.reset();
        if (local) {
            log.lock();
            entry.reset();
            get('add-booking').open = get('pickup-backups').open = false;
            get('backup-file').value = '';
            get('backup-result').textContent = get('backup-error').textContent = '';
            get('import-error').textContent = '';
            try {
                get('previous-log').hidden = get('previous-key').disabled = !log.needsMigration();
            } catch (err) {
                error.textContent = err.message;
                signIn.disabled = true;
            }
        }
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
            get('desk-sync').textContent = local
                ? 'Saved in this browser only. Add tickets below. Cloud sync is off.'
                : 'Updated ' + nepalTime(data.now) + ' Nepal time · Refreshes every 20 seconds';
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
                    signIn.disabled = true;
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
        const checking = action === 'redeem';
        selection = { action: checking ? 'verify' : action, order };
        confirm.reset();
        get('action-error').textContent = '';
        get('action-title').textContent = { redeem: 'Check ticket', cancel: 'Cancel booking?', receipt: 'Payment details' }[action];
        get('action-order').textContent = order
            ? order.name + ' · ' + order.report + ' · ' + order.copies +
                (order.copies === 1 ? ' copy' : ' copies') + (action === 'cancel' ? '. This will invalidate the ticket.' : '')
            : 'Check the name and code before collecting payment.';
        get('check-fields').disabled = get('check-fields').hidden = !checking;
        get('pickup-fields').disabled = get('pickup-fields').hidden = true;
        get('apply-action').textContent = { redeem: 'Check ticket', cancel: 'Cancel this booking', receipt: 'Close' }[action];
        get('apply-action').disabled = false;
        get('amounts').hidden = true;
        if (action === 'receipt') updateTotals();
        dialog.showModal();
        if (checking) get('pickup-code').focus();
    }

    async function verify(current) {
        const button = get('apply-action');
        if (button.disabled) return;
        button.disabled = true;
        get('check-fields').disabled = true;
        get('action-error').textContent = '';
        button.textContent = 'Checking…';
        try {
            const { order, code } = await checkTicket(printApi, get('pickup-code').value, get('pickup-name').value, current.order?.id);
            if (current !== selection || !dialog.open) return;
            selection = { action: 'redeem', order, code };
            get('action-title').textContent = 'Name and code match';
            get('action-order').textContent = order.name + ' · ' + order.report + ' · ' + order.copies +
                (order.copies === 1 ? ' copy' : ' copies') + '. Unused. Collect payment before confirming.';
            get('check-fields').hidden = true;
            get('pickup-fields').disabled = get('pickup-fields').hidden = false;
            button.textContent = 'Confirm payment';
            button.disabled = false;
            get('pickup-price').focus();
        } catch (err) {
            if (current !== selection || !dialog.open) return;
            if (err.status === 401) {
                signedIn(false);
                error.textContent = err.message;
                return;
            }
            get('action-error').textContent = err.message;
            get('check-fields').disabled = button.disabled = false;
            button.textContent = 'Check ticket';
        }
    }

    async function change(action, order) {
        if (changing) return;
        changing = true;
        revision++;
        updating = false;
        const data = { id: order.id };
        if (action === 'redeem') {
            data.code = selection.code;
            data.name = order.name;
            data.price = get('pickup-price').valueAsNumber;
        }
        clearCheck();
        get('apply-action').disabled = logout.disabled = true;
        feedback.textContent = error.textContent = get('action-error').textContent = '';
        try {
            const result = await printApi(action, data);
            if (content.hidden) return;
            dialog.close();
            check.reset();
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
        if (signIn.disabled) return;
        signIn.disabled = true;
        error.textContent = '';
        try {
            const credentials = { username: get('owner-name').value, password: get('owner-key').value };
            if (local && !get('previous-key').disabled) credentials.previousPassword = get('previous-key').value;
            await printApi('login', credentials);
            login.reset();
            await refresh();
        } catch (err) {
            error.textContent = err.message;
            get('owner-key').value = '';
            if (local) get('previous-key').value = '';
        } finally {
            signIn.disabled = !content.hidden;
        }
    });
    if (local) {
        const download = get('download-backup');
        const restore = get('import-backup');
        const picker = get('backup-file');
        const result = get('backup-result');
        const failure = get('backup-error');

        // No uploads. The browser reads and writes only encrypted backup files.
        async function transfer(file) {
            if (content.hidden || download.disabled) return;
            download.disabled = restore.disabled = true;
            failure.textContent = '';
            result.textContent = file ? 'Checking backup…' : 'Preparing backup…';
            try {
                if (file) {
                    if (file.size > 5 * 1024 * 1024) throw new Error('Select a backup no larger than 5 MB.');
                    const { added, skipped } = await log.request('import', { file: await file.text() });
                    if (content.hidden) return;
                    result.textContent = 'Added ' + added + '. Skipped ' + skipped + ' existing codes. Review the booking tabs for imported tickets.';
                    if (added) {
                        get('desk-query').value = query.search = '';
                        query.page = 0;
                        await refresh();
                    }
                } else {
                    const backup = await log.request('backup');
                    if (content.hidden) return;
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(new Blob([backup], { type: 'application/json' }));
                    link.download = 'pickups-' + new Date().toISOString().slice(0, 19).replaceAll(':', '-') + '.json';
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(link.href), 60000);
                    result.textContent = 'Check your downloads for ' + link.download + '.';
                }
            } catch (err) {
                result.textContent = '';
                if (!content.hidden) failure.textContent = err.message;
            } finally {
                download.disabled = restore.disabled = false;
                picker.value = '';
            }
        }

        download.addEventListener('click', () => transfer());
        restore.addEventListener('click', () => picker.click());
        picker.addEventListener('change', () => {
            if (picker.files.length) transfer(picker.files[0]);
        });

        const pasted = get('paste-ticket');
        pasted.addEventListener('input', () => {
            get('import-error').textContent = '';
            if (!pasted.value.trim()) return;
            const ticket = parseSharedTicket(pasted.value);
            if (!ticket) {
                get('import-error').textContent = 'Paste all lines from Copy ticket details or enter the ticket by hand.';
                return;
            }
            get('manual-code').value = ticket.code;
            get('name').value = ticket.name;
            get('report').value = ticket.report;
            get('copies').value = ticket.copies;
        });
        entry.addEventListener('submit', async event => {
            event.preventDefault();
            const data = Object.fromEntries(new FormData(entry));
            const ticket = parseSharedTicket(pasted.value);
            if (pasted.value.trim() && !ticket) {
                get('import-error').textContent = 'Paste all ticket lines or clear the pasted text for manual entry.';
                return;
            }
            const expiry = ticket?.expires;
            if (expiry) data.expires = Date.parse(expiry) / 1000;
            const submit = entry.querySelector('button');
            submit.disabled = true;
            try {
                if (expiry && (!Number.isFinite(data.expires) || new Date(data.expires * 1000).toISOString() !== expiry)) {
                    throw new Error('The ticket date is invalid.');
                }
                await log.request('add', data);
                if (content.hidden) return;
                entry.reset();
                get('add-booking').open = false;
                get('import-error').textContent = get('desk-query').value = query.search = '';
                document.querySelector('[data-filter="active"]').click();
                feedback.textContent = 'Added ' + data.name + ' to this device.';
            } catch (err) {
                get('import-error').textContent = err.message;
            } finally {
                submit.disabled = false;
            }
        });
        let timer;
        document.addEventListener('visibilitychange', () => {
            clearTimeout(timer);
            if (document.hidden) timer = setTimeout(() => signedIn(false), 60000);
        });
    }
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
    get('pickup-code').addEventListener('paste', event => {
        const ticket = pastedTicket(event.clipboardData?.getData('text/plain') ?? '');
        if (!ticket) return;
        event.preventDefault();
        get('pickup-code').value = ticket.code;
        get('pickup-name').value = ticket.name;
    });
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        confirm.reset();
        selection = null;
        get('action-order').textContent = get('action-error').textContent = '';
    });
    get('pickup-price').addEventListener('input', updateTotals);
    get('close-action').addEventListener('click', () => dialog.close());
    confirm.addEventListener('submit', event => {
        event.preventDefault();
        if (selection.action === 'verify') return verify(selection);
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
    window.addEventListener('pageshow', event => { if (event.persisted && !local) refresh(); });
    if (local) {
        signedIn(false);
        window.addEventListener('storage', () => refresh(true));
    } else {
        setInterval(() => refresh(true), 20000);
        refresh();
    }
}
