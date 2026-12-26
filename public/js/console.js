// Makes a terminal of the console page. Without this script the form works as an ordinary one.
'use strict';

const form = document.getElementById('console');
const input = document.getElementById('input');
const output = document.getElementById('output');
const history = [];
let position = 0;
let draft = '';
let busy = false;

document.querySelector('.keys').hidden = false;
output.scrollTop = output.scrollHeight;

function show(html) {
    // The server has escaped everything in it.
    output.insertAdjacentHTML('beforeend', html);
    output.lastElementChild.scrollIntoView({ block: 'start' });
}

function problem(message) {
    const paragraph = document.createElement('p');
    paragraph.className = 'message text-danger-emphasis';
    paragraph.textContent = message;
    output.append(paragraph);
    paragraph.scrollIntoView();
}

function recall(step) {
    const next = position + step;
    if (next < 0 || next > history.length) {
        return;
    }
    if (position === history.length) {
        draft = input.value;
    }
    position = next;
    input.value = position === history.length ? draft : history[position];
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const text = input.value.trim();
    if (busy || text === '') {
        return;
    }
    busy = true;
    form.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'X-Console': '1' },
            body: new URLSearchParams(new FormData(form, event.submitter)),
        });
        const body = await response.text();
        if (response.headers.get('Content-Type')?.startsWith('text/html')) {
            show(body);
        } else {
            problem(body);
        }
        if (history.at(-1) !== text) {
            history.push(text);
        }
        position = history.length;
        // A dry run is usually followed by the same command, and a mistake by its correction.
        if (response.ok && event.submitter?.name !== 'dry-run') {
            input.value = '';
        }
    } catch {
        problem('The server did not answer. Look at the log before you repeat the command: it may have run.');
    } finally {
        busy = false;
        form.removeAttribute('aria-busy');
        input.focus();
    }
});

input.addEventListener('keydown', (event) => {
    if (event.isComposing) {
        return;
    }
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        form.requestSubmit(form.querySelector('button:not([name])'));
    } else if (event.key === 'ArrowUp' && !input.value.slice(0, input.selectionStart).includes('\n')) {
        event.preventDefault();
        recall(-1);
    } else if (event.key === 'ArrowDown' && !input.value.slice(input.selectionEnd).includes('\n')) {
        event.preventDefault();
        recall(1);
    }
});
