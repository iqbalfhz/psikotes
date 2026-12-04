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
