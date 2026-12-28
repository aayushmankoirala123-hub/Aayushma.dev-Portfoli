// Loaded only in a temporary copy of the static dashboard during CI.
// Intercept the entire print service before any of the dashboard scripts run.
(() => {
    const page = document.documentElement;
    const headings = ['First', 'Second', 'Third', 'Fourth', 'Fifth'];
    const calls = [];
    let rows = [];
    window.confirm = () => true;
    window.fetch = async (url, options) => {
        const body = JSON.parse(options.body);
        if (url === '/api/prints/v1/list') {
            return Response.json({ summary: { active: 0, ready: 0, copies: 0, paisa: 0 }, orders: [], now: 1 });
        }
        if (url !== '/api/prints/v1/database') throw new Error('Unexpected request');
        calls.push(body.op);
        switch (body.op) {
            case 'status': return Response.json({ configured: true });
            case 'unlock': return Response.json({ key: crypto.randomUUID(), lifetime: 600 });
            case 'lock': return Response.json({ locked: true });
            case 'list': return Response.json({ labels: headings, rows: rows.filter(row => !!row.deleted === body.trash) });
            case 'import':
            case 'add':
                rows.push({ id: rows.length + 1, revision: 1, cells: body.rows[0] });
                return Response.json({ added: 1, skipped: 0 });
            case 'edit': rows.find(row => row.id === body.id).cells = body.cells; break;
            case 'delete':
            case 'restore': rows.find(row => row.id === body.id).deleted = body.op === 'delete'; break;
            default: throw new Error('Unexpected operation');
        }
        return Response.json({ saved: true });
    };

    async function check() {
        const panel = document.getElementById('print-lab');
        const pause = () => new Promise(resolve => setTimeout(resolve, 20));
        const button = name => Array.from(panel.querySelectorAll('button')).find(control => control.textContent === name);
        async function waitFor(condition, step) {
            page.dataset.check = step;
            for (let n = 0; n < 100; n++) {
                if (condition()) return;
                await pause();
            }
            throw new Error(step);
        }
        async function click(label) {
            await waitFor(() => button(label) && !button(label).closest('[inert]'), label);
            button(label).click();
            await pause();
        }
        await waitFor(() => !document.getElementById('desk-content').hidden, 'owner');
        panel.querySelector('summary').click();
        await waitFor(() => panel.querySelector('input[type=password]'), 'unlock');
        panel.querySelector('input').value = crypto.randomUUID();
        await click('Unlock database');
        await click('Import CSV');
        const file = panel.querySelector('input[type=file]');
        const transfer = new DataTransfer();
        transfer.items.add(new File([headings.join(',') + '\n001,,"<b>test</b>",,sample'], 'fixture.csv', { type: 'text/csv' }));
        file.files = transfer.files;
        file.dispatchEvent(new Event('change'));
        await waitFor(() => panel.querySelectorAll('td').length === 5, 'preview');
        if (calls.includes('import') || panel.querySelector('b') || panel.querySelector('td').textContent !== '001') throw new Error();
        await click('Confirm import into PRINT-LAB');
        await click('Edit');
        panel.querySelector('textarea').value = 'changed';
        await click('Save row');
        await waitFor(() => panel.textContent.includes('changed'), 'edited');
        await click('Delete');
        await click('Trash');
        await click('Restore');
        await click('Back to records');
        await click('Add row');
        panel.querySelector('textarea').value = 'extra';
        await click('Save row');
        await waitFor(() => panel.querySelectorAll('tbody tr').length === 2, 'two records');
        await click('Lock');
        await waitFor(() => button('Unlock database') && !panel.querySelector('td') && calls.includes('lock'), 'locked');
        if (panel.textContent.includes('changed') || panel.textContent.includes('extra')) throw new Error();
        page.dataset.check = 'passed';
    }
    window.addEventListener('load', () => check().catch(() => { page.dataset.failed = 'true'; }));
})();
