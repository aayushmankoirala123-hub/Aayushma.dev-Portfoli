const root = document.documentElement;
const header = document.querySelector('header');

// Keep plain links and the inline case study if this module fails to load.
root.classList.add('js');

// Theme • the script in the head has already applied the initial preference.
// Follow system changes until someone chooses a theme on this device.
function setupTheme() {
    const button = document.getElementById('theme-toggle');
    const toolbar = document.querySelector('meta[name="theme-color"]');
    const system = matchMedia('(prefers-color-scheme: dark)');

    function update() {
        const dark = root.dataset.theme ? root.dataset.theme === 'dark' : system.matches;
        root.classList.toggle('dark', dark);
        toolbar.content = getComputedStyle(root).getPropertyValue('--paper').trim();
        button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    }

    button.addEventListener('click', () => {
        root.dataset.theme = root.classList.contains('dark') ? 'light' : 'dark';
        update();
        try {
            localStorage.setItem('aayushman.theme', root.dataset.theme);
        } catch {
            // Private browsing can restrict storage. This tab still keeps the choice.
        }
    });
    system.addEventListener('change', update);
    update();
}

// Navigation • the menu is a disclosure. Allow Tab to leave it, close it on
// Escape or an outside click, and never leave keyboard focus on a hidden link.
function setupNavigation() {
    const button = document.getElementById('menu-toggle');
    const nav = document.getElementById('navigation');
    const desktop = matchMedia('(min-width: 64rem)');
    const isOpen = () => nav.dataset.open === 'true';

    function toggle(open) {
        nav.dataset.open = String(open);
        nav.inert = !desktop.matches && !open;
        button.setAttribute('aria-expanded', String(open));
        button.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        // Only the closing transition delays visibility. On open the first link
        // is focusable immediately, even while the menu slides into place.
        if (open) nav.querySelector('a').focus({ preventScroll: true });
    }

    button.addEventListener('click', () => toggle(!isOpen()));
    document.addEventListener('click', event => {
        if (!isOpen() || button.contains(event.target)) return;
        if (nav.contains(event.target) && !event.target.closest('a')) return;
        toggle(false);
    });
    document.addEventListener('focusin', event => {
        if (isOpen() && event.target !== button && !nav.contains(event.target)) toggle(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && isOpen()) {
            toggle(false);
            button.focus();
        }
    });
    desktop.addEventListener('change', () => {
        if (!desktop.matches && nav.contains(document.activeElement)) button.focus();
        toggle(false);
    });
    toggle(false);

    // The server marks the current route. Scrolling only changes the header shadow.
    function updateShadow() {
        header.toggleAttribute('data-scrolled', scrollY > 8);
    }
    window.addEventListener('scroll', updateShadow, { passive: true });
    window.addEventListener('pageshow', updateShadow);
    updateShadow();
}

// Tech stack. Let the browser handle touch and trackpads. Arrows, keyboard
// shortcuts and pointer position give desktop visitors precise control.
function setupTechStack() {
    const section = document.getElementById('tech-stack');
    const viewport = document.getElementById('stack-scroll');
    const list = viewport.querySelector('ul');
    const controls = document.getElementById('stack-controls');
    const [previous, next] = controls.querySelectorAll('button');
    const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');

    function updateArrows() {
        const remaining = viewport.scrollWidth - viewport.clientWidth - viewport.scrollLeft;
        previous.disabled = viewport.scrollLeft < 1;
        next.disabled = remaining < 1;
        viewport.toggleAttribute('data-more-left', !previous.disabled);
        viewport.toggleAttribute('data-more-right', !next.disabled);
    }

    function measure() {
        stopHover();
        // Measure the space without the arrows. Otherwise they can keep the row
        // overflowing on a wider screen even when the last item would fit.
        const available = section.getBoundingClientRect().right - viewport.getBoundingClientRect().left;
        const overflows = list.getBoundingClientRect().width > available + 1;
        controls.hidden = !overflows;
        viewport.tabIndex = overflows ? 0 : -1;
        updateArrows();
    }

    function move(step) {
        stopHover();
        viewport.scrollBy({
            left: step * viewport.clientWidth * 0.8,
            behavior: reduceMotion.matches ? 'instant' : 'smooth',
        });
    }

    controls.querySelectorAll('button').forEach(button => {
        button.addEventListener('click', () => move(Number(button.dataset.step)));
    });
    viewport.addEventListener('keydown', event => {
        if (event.altKey || event.ctrlKey || event.metaKey) return;
        stopHover();
        if (event.key === 'ArrowLeft') move(-1);
        else if (event.key === 'ArrowRight') move(1);
        else if (event.key === 'Home') viewport.scrollLeft = 0;
        else if (event.key === 'End') viewport.scrollLeft = viewport.scrollWidth;
        else return;
        event.preventDefault();
    });

    // The middle of the strip is still. Move closer to either end to speed up.
    // Accumulate fractional pixels so a slow hover also works on fast screens.
    let frame = null;
    let speed = 0;
    let lastTime = 0;
    let position = 0;

    function stopHover() {
        cancelAnimationFrame(frame);
        frame = null;
    }

    function scrollOnHover(time) {
        // The browser may timestamp the first frame just before pointermove.
        const seconds = Math.max(0, Math.min(time - lastTime, 50)) / 1000;
        lastTime = time;
        position += speed * seconds;
        viewport.scrollLeft = position;
        const end = viewport.scrollWidth - viewport.clientWidth;
        if ((speed < 0 && position <= 0) || (speed > 0 && position >= end)) {
            stopHover();
            return;
        }
        frame = requestAnimationFrame(scrollOnHover);
    }

    function followPointer(event) {
        if (event.pointerType !== 'mouse' || controls.hidden || reduceMotion.matches) return;
        const { left, width } = viewport.getBoundingClientRect();
        const offset = (event.clientX - left) / width - 0.5;
        if (Math.abs(offset) <= 0.12) {
            stopHover();
            return;
        }
        speed = Math.sign(offset) * (Math.abs(offset) - 0.12) * 850;
        if (frame === null) {
            position = viewport.scrollLeft;
            lastTime = performance.now();
            frame = requestAnimationFrame(scrollOnHover);
        }
    }

    viewport.addEventListener('pointermove', followPointer);
    viewport.addEventListener('pointerleave', stopHover);
    viewport.addEventListener('pointercancel', stopHover);
    viewport.addEventListener('wheel', stopHover, { passive: true });
    window.addEventListener('blur', stopHover);
    reduceMotion.addEventListener('change', stopHover);
    viewport.addEventListener('scroll', updateArrows, { passive: true });

    if ('ResizeObserver' in window) {
        // Toggling arrows changes the space available to the list. Wait until
        // the next frame to avoid resizing it inside its own notification.
        const observer = new ResizeObserver(() => requestAnimationFrame(measure));
        observer.observe(viewport);
        observer.observe(list);
    } else {
        window.addEventListener('resize', measure);
    }
    document.fonts.ready.then(measure);
    measure();
}


// Keep the case study readable even without browser dialog support.
function setupCaseStudies() {
    document.querySelectorAll('article dialog[id]').forEach(dialog => {
        const details = dialog.closest('article').querySelector('[data-case-content]');
        const triggers = document.querySelectorAll('[data-case-open][aria-controls="' + dialog.id + '"]');
        if (!dialog.showModal) {
            triggers.forEach(button => { button.hidden = true; });
            details.classList.remove('js:hidden');
            return;
        }

        dialog.querySelector('[data-case-body]').append(details.querySelector('div'));
        details.remove();
        let opener;
        triggers.forEach(button => {
            button.addEventListener('click', () => {
                opener = button;
                dialog.showModal();
                dialog.scrollTop = 0;
            });
        });
        dialog.querySelector('[data-case-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => opener?.focus({ preventScroll: true }));
        dialog.addEventListener('click', event => {
            // Clicks outside the visible box target the native dialog backdrop.
            if (event.target !== dialog) return;
            const box = dialog.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX > box.right ||
                    event.clientY < box.top || event.clientY > box.bottom) dialog.close();
        });
    });
}

// The footer and postcard use the same Nepal clock. Pause updates on hidden tabs.
function setupClocks() {
    const clocks = document.querySelectorAll('time[data-clock]');
    const format = new Intl.DateTimeFormat('en-US', {
        timeZone: clocks[0].dataset.clock, hour: 'numeric', minute: '2-digit',
    });
    let timer;
    function update() {
        clearTimeout(timer);
        if (document.hidden) return;
        const now = new Date();
        for (const clock of clocks) {
            clock.dateTime = now.toISOString();
            clock.textContent = format.format(now);
        }
        timer = setTimeout(update, 60000 - now.getTime() % 60000);
    }
    document.addEventListener('visibilitychange', update);
    update();
}

// Postcard. Announce the note only when the back is showing.
function setupPostcard() {
    const button = document.getElementById('flip-card');
    const note = document.getElementById('postcard-note');
    button.addEventListener('click', () => {
        const reading = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(reading));
        button.setAttribute('aria-label', reading ? 'Show postcard front' : 'Flip postcard to read a note');
        note.setAttribute('aria-hidden', String(!reading));
        note.previousElementSibling.setAttribute('aria-hidden', String(reading));
        if (reading) button.setAttribute('aria-describedby', note.id);
        else button.removeAttribute('aria-describedby');
    });
}

// Report success only after the browser confirms the copy. In an
// insecure context or with denied permission, select the text for manual copying.
function setupClipboard() {
    const button = document.querySelector('[data-copy]');
    if (!button) return;
    const status = document.getElementById('copy-status');
    let reset;
    button.addEventListener('click', async () => {
        const value = button.dataset.copy;
        clearTimeout(reset);
        try {
            await navigator.clipboard.writeText(value);
            status.textContent = button.dataset.copied;
            reset = setTimeout(() => { status.textContent = ''; }, 3500);
        } catch {
            const text = document.createElement('span');
            text.textContent = value;
            status.replaceChildren('Select and copy manually: ', text);
            const range = document.createRange();
            range.selectNodeContents(text);
            const selection = window.getSelection();
            selection?.removeAllRanges();
            selection?.addRange(range);
        }
    });
}

setupTheme();
setupClipboard();
document.querySelector('[data-print-ticket]')?.addEventListener('click', () => window.print());

const ticket = document.getElementById('pickup-ticket');
if (ticket && document.getElementById('share-options')) {
    import('./ticket-share.js').then(({ setupTicketShare }) => setupTicketShare(ticket))
        .catch(() => document.getElementById('share-options').remove());
}
const requestForm = document.getElementById('booking-form');
if (requestForm) {
    import('./print-request.js').then(({ setupPrintRequest }) => setupPrintRequest(requestForm, ticket))
        .catch(() => {
            document.getElementById('booking-error').textContent = 'Booking could not load. Refresh the page to try again.';
        });
} else if (ticket) {
    import('./ticket-image.js').then(({ prepareTicketImage }) => prepareTicketImage(ticket))
        .catch(() => {
            const help = document.getElementById('image-help');
            help.textContent = 'Image unavailable. Use Print / Save PDF or take a screenshot.';
            help.hidden = false;
        });
}

// Let the owner check a long password on a phone. Hide it again on submit or when leaving.
const reveal = document.querySelector('[data-show-password]');
if (reveal) {
    const password = document.getElementById(reveal.getAttribute('aria-controls'));
    const showPassword = visible => {
        password.type = visible ? 'text' : 'password';
        reveal.textContent = visible ? 'Hide password' : 'Show password';
    };
    reveal.hidden = false;
    reveal.addEventListener('click', () => showPassword(password.type === 'password'));
    password.form.addEventListener('submit', () => showPassword(false));
    password.form.addEventListener('reset', () => showPassword(false));
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) showPassword(false);
    });
}

if (document.getElementById('online-desk')) {
    import('./print-desk.js').then(({ setupDesk }) => setupDesk()).catch(() => {
        document.getElementById('desk-error').textContent = 'The dashboard could not load. Refresh the page to try again.';
    });
} else if (document.getElementById('print-lab-original')) {
    const panel = document.getElementById('print-lab-original');
    // The Laravel route is protected by the same owner session as the rest of the desk.
    const load = async () => {
        const response = await fetch(panel.dataset.source, { mode: 'same-origin', cache: 'no-store' });
        if (response.redirected || !response.ok) {
            const error = new Error('Could not load the table.');
            error.status = response.redirected ? 401 : response.status;
            throw error;
        }
        return response.json();
    };
    import('./print-lab.js').then(({ setupPrintLab }) => setupPrintLab(panel, load, () => window.location.reload()))
        .catch(() => { document.getElementById('lab-error').textContent = 'Reload to open the table.'; });
}

// The same Vite bundle runs on each page. Start only the components present here.
if (document.getElementById('navigation')) setupNavigation();
if (document.getElementById('tech-stack')) setupTechStack();
if (document.querySelector('[data-case-open]')) setupCaseStudies();
if (document.querySelector('[data-clock]')) setupClocks();
if (document.getElementById('flip-card')) setupPostcard();
