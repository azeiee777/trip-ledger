/**
 * Behaviour shared by every page, driven by data attributes:
 *
 *   data-dialog-open="id"    open the <dialog> with that id
 *   data-dialog-close        close the dialog the button sits in
 *   data-open-on-load        dialog opens with the page (after failed validation)
 *   data-confirm="Question"  form asks for confirmation before it is sent
 *   data-copy="text"         button copies text to the clipboard
 */

export function openDialog(id) {
    const dialog = document.getElementById(id);

    if (dialog && !dialog.open) {
        dialog.showModal();
        document.documentElement.style.overflow = 'hidden';
        dialog.querySelector('[data-autofocus]')?.focus();
    }
}

export function initDialogs() {
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-dialog-open]');

        if (opener) {
            event.preventDefault();

            // "Do it another way" inside a dialog replaces that dialog
            if (opener.hasAttribute('data-dialog-close')) {
                opener.closest('dialog')?.close();
            }

            openDialog(opener.dataset.dialogOpen);

            return;
        }

        if (event.target.closest('[data-dialog-close]')) {
            event.target.closest('dialog')?.close();
        }
    });

    document.querySelectorAll('dialog').forEach((dialog) => {
        // A press that starts on the backdrop closes the dialog, unless a form
        // inside has been edited: losing typed data to a stray click is worse.
        dialog.addEventListener('mousedown', (event) => {
            if (event.target === dialog && !dialog.querySelector('form[data-dirty]')) {
                dialog.close();
            }
        });

        dialog.addEventListener('close', () => {
            if (!document.querySelector('dialog[open]')) {
                document.documentElement.style.overflow = '';
            }
        });

        dialog.addEventListener('input', (event) => {
            event.target.closest('form')?.setAttribute('data-dirty', '');
        });
    });

    const requested = document.querySelector('dialog[data-open-on-load]');

    if (requested) {
        openDialog(requested.id);
    }
}

export function initConfirm() {
    const dialog = document.getElementById('confirm-dialog');

    if (!dialog) {
        return;
    }

    let pending = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!form.dataset.confirm || form.dataset.confirmed) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        pending = form;

        dialog.querySelector('[data-confirm-title]').textContent = form.dataset.confirm;
        dialog.querySelector('[data-confirm-body]').textContent = form.dataset.confirmBody ?? '';
        dialog.querySelector('[data-confirm-accept]').textContent = form.dataset.confirmAction ?? 'Delete';
        openDialog('confirm-dialog');
    }, true);

    dialog.querySelector('[data-confirm-accept]').addEventListener('click', () => {
        if (pending) {
            pending.dataset.confirmed = 'true';
            pending.requestSubmit();
        }
    });

    dialog.addEventListener('close', () => {
        pending = null;
    });
}

/** One submission per form: show progress and ignore further clicks. */
export function initForms() {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (event.defaultPrevented || form.method === 'get' || form.method === 'dialog') {
            return;
        }

        if (form.dataset.submitting) {
            event.preventDefault();

            return;
        }

        form.dataset.submitting = 'true';

        const button = event.submitter ?? form.querySelector('[type="submit"]');
        button?.classList.add('is-loading');
        button?.setAttribute('aria-disabled', 'true');

        // The confirm button lives in its own dialog
        if (form.dataset.confirmed) {
            const accept = document.querySelector('[data-confirm-accept]');
            accept?.classList.add('is-loading');
            accept?.setAttribute('aria-disabled', 'true');
        }
    });

    // Coming back with the browser's back button restores the page as it was left
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        document.querySelectorAll('form[data-submitting]').forEach((form) => {
            delete form.dataset.submitting;
            delete form.dataset.confirmed;
        });
        document.querySelectorAll('.is-loading').forEach((button) => {
            button.classList.remove('is-loading');
            button.removeAttribute('aria-disabled');
        });
        document.querySelectorAll('dialog[open]').forEach((dialog) => dialog.close());
    });
}

export function initClipboard() {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy]');

        if (!button) {
            return;
        }

        const label = button.querySelector('[data-copy-label]') ?? button;
        const original = label.dataset.original ?? label.textContent;
        label.dataset.original = original;

        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            label.textContent = 'Copied';
        } catch {
            // Clipboard access needs HTTPS and permission; offer the text instead
            window.prompt('Copy this:', button.dataset.copy);
        }

        clearTimeout(button.copyTimer);
        button.copyTimer = setTimeout(() => {
            label.textContent = original;
        }, 2000);
    });
}

/** On narrow screens the tab row scrolls; start with the current tab in view. */
export function initTabs() {
    document.querySelectorAll('.tabs, .segmented').forEach((row) => {
        const current = row.querySelector('[aria-current]');

        if (current && row.scrollWidth > row.clientWidth) {
            row.scrollLeft = current.offsetLeft - (row.clientWidth - current.offsetWidth) / 2;
        }
    });
}
