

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
        event.submitter.disabled = true;
    }
});
