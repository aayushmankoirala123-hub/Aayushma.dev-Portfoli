const get = id => document.getElementById(id);
const day = Math.floor((Date.now() + 20700000) / 86400000); // Midnight in Nepal (UTC+05:45).

// Each entry contains a question, three choices, the correct index and a short explanation.
const questions = [
    ['Which SQL clause filters individual rows?', ['ORDER BY', 'WHERE', 'GROUP BY'], 1, 'WHERE filters rows before grouping.'],
    ['Which HTML element marks the main content?', ['<nav>', '<aside>', '<main>'], 2, 'The main element identifies the central content for screen readers.'],
    ['Which HTTP response means a resource was created?', ['201', '404', '500'], 0, '201 Created usually follows a successful request to create something.'],
    ['Which Git command shows uncommitted changes by file?', ['git push', 'git status', 'git init'], 1, 'git status lists staged, unstaged and untracked files.'],
    ['What does 7 % 3 return in JavaScript?', ['2', '3', '1'], 2, 'Two groups of three fit into seven with one left over.'],
    ['Which CSS property adds space inside a border?', ['padding', 'margin', 'outline'], 0, 'Padding sits between the content and its border.'],
    ['Which column constraint uniquely identifies each row?', ['DEFAULT', 'PRIMARY KEY', 'NOT NULL'], 1, 'A primary key uniquely identifies each record in a table.'],
    ['Which PHP symbol starts a variable name?', ['#', '@', '$'], 2, 'For example, $price holds a value in PHP.'],
    ['What does JSON.parse turn a JSON string into?', ['A JavaScript value', 'An HTML file', 'A URL'], 0, 'It reads JSON text and returns the corresponding JavaScript value.'],
    ['Which CSS unit is relative to the root font size?', ['px', 'rem', 'vh'], 1, 'One rem equals the computed font size of the root element.'],
    ['What does a 404 response mean?', ['Created', 'Forbidden', 'Not found'], 2, 'The server could not find the requested resource.'],
    ['What is the last index in a JavaScript array of length 5?', ['4', '5', '6'], 0, 'JavaScript array indexes start at zero.'],
    ['Which SQL keyword combines rows from related tables?', ['LIMIT', 'JOIN', 'DISTINCT'], 1, 'A JOIN combines records using a matching condition.'],
    ['Which attribute describes an image for screen readers?', ['src', 'width', 'alt'], 2, 'Alternative text conveys the meaning of an image.'],
];

function read(key, fallback) {
    try {
        return JSON.parse(localStorage.getItem(key)) ?? fallback;
    } catch {
        return fallback;
    }
}

function write(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        get('note-status').textContent = 'Browser storage is unavailable. Changes will last until you reload.';
    }
}

function dailyQuiz() {
    const [question, choices, correct, explanation] = questions[day % questions.length];
    get('quiz-date').textContent = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Kathmandu', day: 'numeric', month: 'short',
    }).format(new Date());
    get('quiz-question').textContent = question;
    const buttons = choices.map((choice, index) => {
        const button = document.createElement('button');
        button.textContent = choice;
        button.className = 'min-h-11 cursor-pointer rounded-xl border border-outline bg-card px-4 text-sm font-bold enabled:hover:border-accent disabled:cursor-default';
        button.addEventListener('click', () => {
            answer(index);
            write('portfolio.quiz', { day, index });
        });
        get('quiz-choices').append(button);
        return button;
    });

    function answer(index) {
        for (const button of buttons) button.disabled = true;
        buttons[correct].textContent = '✓ ' + choices[correct];
        buttons[correct].classList.add('text-accent', 'border-accent');
        if (index !== correct) buttons[index].textContent += ' · Your pick';
        get('quiz-explanation').textContent = (index === correct ? 'Correct! ' : '') + explanation + ' Come back tomorrow for another question.';
    }
    const previous = read('portfolio.quiz', {});
    if (previous.day === day && Number.isInteger(previous.index) && buttons[previous.index]) answer(previous.index);
    get('daily-quiz').hidden = false;
}

function setupLibrary() {
    const key = 'portfolio.saved-notes';
    const savedFiles = read(key, []);
    const saved = new Set(Array.isArray(savedFiles) ? savedFiles : []);
    const notes = [...document.querySelectorAll('[data-note]')];
    const search = get('note-search');
    const subject = get('note-subject');
    const favorites = get('saved-notes');
    let savedOnly = false;

    function update() {
        const term = search.value.trim().toLowerCase();
        let visible = 0;
        for (const note of notes) {
            const button = note.querySelector('[data-save-note]');
            const active = saved.has(note.dataset.note);
            button.setAttribute('aria-pressed', String(active));
            button.textContent = active ? '★ Saved' : '☆ Save';
            const label = note.querySelector('h3').textContent + ' ' + note.dataset.subject;
            note.hidden = (savedOnly && !active) || (subject.value && note.dataset.subject !== subject.value) ||
                !label.toLowerCase().includes(term);
            if (!note.hidden) visible++;
        }
        favorites.setAttribute('aria-pressed', String(savedOnly));
        get('note-status').textContent = visible ? '' : savedOnly ? 'No saved notes match these filters.' : 'No matching notes.';
    }

    for (const note of notes) {
        const button = note.querySelector('[data-save-note]');
        button.hidden = false;
        button.addEventListener('click', () => {
            const file = note.dataset.note;
            if (saved.has(file)) saved.delete(file);
            else saved.add(file);
            update();
            write(key, [...saved]);
        });
    }
    search.addEventListener('input', update);
    subject.addEventListener('change', update);
    favorites.addEventListener('click', () => { savedOnly = !savedOnly; update(); });
    update();
    get('note-tools').hidden = false;
}

dailyQuiz();
if (get('note-tools')) setupLibrary();
