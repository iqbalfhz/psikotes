// Riwayat di browser: ringkasan hasil disimpan di localStorage 'riwayat' dan tidak pernah dikirim ke server.
import { readStorage, removeStorage, writeStorage } from './storage.js';

const HISTORY_KEY = 'riwayat';
const HISTORY_PER_TEST = 20;
const historyDate = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

// Storage bisa diubah siapa saja di perangkat itu, jadi entri yang bentuknya aneh dibuang.
const isHistoryEntry = (entry) => typeof entry === 'object' && entry !== null
    && ['id', 'test', 'detail', 'score', 'extra'].every((field) => typeof entry[field] === 'string')
    && typeof entry.at === 'number' && !Number.isNaN(new Date(entry.at).getTime());

function readHistory() {
    let entries;

    try {
        entries = JSON.parse(readStorage(HISTORY_KEY));
    } catch (error) {
        if (!(error instanceof SyntaxError)) {
            throw error;
        }

        console.warn('Riwayat di localStorage rusak dan diabaikan:', error);

        return [];
    }

    return Array.isArray(entries) ? entries.filter(isHistoryEntry).sort((a, b) => b.at - a.at) : [];
}

function historyRow(template, entry) {
    const row = template.content.firstElementChild.cloneNode(true);
    const date = row.querySelector('[data-field=date]');

    row.querySelector('[data-field=score]').textContent = entry.score;
    row.querySelector('[data-field=summary]').textContent = [entry.detail, entry.extra].filter(Boolean).join(' · ');
    date.dateTime = new Date(entry.at).toISOString();
    date.textContent = historyDate.format(entry.at);

    return row;
}

function renderHistory() {
    const entries = readHistory();

    document.querySelectorAll('[data-history-list]').forEach((list) => {
        const template = list.parentElement.querySelector('template');
        const shown = entries
            .filter((entry) => entry.test === list.dataset.historyList)
            .slice(0, Number(list.dataset.limit) || undefined);

        list.replaceChildren(...shown.map((entry) => historyRow(template, entry)));
        list.parentElement.hidden = shown.length === 0;
    });

    document.querySelector('[data-history-empty]')?.toggleAttribute('hidden', entries.length > 0);
    document.querySelector('[data-history-actions]')?.toggleAttribute('hidden', entries.length === 0);
}

function saveEntry(element) {
    const entry = { ...JSON.parse(element.dataset.historyEntry), at: Date.now() };
    const entries = readHistory();

    // Halaman hasil yang dimuat ulang membawa token yang sama, jadi ID-nya sama dan tidak dicatat dua kali.
    if (entries.some((saved) => saved.id === entry.id)) {
        return;
    }

    const sameTest = entries.filter((saved) => saved.test === entry.test).slice(0, HISTORY_PER_TEST - 1);
    const otherTests = entries.filter((saved) => saved.test !== entry.test);

    if (!writeStorage(HISTORY_KEY, JSON.stringify([entry, ...sameTest, ...otherTests]))) {
        element.querySelector('[data-history-saved]').hidden = true;
        element.querySelector('[data-history-failed]').hidden = false;
    }
}

const historyEntry = document.querySelector('[data-history-entry]');

if (historyEntry) {
    saveEntry(historyEntry);
}

if (document.querySelector('[data-history-list]')) {
    renderHistory();

    document.querySelector('[data-history-clear]')?.addEventListener('click', () => {
        if (window.confirm('Hapus semua riwayat latihan di browser ini?')) {
            removeStorage(HISTORY_KEY);
            renderHistory();
        }
    });
}
