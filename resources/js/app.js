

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

const password = document.querySelector('#password');
const passwordConfirmation = document.querySelector('#password_confirmation');
const passwordMatchError = document.querySelector('#password-match-error');

const updatePasswordMatch = () => {
    if (!(password instanceof HTMLInputElement)
        || !(passwordConfirmation instanceof HTMLInputElement)
        || !(passwordMatchError instanceof HTMLElement)) {
        return;
    }

    passwordMatchError.classList.toggle(
        'hidden',
        passwordConfirmation.value.length === 0
            || passwordConfirmation.value === password.value,
    );
};

password?.addEventListener('input', updatePasswordMatch);
passwordConfirmation?.addEventListener('input', updatePasswordMatch);

const header = document.querySelector('[data-site-header]');

const updateHeaderShadow = () => {
    header?.classList.toggle('is-scrolled', window.scrollY > 8);
};

updateHeaderShadow();
window.addEventListener('scroll', updateHeaderShadow, { passive: true });

const sectionLinks = [...document.querySelectorAll('[data-nav-link]')];
const trackedSections = [...new Set(sectionLinks
    .map((link) => document.querySelector(link.getAttribute('href')))
    .filter((section) => section instanceof HTMLElement))];

if ('IntersectionObserver' in window && trackedSections.length > 0) {
    const visibleSections = new Map();

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                visibleSections.set(entry.target.id, entry.intersectionRatio);
            } else {
                visibleSections.delete(entry.target.id);
            }
        });

        const active = [...visibleSections.entries()]
            .sort((a, b) => b[1] - a[1])[0]?.[0];

        if (active) {
            sectionLinks.forEach((link) => {
                link.setAttribute('aria-current',
                    link.getAttribute('href') === `#${active}` ? 'true' : 'false');
            });
        }
    }, {
        rootMargin: '-20% 0px -55% 0px',
        threshold: [0.05, 0.25, 0.5],
    });

    trackedSections.forEach((section) => observer.observe(section));
}

const backToTop = document.querySelector('[data-back-to-top]');
const backToTopTargets = [...document.querySelectorAll('a, button, input, select, textarea, [tabindex]:not([tabindex="-1"])')];

const updateBackToTop = () => {
    if (!(backToTop instanceof HTMLElement)) {
        return;
    }

    const scrollThresholdReached = window.scrollY > window.innerHeight * 1.5;
    const buttonRect = backToTop.getBoundingClientRect();
    const overlapsInteractiveElement = scrollThresholdReached && backToTopTargets.some((target) => {
        if (!(target instanceof HTMLElement) || target.getClientRects().length === 0) {
            return false;
        }

        const targetRect = target.getBoundingClientRect();

        return buttonRect.left < targetRect.right
            && buttonRect.right > targetRect.left
            && buttonRect.top < targetRect.bottom
            && buttonRect.bottom > targetRect.top;
    });
    const visible = scrollThresholdReached && !overlapsInteractiveElement;

    backToTop.classList.toggle('pointer-events-none', !visible);
    backToTop.classList.toggle('opacity-0', !visible);
    backToTop.classList.toggle('translate-y-3', !visible);
    backToTop.setAttribute('aria-hidden', visible ? 'false' : 'true');
    backToTop.tabIndex = visible ? 0 : -1;
};

updateBackToTop();
window.addEventListener('scroll', updateBackToTop, { passive: true });
window.addEventListener('resize', updateBackToTop);
backToTop?.addEventListener('click', () => {
    window.scrollTo({
        top: 0,
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
    });
});

const letterDialog = document.querySelector('#letter-requirements-dialog');

if (typeof HTMLDialogElement !== 'undefined' && letterDialog instanceof HTMLDialogElement) {
    let dialogTrigger = null;
    let scrollLocked = false;

    const parseDialogData = (value) => {
        if (!value) {
            return [];
        }

        try {
            const parsed = JSON.parse(value);
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    };

    const lockPageScroll = () => {
        if (scrollLocked) {
            return;
        }

        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
        scrollLocked = true;
    };

    const unlockPageScroll = () => {
        if (!scrollLocked) {
            return;
        }

        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
        scrollLocked = false;
    };

    const closeLetterDialog = () => {
        if (!letterDialog.open) {
            return;
        }

        letterDialog.classList.add('is-closing');
        window.setTimeout(() => {
            letterDialog.classList.remove('is-closing');
            letterDialog.close();
            unlockPageScroll();
            dialogTrigger?.focus({ preventScroll: true });
        }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180);
    };

    document.querySelectorAll('[data-letter-dialog-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            if (!(trigger instanceof HTMLButtonElement)) {
                return;
            }

            dialogTrigger = trigger;
            const title = trigger.dataset.title || 'Jenis Surat';
            const description = trigger.dataset.description || '';
            const attachments = parseDialogData(trigger.dataset.attachments);
            const fields = parseDialogData(trigger.dataset.fields);
            const ctaUrl = trigger.dataset.ctaUrl || '#';
            const ctaLabel = trigger.dataset.ctaLabel || 'Ajukan Surat';
            const ctaDisabled = trigger.dataset.ctaDisabled === 'true';

            const titleElement = letterDialog.querySelector('#letter-dialog-title');
            const descriptionElement = letterDialog.querySelector('#letter-dialog-description');
            const attachmentsElement = letterDialog.querySelector('[data-dialog-attachments]');
            const fieldsElement = letterDialog.querySelector('[data-dialog-fields]');
            const ctaElement = letterDialog.querySelector('[data-dialog-cta]');
            const ctaLabelElement = letterDialog.querySelector('[data-dialog-cta-label]');

            if (titleElement) titleElement.textContent = title;
            if (descriptionElement) descriptionElement.textContent = description;

            if (attachmentsElement) {
                attachmentsElement.replaceChildren();
                if (attachments.length === 0) {
                    const item = document.createElement('li');
                    item.textContent = 'Tidak ada lampiran khusus.';
                    attachmentsElement.append(item);
                } else {
                    attachments.forEach((attachment) => {
                        const item = document.createElement('li');
                        item.className = 'flex items-start gap-2.5';
                        item.innerHTML = '<span class="mt-1.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700" aria-hidden="true"><svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg></span>';
                        const label = document.createElement('span');
                        label.textContent = attachment;
                        item.append(label);
                        attachmentsElement.append(item);
                    });
                }
            }

            if (fieldsElement) {
                fieldsElement.textContent = fields.length > 0 ? fields.join(', ') : 'Tidak ada data tambahan';
            }
            if (ctaElement instanceof HTMLAnchorElement) {
                if (ctaDisabled) {
                    ctaElement.removeAttribute('href');
                    ctaElement.setAttribute('aria-disabled', 'true');
                    ctaElement.setAttribute('tabindex', '-1');
                    ctaElement.classList.remove('bg-brand-500', 'hover:bg-brand-600');
                    ctaElement.classList.add('bg-gray-200', 'text-gray-500', 'cursor-not-allowed');
                } else {
                    ctaElement.href = ctaUrl;
                    ctaElement.removeAttribute('aria-disabled');
                    ctaElement.removeAttribute('tabindex');
                    ctaElement.classList.add('bg-brand-500', 'hover:bg-brand-600');
                    ctaElement.classList.remove('bg-gray-200', 'text-gray-500', 'cursor-not-allowed');
                }
            }
            if (ctaLabelElement) ctaLabelElement.textContent = ctaDisabled ? 'Verifikasi profil diperlukan' : ctaLabel;

            lockPageScroll();
            letterDialog.showModal();
            letterDialog.querySelector('[data-dialog-close]')?.focus({ preventScroll: true });
        });
    });

    letterDialog.querySelectorAll('[data-dialog-close]').forEach((button) => {
        button.addEventListener('click', closeLetterDialog);
    });

    letterDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        closeLetterDialog();
    });

    letterDialog.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeLetterDialog();
        }
    });

    letterDialog.addEventListener('click', (event) => {
        if (event.target === letterDialog) {
            closeLetterDialog();
        }
    });

    letterDialog.addEventListener('close', () => {
        unlockPageScroll();
        dialogTrigger?.focus({ preventScroll: true });
    });
} else if (letterDialog instanceof HTMLElement) {
    let fallbackTrigger = null;

    const closeFallbackDialog = () => {
        letterDialog.removeAttribute('open');
        letterDialog.classList.remove('is-closing');
        document.documentElement.style.overflow = '';
        document.body.style.overflow = '';
        fallbackTrigger?.focus({ preventScroll: true });
    };

    document.querySelectorAll('[data-letter-dialog-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            if (!(trigger instanceof HTMLButtonElement)) {
                return;
            }

            fallbackTrigger = trigger;
            const titleElement = letterDialog.querySelector('#letter-dialog-title');
            const descriptionElement = letterDialog.querySelector('#letter-dialog-description');
            const attachmentsElement = letterDialog.querySelector('[data-dialog-attachments]');
            const fieldsElement = letterDialog.querySelector('[data-dialog-fields]');
            const ctaElement = letterDialog.querySelector('[data-dialog-cta]');
            const ctaLabelElement = letterDialog.querySelector('[data-dialog-cta-label]');
            let attachments = [];
            let fields = [];

            try {
                attachments = JSON.parse(trigger.dataset.attachments || '[]');
                fields = JSON.parse(trigger.dataset.fields || '[]');
            } catch {
                attachments = [];
                fields = [];
            }

            if (titleElement) titleElement.textContent = trigger.dataset.title || 'Jenis Surat';
            if (descriptionElement) descriptionElement.textContent = trigger.dataset.description || '';

            if (attachmentsElement) {
                attachmentsElement.replaceChildren();
                if (attachments.length === 0) {
                    const item = document.createElement('li');
                    item.textContent = 'Tidak ada lampiran khusus.';
                    attachmentsElement.append(item);
                } else {
                    attachments.forEach((attachment) => {
                        const item = document.createElement('li');
                        item.className = 'flex items-start gap-2.5';
                        const label = document.createElement('span');
                        label.textContent = attachment;
                        item.append(label);
                        attachmentsElement.append(item);
                    });
                }
            }
            if (fieldsElement) {
                fieldsElement.textContent = fields.length > 0 ? fields.join(', ') : 'Tidak ada data tambahan';
            }
            if (ctaElement instanceof HTMLAnchorElement) ctaElement.href = trigger.dataset.ctaUrl || '#';
            if (ctaLabelElement) ctaLabelElement.textContent = trigger.dataset.ctaLabel || 'Ajukan Surat';

            document.documentElement.style.overflow = 'hidden';
            document.body.style.overflow = 'hidden';
            letterDialog.setAttribute('open', '');
            letterDialog.querySelector('[data-dialog-close]')?.focus({ preventScroll: true });
        });
    });

    letterDialog.querySelectorAll('[data-dialog-close]').forEach((button) => {
        button.addEventListener('click', closeFallbackDialog);
    });

    letterDialog.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeFallbackDialog();
        }
    });
}
