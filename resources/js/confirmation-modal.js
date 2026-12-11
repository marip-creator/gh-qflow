/**
 * QFlow reusable confirmation modal.
 *
 * Add data-confirm-title and data-confirm-message to a form.
 * Optional: data-confirm-label, data-confirm-cancel-label, data-confirm-tone.
 * Tone values: danger (default), warning, primary.
 */
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('qflow-confirm-modal');
    if (!modal) return;

    const title = document.getElementById('qflow-confirm-title');
    const message = document.getElementById('qflow-confirm-message');
    const icon = document.getElementById('qflow-confirm-icon');
    const cancelButton = document.getElementById('qflow-confirm-cancel');
    const acceptButton = document.getElementById('qflow-confirm-accept');

    if (!title || !message || !icon || !cancelButton || !acceptButton) return;

    const bypassForms = new WeakSet();
    let pendingForm = null;
    let pendingSubmitter = null;
    let previousFocus = null;
    let isSubmitting = false;

    const tones = {
        danger: {
            icon: 'bg-red-100 text-red-700',
            button: 'bg-red-600 hover:bg-red-700 focus:ring-red-500',
        },
        warning: {
            icon: 'bg-amber-100 text-amber-800',
            button: 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500',
        },
        primary: {
            icon: 'bg-blue-100 text-blue-700',
            button: 'bg-blue-600 hover:bg-blue-700 focus:ring-blue-500',
        },
    };

    const openModal = (form, submitter) => {
        pendingForm = form;
        pendingSubmitter = submitter;
        previousFocus = document.activeElement;
        isSubmitting = false;

        title.textContent = form.dataset.confirmTitle || 'Please confirm';
        message.textContent = form.dataset.confirmMessage || 'Are you sure you want to continue?';
        cancelButton.textContent = form.dataset.confirmCancelLabel || 'Go Back';
        acceptButton.textContent = form.dataset.confirmLabel || 'Confirm';
        acceptButton.disabled = false;

        const tone = tones[form.dataset.confirmTone] ? form.dataset.confirmTone : 'danger';
        icon.className = `mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full ${tones[tone].icon}`;
        acceptButton.className = `inline-flex min-h-11 flex-1 items-center justify-center rounded-lg px-4 py-2.5 text-sm font-semibold text-white transition focus:outline-none focus:ring-2 focus:ring-offset-2 ${tones[tone].button}`;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        cancelButton.focus();
    };

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');

        pendingForm = null;
        pendingSubmitter = null;
        isSubmitting = false;

        if (previousFocus instanceof HTMLElement) previousFocus.focus();
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-message')) return;

        if (bypassForms.has(form)) {
            bypassForms.delete(form);
            return;
        }

        event.preventDefault();
        if (pendingForm || isSubmitting) return;

        openModal(form, event.submitter || null);
    });

    cancelButton.addEventListener('click', closeModal);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });

    acceptButton.addEventListener('click', () => {
        if (!pendingForm || isSubmitting) return;

        const form = pendingForm;
        const submitter = pendingSubmitter;

        // Keep the dialog open if required fields or native constraints are invalid.
        if (!form.reportValidity()) return;

        isSubmitting = true;
        acceptButton.disabled = true;
        acceptButton.textContent = 'Please wait...';

        // requestSubmit preserves submit-button name/value and native validation.
        // The WeakSet allows exactly this confirmed submission through the delegated handler.
        bypassForms.add(form);
        closeModal();

        if (submitter && submitter.isConnected && submitter.form === form) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (modal.classList.contains('hidden')) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();
            return;
        }

        if (event.key === 'Tab') {
            const focusable = [...modal.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')]
                .filter((element) => element instanceof HTMLElement && element.offsetParent !== null);

            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
});
