// Draw a portable PNG on the student's device. The ticket never goes to an image service.
const ink = '#151a27';
const blue = '#3056ed';
const muted = '#515969';
const font = (size, weight = 700) => weight + ' ' + size + 'px "DM Sans", sans-serif';

// Keep words together where possible. Also handle a long title without any spaces.
function wrapText(context, value, maxWidth) {
    const lines = [];
    let line = '';
    for (const word of value.split(/\s+/u)) {
        const combined = line ? line + ' ' + word : word;
        if (context.measureText(combined).width <= maxWidth) {
            line = combined;
            continue;
        }
        if (line) lines.push(line);
        line = '';
        for (const letter of word) {
            if (context.measureText(line + letter).width > maxWidth) {
                lines.push(line);
                line = '';
            }
            line += letter;
        }
    }
    lines.push(line);
    return lines;
}

let version = 0;

// An edit may happen while the browser is still drawing the previous request.
export function clearTicketImage() {
    version++;
    const save = document.getElementById('save-ticket');
    const help = document.getElementById('image-help');
    if (save.href) URL.revokeObjectURL(save.href);
    save.removeAttribute('href');
    save.hidden = true;
    help.hidden = true;
    help.querySelector('details').open = false;
    help.querySelector('img').removeAttribute('src');
}

export async function prepareTicketImage(ticket) {
    const current = ++version;
    await document.fonts.ready;
    const read = selector => ticket.querySelector(selector).textContent.trim();
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    context.font = font(22);
    const names = wrapText(context, read('[data-name]'), 340);
    const reports = wrapText(context, read('[data-report]'), 428);
    const payment = ticket.querySelectorAll('[data-payment]:not([hidden]) dl > div');

    // The image mirrors the ticket, including payment details only for a real receipt.
    const divider = 254 + (names.length + reports.length) * 30 + payment.length * 44;
    const height = divider + 210;
    canvas.width = 1080;
    canvas.height = height * 2;
    context.scale(2, 2);

    function text(value, x, y, size, color = ink, weight = 700, align = 'left') {
        context.font = font(size, weight);
        context.textAlign = align;
        context.fillStyle = color;
        context.fillText(value, x, y);
    }

    function panel(x, y, width, height, radius, color) {
        context.fillStyle = color;
        context.beginPath();
        context.roundRect(x, y, width, height, radius);
        context.fill();
    }

    const paper = '#edf2ff';
    panel(0, 0, 540, height, 0, paper);
    panel(20, 20, 500, height - 40, 28, '#fff');
    text('Aayushman.dev', 56, 65, 19, blue, 800);
    text(read('h2'), 56, 104, 29, ink, 800);
    panel(378, 65, 106, 39, 10, '#ffcb43');
    text(read('[data-discount]'), 431, 91, 19, ink, 800, 'center');

    text('Name', 56, 156, 16, muted);
    text('Copies', 484, 156, 16, muted, 700, 'right');
    text(read('[data-copies]'), 484, 186, 22, ink, 700, 'right');
    let y = 186;
    for (const name of names) {
        text(name, 56, y, 22);
        y += 30;
    }
    text('Lab report', 56, y + 14, 16, muted);
    y += 44;
    for (const report of reports) {
        text(report, 56, y, 22);
        y += 30;
    }

    if (payment.length) {
        panel(42, y - 3, 456, payment.length * 44, 14, paper);
        payment.forEach((row, index) => {
            const color = index === 1 ? blue : ink;
            const size = index === payment.length - 1 ? 22 : 18;
            text(row.querySelector('dt').textContent, 58, y + 26, size, color);
            text(row.querySelector('dd').textContent, 482, y + 26, size, color, 700, 'right');
            y += 44;
        });
    }

    context.strokeStyle = '#cdd0d6';
    context.lineWidth = 2;
    context.setLineDash([7, 6]);
    context.beginPath();
    context.moveTo(40, divider);
    context.lineTo(500, divider);
    context.stroke();
    for (const x of [20, 520]) {
        panel(x - 16, divider - 16, 32, 32, 16, paper);
    }

    const code = read('#ticket-code');
    text(read('[data-status]').toUpperCase(), 270, divider + 46, 16, muted, 700, 'center');
    text(code, 270, divider + 100, 40, blue, 800, 'center');
    text(read('[data-date]').replace(/\s+/gu, ' '), 270, divider + 145, 17, muted, 600, 'center');

    // Prepare the link before the click so mobile browsers can save it in one tap.
    const save = document.getElementById('save-ticket');
    const help = document.getElementById('image-help');
    const image = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
    if (current !== version) return;
    if (!image) throw new Error('Could not create the ticket image.');
    save.download = 'lab-' + ticket.dataset.kind + '-' + code + '.png';
    save.href = URL.createObjectURL(image);
    save.hidden = false;
    help.querySelector('img').src = save.href;
    help.hidden = false;
}
