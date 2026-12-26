// Makes a terminal of the console page. Without this script the form works as an ordinary one.
'use strict';

const form = document.getElementById('console');
const input = document.getElementById('input');
const output = document.getElementById('output');
const buttons = form.querySelectorAll('button');
const history = [];
let position = 0;
let draft = '';
let busy = false;

document.querySelector('.keys').hidden = false;
output.scrollTop = output.scrollHeight;

// The command appears at once, so that a slow answer does not look like a lost click.
function start(text) {
    const section = document.createElement('section');
    section.className = 'result';
    const command = document.createElement('pre');
    command.className = 'input';
    command.textContent = text;
    const status = document.createElement('p');
    status.className = 'message text-body-secondary';
    status.textContent = 'Running…';
    section.append(command, status);
    output.append(section);
    section.scrollIntoView();

    return section;
}

function finish(section, html) {
    // The server has escaped everything in it.
    section.insertAdjacentHTML('afterend', html);
    section.nextElementSibling.scrollIntoView();
    section.remove();
}

function fail(section, message) {
    section.lastElementChild.className = 'message text-danger-emphasis';
    section.lastElementChild.textContent = message;
}

function setBusy(value) {
    busy = value;
    form.setAttribute('aria-busy', String(value));
    buttons.forEach((button) => { button.disabled = value; });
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
    // Read before the buttons are disabled, because a disabled one is left out.
    const fields = new URLSearchParams(new FormData(form, event.submitter));
    setBusy(true);
    const section = start(text);
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'X-Console': '1' },
            body: fields,
        });
        const body = await response.text();
        if (response.headers.get('Content-Type')?.startsWith('text/html')) {
            finish(section, body);
        } else {
            fail(section, body);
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
        fail(section, 'The server did not answer. Look at the log before you repeat the command: it may have run.');
    } finally {
        setBusy(false);
        input.focus();
    }
});

input.addEventListener('keydown', (event) => {
    if (event.isComposing) {
        return;
    }
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        if (!busy) {
            form.requestSubmit(form.querySelector('button:not([name])'));
        }
    } else if (event.key === 'ArrowUp' && !input.value.slice(0, input.selectionStart).includes('\n')) {
        event.preventDefault();
        recall(-1);
    } else if (event.key === 'ArrowDown' && !input.value.slice(input.selectionEnd).includes('\n')) {
        event.preventDefault();
        recall(1);
    }
});
