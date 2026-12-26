// Same-origin requests let the browser manage the owner's HttpOnly session cookie.
export async function printApi(action, data = {}) {
    const unavailable = 'The print service could not be reached. Check your connection and retry.';
    let response;
    try {
        response = await fetch('/api/prints/v1/' + action, {
            method: 'POST', mode: 'same-origin', credentials: 'same-origin',
            redirect: 'error', referrerPolicy: 'no-referrer', cache: 'no-store',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data), signal: AbortSignal.timeout(15000),
        });
    } catch {
        throw new Error(unavailable);
    }
    const result = await response.json().catch(() => null);
    if (!result || !response.ok) {
        const error = new Error(result?.error || unavailable);
        error.status = result ? response.status : 0;
        throw error;
    }
    return result;
}

export function nepalTime(seconds) {
    return new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Kathmandu', day: 'numeric', month: 'short', year: 'numeric',
        hour: 'numeric', minute: '2-digit', hour12: true,
    }).format(new Date(seconds * 1000));
}

export function rupees(paisa) {
    return 'Rs. ' + (paisa / 100).toFixed(2);
}
