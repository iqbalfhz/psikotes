// Tombol mode terang/gelap; pilihan disimpan di localStorage 'theme', tanpa pilihan ikut perangkat.
import { readStorage, writeStorage } from './storage.js';

const THEME_KEY = 'theme';
const root = document.documentElement;
const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
const toggle = document.querySelector('[data-theme-toggle]');

const hasExplicitChoice = () => ['light', 'dark'].includes(readStorage(THEME_KEY));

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

// Kalau storage diblokir, pilihan tetap berlaku di halaman ini tetapi tidak diingat.
toggle?.addEventListener('click', () => {
    const isDark = !root.classList.contains('dark');

    writeStorage(THEME_KEY, isDark ? 'dark' : 'light');
    applyTheme(isDark);
});
