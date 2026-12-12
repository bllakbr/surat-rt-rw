

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.matches('[data-loading-feedback]')) {
        return;
    }

    form.setAttribute('aria-busy', 'true');
    form.querySelector('[data-loading-message]')?.classList.remove('hidden');

    if (event.submitter instanceof HTMLButtonElement) {
        const submitter = event.submitter;
        setTimeout(() => {
            submitter.disabled = true;
        }, 0);
        submitter.querySelector('[data-loading-spinner]')?.classList.remove('hidden');
        const loadingLabel = submitter.querySelector('[data-loading-label]');
        if (loadingLabel) {
            loadingLabel.textContent = form.matches('form[action*="/register"]') ? 'Mendaftar...' : 'Memproses...';
        }
    }
});
