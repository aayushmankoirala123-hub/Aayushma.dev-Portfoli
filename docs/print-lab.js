// Read UTF-8 CSV as text. Preserve quoted commas, newlines, leading zeroes and empty cells.
export function parseLabCsv(text, currentLabels) {
    const rows = [];
    let row = [], value = '', quoted = false, closed = false;
    text = text.replace(/^\uFEFF/, '');
    for (let i = 0; i < text.length; i++) {
        const char = text[i];
        if (quoted) {
            if (char !== '"') value += char;
            else if (text[i + 1] === '"') {
                value += '"';
                i++;
            } else {
                quoted = false;
                closed = true;
            }
        } else if (char === ',' || char === '\n' || char === '\r') {
            row.push(value);
            value = '';
            closed = false;
            if (char === ',') continue;
            if (char === '\r' && text[i + 1] === '\n') i++;
            rows.push(row);
            row = [];
        } else if (char === '"' && !value && !closed) {
            quoted = true;
        } else if (closed || char === '"') {
            throw new Error('Unexpected quote or text after a closing quote.');
        } else value += char;
    }
    if (quoted) throw new Error('Unclosed quotation mark in CSV.');
    if (row.length || value || closed) rows.push([...row, value]);
    const labels = rows.shift();
    if (labels?.length !== 5 || labels.some(label => !label.trim() || label.length > 80) ||
        new Set(labels.map(label => label.trim().toLowerCase())).size !== 5) {
        throw new Error('Use five different column headings of up to 80 characters.');
    }
    if (currentLabels && currentLabels.some((label, i) => label !== labels[i])) {
        throw new Error('Column names and order must match the saved table.');
    }
    if (rows.length < 1 || rows.length > 50) throw new Error('Choose a CSV with 1–50 rows plus a header.');
    rows.forEach((cells, i) => {
        if (cells.length !== 5 || cells.some(cell => cell.length > 1000) || !cells.some(cell => cell.trim())) {
            throw new Error('Check row ' + (i + 2) + '. Use five cells, up to 1,000 characters each. Blank cells are allowed.');
        }
    });
    return { labels, rows };
}

function setupLab(panel) {
    const desk = document.getElementById('desk-content');
    const message = document.createElement('p');
    message.setAttribute('role', 'status');
    message.className = 'my-3 text-sm font-semibold text-accent';
    const body = document.createElement('div');
    panel.append(message, body);
    let key = '', generation = 0, expiry, deadline = 0, page = 0, trash = false, busy = false;

    function append(parent, tag, text, className = '') {
        const element = document.createElement(tag);
        element.textContent = text;
        element.className = className;
        parent.append(element);
        return element;
    }

    function button(parent, label, action, primary = false) {
        const element = append(parent, 'button', label, primary ? 'print-action' : 'print-link cursor-pointer');
        element.type = 'button';
        element.addEventListener('click', () => run(action));
        return element;
    }

    function input(parent, title, value, max, type) {
        const label = append(parent, 'label', title, 'print-label mt-3 block');
        const field = append(label, type ? 'input' : 'textarea', '', 'print-input');
        if (type) field.type = type;
        field.value = value;
        field.maxLength = max;
        field.autocomplete = 'off';
        field.spellcheck = false;
        return field;
    }

    async function request(op, data = {}) {
        const version = generation;
        const payload = JSON.stringify({ ...data, key, op });
        if (new TextEncoder().encode(payload).length > 65536) throw new Error('This import exceeds 64 KB. Use a smaller file.');
        const result = await fetch('/api/prints/v1/database', {
            method: 'POST', credentials: 'same-origin', mode: 'same-origin', cache: 'no-store',
            redirect: 'error', referrerPolicy: 'no-referrer', signal: AbortSignal.timeout(15000),
            headers: { 'Content-Type': 'application/json' }, body: payload,
        });
        const dataOut = await result.json().catch(() => null);
        if (generation !== version || desk.hidden || !panel.open) throw new Error('Database locked.');
        if (result.status === 401 || (key && result.status === 403)) {
            lock(false);
            message.textContent = 'Session ended. Unlock again to continue.';
            throw new Error('Database locked.');
        }
        if (!result.ok || !dataOut) throw new Error(dataOut?.error || 'Database unavailable.');
        return dataOut;
    }

    async function run(action) {
        if (busy) return;
        if (key && Date.now() >= deadline) return lock();
        const version = generation;
        busy = true;
        body.inert = true;
        message.textContent = 'Working…';
        try {
            const notice = await action();
            if (generation === version) message.textContent = notice || '';
        } catch (error) {
            if (generation === version) message.textContent = error instanceof TypeError || error.name === 'TimeoutError'
                ? 'Connection interrupted. Refresh and check the table before retrying.' : error.message;
        } finally {
            if (generation === version) {
                busy = false;
                body.inert = false;
            }
        }
    }

    function lock(revoke = true) {
        if (key && revoke) {
            fetch('/api/prints/v1/database', {
                method: 'POST', mode: 'same-origin', credentials: 'same-origin', redirect: 'error',
                cache: 'no-store', keepalive: true, headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ op: 'lock', key }),
            }).catch(() => {});
        }
        generation++;
        clearTimeout(expiry);
        key = '';
        busy = body.inert = trash = false;
        page = 0;
        message.textContent = '';
        body.replaceChildren();
        if (!panel.open || desk.hidden) return;
        run(async () => {
            try {
                const status = await request('status');
                if (!status.configured) throw new Error();
                showLogin();
            } catch {
                return 'Private database unavailable. Check its Worker deployment and bindings, then reopen this panel.';
            }
        });
    }

    function showLogin() {
        const form = append(body, 'form', '', 'max-w-md');
        form.method = 'dialog';
        const password = input(form, 'Database password', '', 256, 'password');
        password.required = true;
        password.autocomplete = 'current-password';
        append(form, 'button', 'Unlock database', 'print-action mt-4').type = 'submit';
        append(form, 'p', 'Five failed attempts lock access for 15 minutes. Closing this panel locks your session.', 'mt-3 text-sm text-muted');
        form.addEventListener('submit', event => {
            event.preventDefault();
            run(async () => {
                const pending = request('unlock', { password: password.value });
                password.value = '';
                const result = await pending;
                key = result.key;
                deadline = Date.now() + result.lifetime * 1000;
                expiry = setTimeout(lock, result.lifetime * 1000);
                await list();
            });
        });
    }

    function toolbar() {
        body.replaceChildren();
        const bar = append(body, 'div', '', 'flex flex-wrap items-center gap-4');
        button(bar, 'Lock', lock);
        button(bar, 'Refresh', list);
        return bar;
    }

    function table(labels, rows, preview = false) {
        const scroll = append(body, 'div', '', 'mt-4 overflow-auto');
        scroll.tabIndex = 0;
        const grid = append(scroll, 'table', '', 'w-full text-left text-sm');
        const head = append(append(grid, 'thead', ''), 'tr', '');
        for (const label of labels) append(head, 'th', label, 'p-3 wrap-anywhere');
        if (!preview) append(head, 'th', 'Actions', 'p-3');
        const content = append(grid, 'tbody', '');
        for (const row of rows) {
            const tr = append(content, 'tr', '', 'border-t border-rule');
            for (const cell of row.cells) append(tr, 'td', cell, 'p-3 whitespace-pre-wrap wrap-anywhere');
            if (preview) continue;
            const actions = append(tr, 'td', '', 'p-3');
            if (!trash) button(actions, 'Edit', () => edit(labels, row));
            button(actions, trash ? 'Restore' : 'Delete', async () => {
                if (!trash && !window.confirm('Move this row to Trash? You can restore it later.')) return;
                await request(trash ? 'restore' : 'delete', { id: row.id, revision: row.revision });
                await list();
                return trash ? 'Row restored.' : 'Moved to Trash.';
            });
        }
    }

    async function list() {
        const bar = toolbar();
        const result = await request('list', { page, trash });
        const { labels, rows, more } = result;
        if (!rows.length && page > 0) {
            page--;
            return list();
        }
        button(bar, trash ? 'Back to records' : 'Trash', () => {
            trash = !trash;
            page = 0;
            return list();
        });
        if (!trash) {
            button(bar, 'Add row', () => edit(labels), true);
            button(bar, 'Import CSV', () => chooseFile(labels));
        }
        append(body, 'h3', trash ? 'Trash' : 'PRINT-LAB', 'mt-5 text-xl font-bold');
        if (rows.length) table(labels, rows);
        else append(body, 'p', trash ? 'Trash is empty.' : 'Add a row or import a five-column CSV.', 'mt-3 text-muted');
        const nav = append(body, 'div', '', 'mt-4 flex items-center gap-4');
        if (page) button(nav, 'Previous', () => { page--; return list(); });
        if (page || more) append(nav, 'span', 'Page ' + (page + 1));
        if (more) button(nav, 'Next', () => { page++; return list(); });
    }

    function edit(labels, row) {
        const bar = toolbar();
        button(bar, 'Cancel', list);
        append(body, 'h3', row ? 'Edit row' : 'Add row', 'mt-5 text-xl font-bold');
        const form = append(body, 'form', '', 'max-w-lg');
        form.method = 'dialog';
        const headers = [], fields = [];
        const requestId = crypto.randomUUID();
        if (!labels) append(form, 'p', 'These headings will define the table. Import your CSV first to use its exact headings.', 'mt-2 text-muted');
        for (let i = 0; i < 5; i++) {
            if (!labels) headers.push(input(form, 'Heading ' + (i + 1), '', 80, 'text'));
            fields.push(input(form, labels?.[i] ?? 'Value ' + (i + 1), row?.cells[i] ?? '', 1000));
        }
        append(form, 'button', 'Save row', 'print-action mt-4').type = 'submit';
        form.addEventListener('submit', event => {
            event.preventDefault();
            run(async () => {
                const cells = fields.map(field => field.value);
                if (row) await request('edit', { id: row.id, revision: row.revision, cells });
                else {
                    const result = await request('add', { requestId, labels: labels ?? headers.map(field => field.value), rows: [cells] });
                    if (result.skipped) {
                        await list();
                        return 'This request was already saved. Check the row before editing it.';
                    }
                }
                page = 0;
                await list();
                return 'Row saved.';
            });
        });
    }

    function chooseFile(labels) {
        const bar = toolbar();
        button(bar, 'Cancel', list);
        append(body, 'p', 'Choose only the PRINT-LAB export. Use UTF-8 CSV with five headings and up to 50 rows. Repeated imports skip unchanged rows. Changed rows are added separately.', 'mt-4 text-muted');
        const file = input(body, 'Preview CSV', '', 100, 'file');
        file.accept = '.csv,text/csv';
        file.addEventListener('change', () => run(async () => {
            const source = file.files[0];
            if (!source) return;
            if (source.size > 65536) throw new Error('Choose a file under 64 KB.');
            const version = generation;
            const bytes = await source.arrayBuffer();
            if (generation !== version) return;
            let csv;
            try {
                csv = new TextDecoder('utf-8', { fatal: true }).decode(bytes);
            } catch {
                throw new Error('Save this file as UTF-8 CSV and try again.');
            }
            const data = parseLabCsv(csv, labels);
            const controls = toolbar();
            button(controls, 'Cancel', list);
            append(body, 'h3', 'Review ' + data.rows.length + ' rows before importing', 'mt-4 text-xl font-bold');
            table(data.labels, data.rows.map(cells => ({ cells })), true);
            button(body, 'Confirm import into PRINT-LAB', async () => {
                const saved = await request('import', data);
                page = 0;
                await list();
                return 'Added ' + saved.added + ' rows. Skipped ' + saved.skipped + ' already imported.';
            }, true);
        }));
    }

    panel.open = false;
    panel.addEventListener('toggle', () => lock());
    new MutationObserver(() => {
        if (desk.hidden) {
            panel.open = false;
            lock();
        }
    }).observe(desk, { attributes: true, attributeFilter: ['hidden'] });
    window.addEventListener('pagehide', () => { panel.open = false; lock(); });
}

if (typeof document !== 'undefined') {
    const panel = document.getElementById('print-lab');
    if (panel) setupLab(panel);
}
