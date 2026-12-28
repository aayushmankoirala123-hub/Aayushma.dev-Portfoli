// Use the same Web Crypto settings as the private pickup log, with an independent salt and password.
export async function printLabKey(password, salt) {
    const material = await crypto.subtle.importKey('raw', new TextEncoder().encode(password), 'PBKDF2', false, ['deriveKey']);
    return crypto.subtle.deriveKey(
        { name: 'PBKDF2', hash: 'SHA-256', iterations: 600000, salt },
        material, { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt'],
    );
}

export async function openPrintLab(sealed, password) {
    const fields = sealed.split('.');
    if (fields.length !== 4 || fields[0] !== 'PL1') throw new Error('Invalid snapshot.');
    const [salt, iv, data] = fields.slice(1).map(value => Uint8Array.from(atob(value), char => char.charCodeAt(0)));
    if (salt.length !== 16 || iv.length !== 12) throw new Error('Invalid snapshot.');
    const key = await printLabKey(password, salt);
    const clear = await crypto.subtle.decrypt({ name: 'AES-GCM', iv }, key, data);
    const table = JSON.parse(new TextDecoder().decode(clear));
    if (!table.columns?.length || !table.rows?.every(row => row.length === table.columns.length)) {
        throw new Error('Invalid table.');
    }
    return table;
}

function cellText(value, type) {
    if (value === null) return '—';
    if (typeof value !== 'boolean') return String(value);
    if (type === 'checkbox') return value ? 'Checked' : 'Unchecked';
    return value ? 'Yes' : 'No';
}

// Fetch only after owner sign-in. Decrypt in memory and discard everything when the panel locks.
export function setupPrintLab(panel, load, signedOut) {
    const get = id => panel.querySelector('#lab-' + id);
    const form = get('unlock');
    const submit = form.querySelector('button');
    const error = get('error');
    const results = get('results');
    const search = get('search');
    let table;
    let revision = 0;
    let timer;

    function lock() {
        revision++;
        clearTimeout(timer);
        table = null;
        form.reset();
        search.value = error.textContent = get('count').textContent = get('saved').textContent = '';
        get('head').replaceChildren();
        get('rows').replaceChildren();
        results.hidden = true;
        form.hidden = submit.disabled = false;
        panel.open = false;
    }

    function render() {
        if (!table) return;
        const term = search.value.trim().toLowerCase();
        const rows = get('rows');
        rows.replaceChildren();
        for (const row of table.rows) {
            const values = row.map((value, index) => cellText(value, table.columns[index].type));
            if (!values.join(' ').toLowerCase().includes(term)) continue;
            const tr = rows.insertRow();
            for (const text of values) tr.insertCell().textContent = text;
        }
        get('count').textContent = rows.rows.length + ' of ' + table.rows.length + ' rows · ' + table.columns.length + ' columns';
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled || !panel.open) return;
        const request = ++revision;
        const password = get('password').value;
        form.reset();
        submit.disabled = true;
        error.textContent = '';
        try {
            const { snapshot } = await load();
            if (request !== revision) return;
            const opened = await openPrintLab(snapshot, password);
            if (request !== revision || !panel.open) return;
            table = opened;
            for (const column of table.columns) {
                const heading = document.createElement('th');
                heading.scope = 'col';
                heading.textContent = column.name;
                get('head').append(heading);
            }
            get('saved').textContent = 'Source saved ' + new Date(table.saved).toLocaleDateString('en-GB', { timeZone: 'Asia/Kathmandu' });
            form.hidden = true;
            results.hidden = false;
            render();
            timer = setTimeout(lock, 5 * 60 * 1000);
        } catch (err) {
            if (request !== revision) return;
            if (err.status === 401) return signedOut();
            error.textContent = err.status === 404 ? 'The private copy is not configured here yet.' :
                'Could not unlock PRINT-LAB. Check the database password and your connection.';
        } finally {
            if (request === revision) submit.disabled = false;
        }
    });
    search.addEventListener('input', render);
    get('lock').addEventListener('click', lock);
    panel.addEventListener('toggle', () => { if (!panel.open) lock(); });
    window.addEventListener('pagehide', lock);
    document.addEventListener('visibilitychange', () => { if (document.hidden) lock(); });
    submit.disabled = false;
    return lock;
}
