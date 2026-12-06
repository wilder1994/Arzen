export function initConfirmDialog() {
    const root = document.getElementById('arzen-confirm');
    if (!root || root.dataset.ready === '1') {
        return;
    }

    root.dataset.ready = '1';

    const title = root.querySelector('[data-confirm-title]');
    const message = root.querySelector('[data-confirm-message]');
    const accept = root.querySelector('[data-confirm-accept]');
    const cancelButtons = [...root.querySelectorAll('[data-confirm-cancel]')];
    let pending = null;

    const close = (accepted) => {
        root.hidden = true;
        document.body.classList.remove('overflow-hidden');
        const resolve = pending;
        pending = null;
        resolve?.(accepted);
    };

    const ask = (text, options = {}) => new Promise((resolve) => {
        if (pending) {
            pending(false);
        }

        pending = resolve;
        title.textContent = options.title || root.dataset.title || '';
        message.textContent = text;
        accept.textContent = options.confirmLabel || root.dataset.confirmLabel || '';
        accept.classList.toggle('sj-ui-btn--danger', options.tone === 'danger');
        accept.classList.toggle('sj-ui-btn--primary', options.tone !== 'danger');
        root.hidden = false;
        document.body.classList.add('overflow-hidden');
        accept.focus();
    });

    accept.addEventListener('click', () => close(true));
    cancelButtons.forEach((button) => button.addEventListener('click', () => close(false)));
    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close(false);
        }
    });

    window.ArzenConfirm = { ask };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
            return;
        }

        if (form.dataset.confirmBypass === '1') {
            delete form.dataset.confirmBypass;
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        ask(form.dataset.confirm, { tone: form.dataset.confirmTone || '' }).then((accepted) => {
            if (!accepted) {
                return;
            }

            form.dataset.confirmBypass = '1';
            form.requestSubmit();
        });
    }, true);

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-confirm]');
        if (!link) {
            return;
        }

        if (link.dataset.confirmBypass === '1') {
            delete link.dataset.confirmBypass;
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        ask(link.dataset.confirm, { tone: link.dataset.confirmTone || '' }).then((accepted) => {
            if (!accepted) {
                return;
            }

            link.dataset.confirmBypass = '1';
            link.click();
        });
    }, true);
}
