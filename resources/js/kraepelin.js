// Tes koran: hitung mundur, waktu per lajur, papan angka, dan kirim otomatis setelah lajur terakhir.
import { MS_PER_SECOND } from './time.js';

const COUNTDOWN_SECONDS = 3;
const COLUMN_TICK_MS = 100;
const kraepelin = document.querySelector('[data-kraepelin]');

const isDigitKey = (key) => /^[0-9]$/.test(key);

if (kraepelin) {
    const intro = kraepelin.querySelector('[data-kraepelin-intro]');
    const stage = kraepelin.querySelector('[data-kraepelin-stage]');
    const countdown = kraepelin.querySelector('[data-countdown]');
    const columns = [...kraepelin.querySelectorAll('[data-column]')];
    const inputs = [...kraepelin.querySelectorAll('[data-answer-input]')];
    const columnWindow = kraepelin.querySelector('[data-column-window]');
    const columnNumber = kraepelin.querySelector('[data-column-number]');
    const timerLabel = kraepelin.querySelector('[data-column-timer]');
    const progress = kraepelin.querySelector('[data-column-progress]');
    const columnMs = Number(kraepelin.dataset.seconds) * MS_PER_SECOND;
    let current = 0;
    let typed = [];
    let deadline = 0;
    let isRunning = false;

    const slots = () => [...columns[current].querySelectorAll('[data-slot]')];

    const render = () => {
        const columnSlots = slots();

        columnSlots.forEach((slot, index) => {
            slot.textContent = typed[index] ?? '';
            slot.toggleAttribute('data-active', index === typed.length);
        });

        // Keep the pair being worked on in the middle of the window.
        const active = columnSlots[Math.min(typed.length, columnSlots.length - 1)];
        columnWindow.scrollTop = active.offsetTop - columnWindow.clientHeight / 2 + active.offsetHeight / 2;
    };

    const startColumn = (index) => {
        current = index;
        typed = [];
        columns.forEach((column, columnIndex) => {
            column.hidden = columnIndex !== index;
        });
        columnNumber.textContent = index + 1;
        deadline = Date.now() + columnMs;
        render();
    };

    const finishColumn = () => {
        inputs[current].value = typed.join('');

        if (current === columns.length - 1) {
            isRunning = false;
            kraepelin.requestSubmit();
        } else {
            startColumn(current + 1);
        }
    };

    const tick = () => {
        if (!isRunning) {
            return;
        }

        const remaining = Math.max(0, deadline - Date.now());
        timerLabel.textContent = Math.ceil(remaining / MS_PER_SECOND);
        progress.style.width = `${(remaining / columnMs) * 100}%`;

        if (remaining === 0) {
            finishColumn();
        }
    };

    const press = (key) => {
        if (!isRunning) {
            return;
        }

        if (key === 'Backspace') {
            typed.pop();
        } else if (isDigitKey(key) && typed.length < slots().length) {
            typed.push(key);
        }

        render();
    };

    const start = () => {
        intro.hidden = true;
        stage.hidden = false;
        isRunning = true;
        startColumn(0);
        setInterval(tick, COLUMN_TICK_MS);
    };

    const runCountdown = (onDone) => {
        let count = COUNTDOWN_SECONDS;
        countdown.hidden = false;
        countdown.textContent = count;

        const countdownStep = setInterval(() => {
            count -= 1;

            if (count > 0) {
                countdown.textContent = count;

                return;
            }

            clearInterval(countdownStep);
            onDone();
        }, MS_PER_SECOND);
    };

    kraepelin.addEventListener('click', (event) => {
        const key = event.target.closest('[data-key]')?.dataset.key;

        if (key) {
            press(key);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (isRunning && (isDigitKey(event.key) || event.key === 'Backspace')) {
            event.preventDefault();
            press(event.key);
        }
    });

    window.addEventListener('beforeunload', (event) => {
        if (isRunning) {
            event.preventDefault();
        }
    });

    kraepelin.querySelector('[data-kraepelin-start]').addEventListener('click', (event) => {
        event.currentTarget.hidden = true;
        runCountdown(start);
    });

    intro.hidden = false;
}
