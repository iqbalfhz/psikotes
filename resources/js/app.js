// Tombol mode terang/gelap; pilihan disimpan di localStorage 'theme', tanpa pilihan ikut perangkat.
const root = document.documentElement;
const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
const toggle = document.querySelector('[data-theme-toggle]');

const hasExplicitChoice = () => ['light', 'dark'].includes(localStorage.getItem('theme'));

function applyTheme(isDark) {
    root.classList.toggle('dark', isDark);
    toggle?.setAttribute('aria-pressed', String(isDark));
}

applyTheme(root.classList.contains('dark'));

systemDark.addEventListener('change', (event) => {
    if (!hasExplicitChoice()) {
        applyTheme(event.matches);
    }
});

toggle?.addEventListener('click', () => {
    const isDark = !root.classList.contains('dark');

    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    applyTheme(isDark);
});

// Halaman mengerjakan tes: timer mundur, hitungan terjawab, dan kirim otomatis saat waktu habis.
const testForm = document.querySelector('[data-test-form]');

if (testForm) {
    const timer = testForm.querySelector('[data-timer]');
    const answeredCounter = testForm.querySelector('[data-answered]');
    const deadline = Date.now() + Number(timer.dataset.timer) * 1000;
    let isSubmitting = false;

    const answeredCount = () => testForm.querySelectorAll('input[type=radio]:checked').length;

    const tick = () => {
        const remaining = Math.max(0, Math.round((deadline - Date.now()) / 1000));

        timer.textContent = `${Math.floor(remaining / 60)}:${String(remaining % 60).padStart(2, '0')}`;
        timer.toggleAttribute('data-ending', remaining <= 60);

        if (remaining === 0 && !isSubmitting) {
            isSubmitting = true;
            testForm.requestSubmit();
        }
    };

    tick();
    setInterval(tick, 1000);

    testForm.addEventListener('change', () => {
        answeredCounter.textContent = answeredCount();
    });

    testForm.addEventListener('submit', () => {
        isSubmitting = true;
    });

    // Jangan sampai jawaban hilang karena halaman tertutup tanpa sengaja.
    window.addEventListener('beforeunload', (event) => {
        if (!isSubmitting && answeredCount() > 0) {
            event.preventDefault();
        }
    });
}

// Tes buta warna: satu pelat per layar. Tanpa JS semua pelat tampil berurutan.
const plateStepper = document.querySelector('[data-plate-stepper]');

if (plateStepper) {
    const steps = [...plateStepper.querySelectorAll('[data-plate-step]')];
    let current = 0;

    const showStep = (index) => {
        current = index;
        steps.forEach((step, stepIndex) => {
            step.hidden = stepIndex !== index;
        });
        window.scrollTo({ top: 0 });
        steps[index].querySelector('input').focus({ preventScroll: true });
    };

    const goForward = () => {
        const input = steps[current].querySelector('input');

        if (!input.reportValidity()) {
            return;
        }

        if (current === steps.length - 1) {
            plateStepper.requestSubmit();
        } else {
            showStep(current + 1);
        }
    };

    plateStepper.querySelectorAll('[data-step-controls]').forEach((controls) => {
        controls.hidden = false;
    });
    plateStepper.querySelector('[data-no-script-submit]').hidden = true;

    plateStepper.addEventListener('click', (event) => {
        const button = event.target.closest('button[type=button]');

        if (button?.hasAttribute('data-step-next')) {
            goForward();
        } else if (button?.hasAttribute('data-step-prev')) {
            showStep(current - 1);
        } else if (button?.hasAttribute('data-step-unseen')) {
            steps[current].querySelector('input').value = '';
            goForward();
        }
    });

    // Enter pindah ke pelat berikutnya, bukan langsung mengirim formulir.
    plateStepper.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('input')) {
            event.preventDefault();
            goForward();
        }
    });

    showStep(0);
}

// Tes koran: hitung mundur, waktu per lajur, papan angka, dan kirim otomatis setelah lajur terakhir.
const kraepelin = document.querySelector('[data-kraepelin]');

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
    const seconds = Number(kraepelin.dataset.seconds);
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
        deadline = Date.now() + seconds * 1000;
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
        timerLabel.textContent = Math.ceil(remaining / 1000);
        progress.style.width = `${(remaining / (seconds * 1000)) * 100}%`;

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
        } else if (/^[0-9]$/.test(key) && typed.length < slots().length) {
            typed.push(key);
        }

        render();
    };

    kraepelin.addEventListener('click', (event) => {
        const key = event.target.closest('[data-key]')?.dataset.key;

        if (key) {
            press(key);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (isRunning && (/^[0-9]$/.test(event.key) || event.key === 'Backspace')) {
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
        let count = 3;
        event.currentTarget.hidden = true;
        countdown.hidden = false;
        countdown.textContent = count;

        const countdownStep = setInterval(() => {
            count -= 1;

            if (count > 0) {
                countdown.textContent = count;

                return;
            }

            clearInterval(countdownStep);
            intro.hidden = true;
            stage.hidden = false;
            isRunning = true;
            startColumn(0);
            setInterval(tick, 100);
        }, 1000);
    });

    intro.hidden = false;
}

// Riwayat di browser: ringkasan hasil disimpan di localStorage 'riwayat' dan tidak pernah dikirim ke server.
const HISTORY_KEY = 'riwayat';
const HISTORY_PER_TEST = 20;
const historyDate = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

// Storage bisa diubah siapa saja di perangkat itu, jadi entri yang bentuknya aneh dibuang.
const isHistoryEntry = (entry) => typeof entry === 'object' && entry !== null
    && ['id', 'test', 'detail', 'score', 'extra'].every((field) => typeof entry[field] === 'string')
    && typeof entry.at === 'number' && !Number.isNaN(new Date(entry.at).getTime());

function readHistory() {
    try {
        const entries = JSON.parse(localStorage.getItem(HISTORY_KEY));

        return Array.isArray(entries) ? entries.filter(isHistoryEntry).sort((a, b) => b.at - a.at) : [];
    } catch {
        return [];
    }
}

function renderHistory() {
    const entries = readHistory();

    document.querySelectorAll('[data-history-list]').forEach((list) => {
        const template = list.parentElement.querySelector('template');
        const shown = entries
            .filter((entry) => entry.test === list.dataset.historyList)
            .slice(0, Number(list.dataset.limit) || undefined);

        list.replaceChildren(...shown.map((entry) => {
            const row = template.content.firstElementChild.cloneNode(true);
            const date = row.querySelector('[data-field=date]');

            row.querySelector('[data-field=score]').textContent = entry.score;
            row.querySelector('[data-field=summary]').textContent = [entry.detail, entry.extra].filter(Boolean).join(' · ');
            date.dateTime = new Date(entry.at).toISOString();
            date.textContent = historyDate.format(entry.at);

            return row;
        }));
        list.parentElement.hidden = shown.length === 0;
    });

    document.querySelector('[data-history-empty]')?.toggleAttribute('hidden', entries.length > 0);
    document.querySelector('[data-history-actions]')?.toggleAttribute('hidden', entries.length === 0);
}

const historyEntry = document.querySelector('[data-history-entry]');

if (historyEntry) {
    const entry = { ...JSON.parse(historyEntry.dataset.historyEntry), at: Date.now() };
    const entries = readHistory();

    // Halaman hasil yang dimuat ulang membawa token yang sama, jadi ID-nya sama dan tidak dicatat dua kali.
    if (!entries.some((saved) => saved.id === entry.id)) {
        let kept = 0;
        const updated = [entry, ...entries].filter((saved) => saved.test !== entry.test || ++kept <= HISTORY_PER_TEST);

        try {
            localStorage.setItem(HISTORY_KEY, JSON.stringify(updated));
        } catch {
            // Storage penuh atau diblokir; halaman hasil tetap bisa dibaca.
        }
    }
}

if (document.querySelector('[data-history-list]')) {
    renderHistory();

    document.querySelector('[data-history-clear]')?.addEventListener('click', () => {
        if (window.confirm('Hapus semua riwayat latihan di browser ini?')) {
            try {
                localStorage.removeItem(HISTORY_KEY);
            } catch {
                // Storage diblokir, jadi memang tidak ada yang tersimpan.
            }
            renderHistory();
        }
    });
}
