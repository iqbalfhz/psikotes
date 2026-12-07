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
