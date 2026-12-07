export function initTransfersHistory(root, i18n = {}) {
    const url = root.dataset.url;
    const body = root.querySelector('[data-history-body]');
    const emptyEl = root.querySelector('[data-history-empty]');
    const loadingEl = root.querySelector('[data-history-loading]');
    const moreBtn = root.querySelector('[data-history-more]');
    const metaEl = root.querySelector('[data-history-meta]');
    const filters = root.querySelectorAll('[data-history-status]');

    if (!url || !body) {
        return;
    }

    const state = { status: '', loaded: false, loading: false, nextPage: 1, requestId: 0 };

    const setLoading = (value) => {
        state.loading = value;
        if (loadingEl) loadingEl.hidden = !value;
        if (moreBtn) moreBtn.disabled = value;
    };

    const load = async ({ reset }) => {
        if (state.loading && !reset) {
            return;
        }

        if (reset) {
            state.nextPage = 1;
            body.innerHTML = '';
            if (emptyEl) emptyEl.hidden = true;
            if (moreBtn) moreBtn.hidden = true;
        }

        const requestId = ++state.requestId;
        setLoading(true);

        try {
            const query = new URLSearchParams({ page: String(state.nextPage) });
            if (state.status) query.set('status', state.status);

            const response = await fetch(`${url}?${query}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const data = await response.json();
            if (requestId !== state.requestId) {
                return;
            }

            body.insertAdjacentHTML('beforeend', data.html || '');
            state.nextPage = data.next_page;
            state.loaded = true;

            if (moreBtn) moreBtn.hidden = !data.next_page;
            if (emptyEl) emptyEl.hidden = data.total > 0;
            if (metaEl) {
                metaEl.textContent = data.total > 0
                    ? `${i18n.shown ?? ''} ${data.shown} ${i18n.of ?? ''} ${data.total}`.trim()
                    : '';
            }
        } catch (error) {
            console.warn('Historial de transferencias', error);
            if (emptyEl) {
                emptyEl.textContent = i18n.historyError ?? '';
                emptyEl.hidden = false;
            }
        } finally {
            if (requestId === state.requestId) {
                setLoading(false);
            }
        }
    };

    window.addEventListener('open-modal', (event) => {
        if (event.detail === 'transfer-history') {
            load({ reset: true });
        }
    });

    filters.forEach((button) => {
        button.addEventListener('click', () => {
            state.status = button.dataset.historyStatus || '';
            filters.forEach((other) => other.classList.toggle('is-active', other === button));
            load({ reset: true });
        });
    });

    moreBtn?.addEventListener('click', () => {
        if (state.nextPage) {
            load({ reset: false });
        }
    });
}
