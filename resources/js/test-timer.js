// Halaman mengerjakan tes: timer mundur, hitungan terjawab, dan kirim otomatis saat waktu habis.
import { MS_PER_SECOND, SECONDS_PER_MINUTE } from './time.js';

const ENDING_WARNING_SECONDS = 60;
const testForm = document.querySelector('[data-test-form]');

const formatClock = (totalSeconds) => `${Math.floor(totalSeconds / SECONDS_PER_MINUTE)}:${String(totalSeconds % SECONDS_PER_MINUTE).padStart(2, '0')}`;

if (testForm) {
    const timer = testForm.querySelector('[data-timer]');
    const answeredCounter = testForm.querySelector('[data-answered]');
    const deadline = Date.now() + Number(timer.dataset.timer) * MS_PER_SECOND;
    let isSubmitting = false;

    const answeredCount = () => testForm.querySelectorAll('input[type=radio]:checked').length;

    const tick = () => {
        const remaining = Math.max(0, Math.round((deadline - Date.now()) / MS_PER_SECOND));

        timer.textContent = formatClock(remaining);
        timer.toggleAttribute('data-ending', remaining <= ENDING_WARNING_SECONDS);

        if (remaining === 0 && !isSubmitting) {
            isSubmitting = true;
            testForm.requestSubmit();
        }
    };

    tick();
    setInterval(tick, MS_PER_SECOND);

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
