const readConfig = () => {
    const node = document.getElementById('incidents-config');
    if (!node) {
        return null;
    }

    try {
        return JSON.parse(node.textContent || '{}');
    } catch (error) {
        console.warn('incidents-config', error);
        return null;
    }
};

const text = (value) => String(value ?? '');

const initWeaponPicker = (picker, i18n) => {
    const input = picker.querySelector('[data-weapon-picker-input]');
    const hidden = picker.querySelector('[data-weapon-picker-value]');
    const menu = picker.querySelector('[data-weapon-picker-menu]');
    const results = picker.querySelector('[data-weapon-picker-results]');
    const selectedBox = picker.querySelector('[data-weapon-picker-selected]');
    const selectedSummary = picker.querySelector('[data-weapon-picker-selected-summary]');
    const selectedMeta = picker.querySelector('[data-weapon-picker-selected-meta]');
    const clearButton = picker.querySelector('[data-weapon-picker-clear]');
    const searchUrl = picker.dataset.searchUrl;
    let timer = null;

    const closeMenu = () => menu?.classList.add('hidden');

    const selectWeapon = (item) => {
        if (hidden) {
            hidden.value = String(item.id);
        }
        if (input) {
            input.value = item.summary || `${item.brand || '-'} / ${item.serial || '-'}`;
        }
        if (selectedSummary) {
            selectedSummary.textContent = item.summary || `${item.brand || '-'} / ${item.serial || '-'}`;
        }
        if (selectedMeta) {
            selectedMeta.textContent = `${item.client || 'Sin destino'} / vence ${item.permit_expires_label || 'Sin vencimiento'}`;
        }
        selectedBox?.classList.remove('hidden');
        closeMenu();
    };

    const renderResults = (items) => {
        if (!results) {
            return;
        }

        results.replaceChildren();

        if (!items.length) {
            const empty = document.createElement('p');
            empty.className = 'pf-empty';
            empty.textContent = i18n.noWeapons || 'Sin armas para esa búsqueda.';
            results.appendChild(empty);
            return;
        }

        items.forEach((item) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'ni-picker__option';

            ['client', 'brand', 'serial', 'permit_expires_label'].forEach((key) => {
                const span = document.createElement('span');
                span.textContent = text(item[key] || '—');
                button.appendChild(span);
            });

            button.addEventListener('click', () => selectWeapon(item));
            results.appendChild(button);
        });
    };

    const search = async (term) => {
        if (!searchUrl || !results) {
            return;
        }

        results.replaceChildren();
        const loading = document.createElement('p');
        loading.className = 'pf-empty';
        loading.textContent = i18n.searching || 'Buscando…';
        results.appendChild(loading);
        menu?.classList.remove('hidden');

        try {
            const url = new URL(searchUrl, window.location.origin);
            url.searchParams.set('q', term);
            const response = await fetch(url.toString(), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) {
                throw new Error('search failed');
            }
            const payload = await response.json();
            renderResults(Array.isArray(payload.items) ? payload.items : []);
        } catch (error) {
            results.replaceChildren();
            const err = document.createElement('p');
            err.className = 'pf-empty';
            err.textContent = i18n.searchError || 'No se pudo buscar armas.';
            results.appendChild(err);
            console.warn(error);
        }
    };

    input?.addEventListener('input', () => {
        if (hidden) {
            hidden.value = '';
        }
        selectedBox?.classList.add('hidden');
        window.clearTimeout(timer);
        timer = window.setTimeout(() => search(input.value.trim()), 220);
    });

    input?.addEventListener('focus', () => {
        if (input.value.trim() !== '') {
            search(input.value.trim());
        }
    });

    clearButton?.addEventListener('click', () => {
        if (hidden) {
            hidden.value = '';
        }
        if (input) {
            input.value = '';
            input.focus();
        }
        selectedBox?.classList.add('hidden');
        closeMenu();
    });

    document.addEventListener('click', (event) => {
        if (!picker.contains(event.target)) {
            closeMenu();
        }
    });
};

const initModalitySelects = (config) => {
    const typeSelects = Array.from(document.querySelectorAll('[data-incident-type-select]'));
    const modalitySelects = Array.from(document.querySelectorAll('[data-incident-modality-select]'));
    const i18n = config.i18n || {};

    const buildOptions = (select) => {
        const map = config.modalityMap || JSON.parse(select.dataset.modalityMap || '{}');
        const typeSelect = select.closest('form')?.querySelector('[data-incident-type-select]') || typeSelects[0];
        const selectedTypeId = String(typeSelect?.value || '');
        const selectedValue = String(select.dataset.selectedModality || select.value || '');
        const modalities = selectedTypeId && Array.isArray(map[selectedTypeId]) ? map[selectedTypeId] : [];

        select.replaceChildren();

        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = i18n.notApplicable || 'No aplica';
        select.appendChild(defaultOption);

        modalities.forEach((modality) => {
            const option = document.createElement('option');
            option.value = String(modality.id);
            option.textContent = modality.name;
            option.selected = selectedValue !== '' && selectedValue === String(modality.id);
            select.appendChild(option);
        });

        select.disabled = modalities.length === 0;
    };

    const syncAttachmentRule = (typeSelect) => {
        const hint = typeSelect.closest('form')?.querySelector('[data-attachment-rule]');
        if (!hint) {
            return;
        }

        const type = (config.types || []).find((item) => String(item.id) === String(typeSelect.value));
        if (!type) {
            hint.hidden = true;
            return;
        }

        hint.hidden = false;
        const message = type.requires_attachment
            ? (i18n.attachmentRequired || 'Este tipo de novedad requiere soporte documental.')
            : (i18n.attachmentOptional || 'El soporte documental es opcional para este tipo.');
        const paragraph = hint.querySelector('p');
        if (paragraph) {
            paragraph.textContent = message;
        } else {
            hint.textContent = message;
        }
        hint.classList.toggle('wd-flash--warn', Boolean(type.requires_attachment));
        hint.classList.toggle('wd-flash--ok', !type.requires_attachment);
        hint.classList.remove('wd-flash--danger');
    };

    typeSelects.forEach((typeSelect) => {
        typeSelect.addEventListener('change', () => {
            modalitySelects.forEach((modalitySelect) => {
                modalitySelect.dataset.selectedModality = '';
                buildOptions(modalitySelect);
            });
            syncAttachmentRule(typeSelect);
        });
        syncAttachmentRule(typeSelect);
    });

    modalitySelects.forEach(buildOptions);
};

const syncCloseOutcomeVisibility = (statusSelect) => {
    const targetId = statusSelect.dataset.targetOutcome;
    const outcomeWrap = targetId ? document.getElementById(targetId) : null;
    if (!outcomeWrap) {
        return;
    }

    const outcomeSelect = outcomeWrap.querySelector('[data-close-outcome-select]');
    const isCancelled = statusSelect.value === 'cancelled';
    outcomeWrap.hidden = isCancelled;
    outcomeWrap.classList.toggle('hidden', isCancelled);

    if (outcomeSelect) {
        outcomeSelect.required = !isCancelled;
        if (isCancelled) {
            outcomeSelect.value = '';
        }
    }
};

const bindCloseStatusSelects = (root = document) => {
    root.querySelectorAll('[data-close-status-select]').forEach((statusSelect) => {
        syncCloseOutcomeVisibility(statusSelect);
        statusSelect.addEventListener('change', () => syncCloseOutcomeVisibility(statusSelect));
    });
};

const bindCaseActionTabs = (root = document) => {
    root.querySelectorAll('[data-case-action-panel]').forEach((panel) => {
        const tabs = [...panel.querySelectorAll('[data-case-action]')];
        const panes = [...panel.querySelectorAll('[data-case-action-pane]')];
        if (tabs.length === 0 || panes.length === 0) {
            return;
        }

        const activate = (mode) => {
            tabs.forEach((tab) => {
                const on = tab.getAttribute('data-case-action') === mode;
                tab.classList.toggle('is-active', on);
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panes.forEach((pane) => {
                pane.hidden = pane.getAttribute('data-case-action-pane') !== mode;
            });
        };

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => activate(tab.getAttribute('data-case-action') || 'follow'));
        });

        const initial = tabs.find((tab) => tab.classList.contains('is-active'))?.getAttribute('data-case-action') || 'follow';
        activate(initial);
    });
};

let previewObjectUrl = null;

const revokePreviewObjectUrl = () => {
    if (previewObjectUrl) {
        URL.revokeObjectURL(previewObjectUrl);
        previewObjectUrl = null;
    }
};

const closeIncidentPreview = () => {
    const modal = document.getElementById('incident-preview-modal');
    const frame = document.getElementById('incident-preview-frame');
    const status = document.getElementById('incident-preview-status');
    revokePreviewObjectUrl();
    if (frame) {
        frame.hidden = true;
        frame.src = 'about:blank';
    }
    if (status) {
        status.hidden = true;
        status.textContent = '';
    }
    if (modal) {
        modal.hidden = true;
    }
    document.body.classList.remove('overflow-hidden');
};

const showPreviewStatus = (frame, status, message) => {
    if (frame) {
        frame.hidden = true;
        frame.src = 'about:blank';
    }
    if (status) {
        status.hidden = false;
        status.textContent = message;
    }
};

const openIncidentPreview = async (url, name, i18n) => {
    const modal = document.getElementById('incident-preview-modal');
    const frame = document.getElementById('incident-preview-frame');
    const status = document.getElementById('incident-preview-status');
    const title = document.getElementById('incident-preview-title');
    if (!modal || !frame) {
        return;
    }

    if (title) {
        title.textContent = name || i18n.previewTitle || 'Vista previa';
    }

    modal.hidden = false;
    document.body.classList.add('overflow-hidden');

    const looksPreviewable = String(url || '').toLowerCase().includes('/preview');
    if (!looksPreviewable) {
        showPreviewStatus(
            frame,
            status,
            i18n.previewUnavailable || 'Este formato no admite vista previa. Descárguelo para revisarlo.'
        );
        return;
    }

    if (status) {
        status.hidden = false;
        status.textContent = i18n.previewLoading || 'Cargando vista previa…';
    }
    frame.hidden = true;
    frame.src = 'about:blank';

    try {
        const response = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/pdf,image/*,*/*',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error(`preview ${response.status}`);
        }

        const contentType = String(response.headers.get('content-type') || '').toLowerCase();
        if (contentType.includes('text/html')) {
            throw new Error('preview html');
        }

        const blob = await response.blob();
        revokePreviewObjectUrl();
        previewObjectUrl = URL.createObjectURL(blob);

        if (status) {
            status.hidden = true;
            status.textContent = '';
        }
        frame.hidden = false;
        frame.src = previewObjectUrl;
    } catch (error) {
        revokePreviewObjectUrl();
        showPreviewStatus(
            frame,
            status,
            i18n.previewFailed || 'No se pudo abrir la vista previa. Use Descargar para revisar el archivo.'
        );
    }
};

const bindPreviewButtons = (root, i18n) => {
    root.querySelectorAll('[data-incident-preview]').forEach((button) => {
        button.addEventListener('click', () => {
            const url = button.getAttribute('data-incident-preview');
            if (!url) {
                return;
            }
            void openIncidentPreview(url, button.getAttribute('data-incident-preview-name') || '', i18n);
        });
    });
};

const bindPreviewModalChrome = () => {
    const modal = document.getElementById('incident-preview-modal');
    if (!modal || modal.dataset.ready === '1') {
        return;
    }
    modal.dataset.ready = '1';
    modal.querySelectorAll('[data-incident-preview-close]').forEach((el) => {
        el.addEventListener('click', () => closeIncidentPreview());
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeIncidentPreview();
        }
    });
    window.addEventListener('close-modal', (event) => {
        if (event.detail === 'weapon-incident-case') {
            closeIncidentPreview();
        }
    });
};

const loadCase = async (config, incidentId) => {
    const body = document.getElementById('incident-case-body');
    const title = document.getElementById('incident-case-title');
    const sub = document.getElementById('incident-case-sub');
    if (!body || !config?.caseUrlTemplate) {
        return;
    }

    const url = config.caseUrlTemplate.replace(config.casePlaceholder || '__INCIDENT__', String(incidentId));
    body.innerHTML = `<p class="pf-empty">${config.i18n?.loading || 'Cargando expediente…'}</p>`;
    if (title) {
        title.textContent = config.i18n?.caseTitle || 'Expediente';
    }
    if (sub) {
        sub.textContent = `#${incidentId}`;
    }

    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'weapon-incident-case' }));

    try {
        const response = await fetch(url, {
            headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
        });
        if (!response.ok) {
            throw new Error('case load failed');
        }
        const html = await response.text();
        body.innerHTML = html;
        bindCloseStatusSelects(body);
        bindCaseActionTabs(body);
        bindPreviewButtons(body, config.i18n || {});

        const panel = body.querySelector('[data-incident-case]');
        const serial = panel?.querySelector('.ni-pill__value')?.textContent?.trim();
        if (title && serial) {
            title.textContent = serial;
        }
    } catch (error) {
        body.innerHTML = `<p class="pf-empty">${config.i18n?.loadError || 'No se pudo cargar el expediente.'}</p>
            <button type="button" class="pf-btn" data-retry-case="${incidentId}">${config.i18n?.retry || 'Reintentar'}</button>`;
        body.querySelector('[data-retry-case]')?.addEventListener('click', () => loadCase(config, incidentId));
        console.warn(error);
    }
};

const initReportsIncidents = () => {
    if (!document.querySelector('[data-incident-module]')) {
        return;
    }

    const config = readConfig() || {};
    const i18n = config.i18n || {};

    document.querySelectorAll('[data-weapon-picker]').forEach((picker) => initWeaponPicker(picker, i18n));
    initModalitySelects(config);
    bindCloseStatusSelects(document);
    bindCaseActionTabs(document);
    bindPreviewModalChrome();

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-open-case]');
        if (opener) {
            event.preventDefault();
            loadCase(config, opener.getAttribute('data-open-case'));
        }
    });

    if (config.openCreate) {
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'weapon-incident-create' }));
    }

    if (config.openCaseId) {
        loadCase(config, config.openCaseId);
    }

    import('./reports-incidents-charts.js')
        .then(({ initIncidentCharts }) => initIncidentCharts(config))
        .catch((error) => console.warn('incident charts', error));
};

initReportsIncidents();
