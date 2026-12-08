// Tes buta warna: satu pelat per layar. Tanpa JS semua pelat tampil berurutan.
const plateStepper = document.querySelector('[data-plate-stepper]');

if (plateStepper) {
    const steps = [...plateStepper.querySelectorAll('[data-plate-step]')];
    let current = 0;

    const currentInput = () => steps[current].querySelector('input');

    const showStep = (index) => {
        current = index;
        steps.forEach((step, stepIndex) => {
            step.hidden = stepIndex !== index;
        });
        window.scrollTo({ top: 0 });
        currentInput().focus({ preventScroll: true });
    };

    const goForward = () => {
        if (!currentInput().reportValidity()) {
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
            currentInput().value = '';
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
