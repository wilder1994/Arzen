const openModal = (name) => window.dispatchEvent(new CustomEvent('open-modal', { detail: name }));
const closeModal = (name) => window.dispatchEvent(new CustomEvent('close-modal', { detail: name }));

const readConfig = () => {
    const node = document.getElementById('transfers-config');
    if (!node) {
        return null;
    }

    try {
        return JSON.parse(node.textContent || '{}');
    } catch (error) {
        console.warn('transfers-config inválido', error);

        return null;
    }
};

const toggleOptions = (select, visibleWhen) => {
    if (!select) {
        return;
    }

    select.querySelectorAll('option').forEach((option) => {
        option.hidden = option.value ? !visibleWhen(option) : false;
    });
};

function initCancelModal(config) {
    const form = document.getElementById('cancel-transfer-form');
    const weaponEl = document.getElementById('cancel-transfer-weapon');

    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-cancel-action]');
        if (!button || !form) {
            return;
        }

        form.action = button.dataset.cancelAction || '';
        if (weaponEl) {
            const code = button.dataset.transferCode || '';
            weaponEl.textContent = code ? `${config.i18n.weapon}: ${code}` : '';
        }
        openModal('cancel-transfer');
    });
}

function initAcceptModal(config) {
    const form = document.getElementById('accept-transfer-form');
    const codeEl = document.getElementById('accept-transfer-code');
    const summaryEl = document.getElementById('accept-transfer-summary');
    const client = document.getElementById('accept-client');
    const post = document.getElementById('accept-post');
    const worker = document.getElementById('accept-worker');
    const postLabel = document.getElementById('accept-post-label');
    const postHint = document.getElementById('accept-ammo-hint');
    const warning = document.getElementById('accept-armerillo-warning');
    const submit = document.getElementById('accept-submit');
    let requiresArmerillo = false;

    if (!form) {
        return;
    }

    const applyArmerilloMode = (requires) => {
        requiresArmerillo = Boolean(requires);
        if (post) post.required = requiresArmerillo;
        if (postLabel) postLabel.textContent = requiresArmerillo ? config.i18n.armerilloLabel : config.i18n.postOptional;
        if (postHint) postHint.textContent = requiresArmerillo ? config.i18n.armerilloHint : config.i18n.postHint;
    };

    const filterClientsForRecipient = (allowedCsv) => {
        const allowed = allowedCsv
            ? String(allowedCsv).split(',').map((id) => id.trim()).filter(Boolean)
            : [];
        toggleOptions(client, (option) => allowed.includes(option.value));
    };

    const filterByClient = (clientId) => {
        const cid = clientId ? String(clientId) : '';
        const sameClient = (option) => cid !== '' && String(option.dataset.clientId || '') === cid;
        const postAllowed = (option) => sameClient(option)
            && (!requiresArmerillo || option.dataset.custodyRole === config.armerilloRole);
        toggleOptions(post, postAllowed);
        toggleOptions(worker, sameClient);

        const available = post ? [...post.options].filter((option) => option.value && !option.hidden).length : 0;
        const missing = requiresArmerillo && cid !== '' && available === 0;
        if (post && post.value && post.selectedOptions[0]?.hidden) post.value = '';
        if (warning) warning.hidden = !missing;
        if (submit) submit.disabled = missing;
    };

    const fill = ({ action, code, summary, allowedClientIds, values, requires }) => {
        form.action = action || '';
        applyArmerilloMode(requires);
        if (codeEl) {
            codeEl.textContent = code ? `${config.i18n.weapon}: ${code}` : '';
        }
        if (summaryEl) {
            summaryEl.textContent = summary || '';
        }
        filterClientsForRecipient(allowedClientIds || '');
        if (client) client.value = values?.client_id ? String(values.client_id) : '';
        if (post) post.value = values?.post_id ? String(values.post_id) : '';
        if (worker) worker.value = values?.worker_id ? String(values.worker_id) : '';
        filterByClient(client?.value || '');
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-transfer-action]');
        if (!button) {
            return;
        }

        const people = [button.dataset.transferFrom, button.dataset.transferTo].filter(Boolean).join(' → ');
        fill({
            action: button.dataset.transferAction,
            code: button.dataset.transferCode,
            summary: [people, button.dataset.transferLoad].filter(Boolean).join(' · '),
            allowedClientIds: button.dataset.allowedClientIds,
            requires: button.dataset.requiresArmerillo === '1',
        });
        openModal('accept-transfer');
    });

    client?.addEventListener('change', () => {
        if (!client.value) {
            if (post) post.value = '';
            if (worker) worker.value = '';
        }
        filterByClient(client.value);
    });

    document.getElementById('sj-reopen-accept-modal')?.addEventListener('click', () => {
        const reopen = config.reopenAccept;
        if (!reopen) {
            return;
        }

        fill({
            action: reopen.action,
            code: reopen.weapon_code,
            allowedClientIds: reopen.allowed_client_ids,
            requires: reopen.requires_armerillo,
            values: config.oldAccept,
        });
        openModal('accept-transfer');
        document.getElementById('sj-accept-transfer-alert')?.remove();
    });

    filterByClient(client?.value || '');
}

function initBulkModal(config) {
    const list = document.getElementById('weapons-list');
    const count = document.getElementById('selected-count');
    if (!list || !count) {
        return;
    }

    const i18n = config.i18n;
    const catalog = config.catalog;
    const selectAll = document.getElementById('select-all');
    const filter = document.getElementById('weapons-filter');
    const recipientSelect = document.getElementById('bulk-to-user');
    const sendAmmo = document.getElementById('transfer-send-ammo');
    const sendProv = document.getElementById('transfer-send-provider');
    const reviewOpen = document.getElementById('transfer-review-open');
    const reviewBody = document.getElementById('transfer-review-body');
    const reviewRemainder = document.getElementById('transfer-review-remainder');
    const summary = document.getElementById('transfer-ammo-summary');
    const bulkForm = document.getElementById('bulk-transfer-form');
    const payload = document.getElementById('transfer-payload');
    const confirmText = document.getElementById('transfer-confirm-text');
    const confirmOk = document.getElementById('transfer-confirm-ok');
    const confirmCancel = document.getElementById('transfer-confirm-cancel');
    const ammoExplicit = document.getElementById('ammo-explicit');
    const providersExplicit = document.getElementById('providers-explicit');
    const stockList = document.getElementById('transfer-stock-list');
    const providerStockList = document.getElementById('transfer-provider-stock-list');
    const armerilloNote = document.getElementById('transfer-armerillo-note');
    const rows = () => list.querySelectorAll('[data-search]');

    const selectedIds = () => [...list.querySelectorAll('.weapon-checkbox:checked')].map((box) => Number(box.value));
    const weaponCatalog = (id) => catalog.weapons.find((row) => Number(row.id) === Number(id));
    const updateCount = () => {
        count.textContent = String(selectedIds().length);
    };

    const validateSelectedAgainstRecipient = () => {
        const recipientId = recipientSelect?.value || '';
        rows().forEach((row) => {
            const checkbox = row.querySelector('.weapon-checkbox');
            const hint = row.querySelector('[data-disabled-hint]');
            const conflict = Boolean(recipientId) && (row.dataset.responsibleId || '') === recipientId && checkbox?.checked;

            if (conflict && checkbox) {
                checkbox.checked = false;
            }
            hint?.classList.toggle('hidden', !conflict);
        });
        updateCount();
    };

    selectAll?.addEventListener('change', () => {
        list.querySelectorAll('.weapon-checkbox').forEach((checkbox) => {
            if (!checkbox.disabled) {
                checkbox.checked = selectAll.checked;
            }
        });
        validateSelectedAgainstRecipient();
    });

    filter?.addEventListener('input', () => {
        const term = filter.value.trim().toLowerCase();
        rows().forEach((row) => {
            row.style.display = (row.dataset.search || '').includes(term) ? '' : 'none';
        });
    });

    recipientSelect?.addEventListener('change', validateSelectedAgainstRecipient);
    list.addEventListener('change', (event) => {
        if (event.target.classList.contains('weapon-checkbox')) {
            validateSelectedAgainstRecipient();
        }
    });

    const lineQty = (lineId, fallback) => {
        const input = reviewBody?.querySelector(`[data-line-id="${lineId}"]`);

        return input ? Math.max(0, Number(input.value) || 0) : fallback;
    };

    const providerQty = (weaponId, fallback) => {
        const input = reviewBody?.querySelector(`[data-provider-weapon="${weaponId}"]`);

        return input ? Math.max(0, Number(input.value) || 0) : fallback;
    };

    const checkedStocks = () => [...(stockList?.querySelectorAll('.stock-checkbox:checked') ?? [])]
        .map((box) => ({ box, qty: stockList.querySelector(`.stock-qty[data-stock-id="${box.dataset.stockId}"]`) }))
        .filter(({ qty }) => qty);

    const checkedProviderStocks = () => [...(providerStockList?.querySelectorAll('.provider-stock-checkbox:checked') ?? [])]
        .map((box) => ({ box, qty: providerStockList.querySelector(`.provider-stock-qty[data-post-id="${box.dataset.postId}"]`) }))
        .filter(({ qty }) => qty);

    const syncReviewButton = () => {
        if (reviewOpen) {
            reviewOpen.disabled = !(sendAmmo?.checked || sendProv?.checked);
        }
    };

    const remainderText = () => {
        const bits = [];
        if (sendAmmo?.checked) {
            selectedIds().forEach((id) => {
                weaponCatalog(id)?.lines.forEach((line) => {
                    const left = line.quantity - lineQty(line.id, line.quantity);
                    if (left > 0) {
                        bits.push(`${left} ${line.brand} ${line.caliber}`.trim() + (line.post ? ` (${line.post})` : ''));
                    }
                });
            });
        }
        if (sendProv?.checked) {
            selectedIds().forEach((id) => {
                const weapon = weaponCatalog(id);
                if (!weapon || weapon.providers < 1) return;
                const left = weapon.providers - providerQty(id, weapon.providers);
                if (left > 0) bits.push(`${left} ${i18n.providers}`);
            });
        }
        checkedStocks().forEach(({ qty }) => {
            const left = Number(qty.dataset.full) - Number(qty.value || 0);
            if (left > 0) bits.push(`${left} ${qty.dataset.brand || ''} ${qty.dataset.caliber || ''} (${qty.dataset.post || ''})`.trim());
        });
        checkedProviderStocks().forEach(({ qty }) => {
            const left = Number(qty.dataset.full) - Number(qty.value || 0);
            if (left > 0) bits.push(`${left} ${i18n.providers} (${qty.dataset.post || ''})`);
        });

        return bits.length === 0 ? '' : `${i18n.leftInOrigin} ${bits.join(', ')}.`;
    };

    const refreshSummary = () => {
        if (!summary) return;
        const totals = {};
        let providers = 0;
        if (sendAmmo?.checked) {
            selectedIds().forEach((id) => {
                weaponCatalog(id)?.lines.forEach((line) => {
                    const key = `${line.brand} ${line.caliber}`.trim();
                    totals[key] = (totals[key] || 0) + lineQty(line.id, line.quantity);
                });
            });
        }
        if (sendProv?.checked) {
            selectedIds().forEach((id) => {
                const weapon = weaponCatalog(id);
                if (weapon) providers += providerQty(id, weapon.providers);
            });
        }
        checkedStocks().forEach(({ qty }) => {
            const key = `${qty.dataset.brand || ''} ${qty.dataset.caliber || ''}`.trim();
            if (key) totals[key] = (totals[key] || 0) + Number(qty.value || 0);
        });
        checkedProviderStocks().forEach(({ qty }) => {
            providers += Number(qty.value || 0);
        });

        const parts = [];
        const ammoText = Object.entries(totals).map(([name, qty]) => `${qty} ${name}`).join(', ');
        if (ammoText) parts.push(ammoText);
        if (providers) parts.push(`${providers} ${i18n.providers}`);
        const rest = remainderText();
        summary.textContent = [parts.join(' · '), rest].filter(Boolean).join(' ');
        if (reviewRemainder) reviewRemainder.textContent = rest;
        if (armerilloNote) {
            armerilloNote.hidden = checkedStocks().length + checkedProviderStocks().length === 0;
        }
    };

    const quantityRow = (labelText, input) => {
        const row = document.createElement('label');
        row.className = 'tr-review__row';
        const label = document.createElement('span');
        label.textContent = labelText;
        row.append(label, input);

        return row;
    };

    const quantityInput = (max, value) => {
        const input = document.createElement('input');
        input.type = 'number';
        input.min = '0';
        input.max = String(max);
        input.value = String(Math.min(value, max));
        input.className = 'pf-input tr-qty';
        input.addEventListener('input', refreshSummary);

        return input;
    };

    const buildReview = () => {
        if (!reviewBody) return;
        const keptLines = {};
        const keptProviders = {};
        reviewBody.querySelectorAll('[data-line-id]').forEach((input) => { keptLines[input.dataset.lineId] = input.value; });
        reviewBody.querySelectorAll('[data-provider-weapon]').forEach((input) => { keptProviders[input.dataset.providerWeapon] = input.value; });
        reviewBody.innerHTML = '';

        selectedIds().forEach((id) => {
            const weapon = weaponCatalog(id);
            if (!weapon) return;

            const block = document.createElement('div');
            block.className = 'tr-review';
            const title = document.createElement('p');
            title.className = 'tr-review__title';
            title.textContent = weapon.serial;
            block.appendChild(title);

            if (sendAmmo?.checked) {
                weapon.lines.forEach((line) => {
                    const sent = keptLines[String(line.id)] !== undefined ? Number(keptLines[String(line.id)]) : line.quantity;
                    const input = quantityInput(line.quantity, sent);
                    input.dataset.lineId = String(line.id);
                    input.dataset.full = String(line.quantity);
                    block.appendChild(quantityRow(`${line.brand} ${line.caliber} ${line.lot} · ${line.post}`, input));
                });
            }
            if (sendProv?.checked && weapon.providers > 0) {
                const sent = keptProviders[id] !== undefined ? Number(keptProviders[id]) : weapon.providers;
                const input = quantityInput(weapon.providers, sent);
                input.dataset.providerWeapon = String(id);
                block.appendChild(quantityRow(i18n.providers, input));
            }
            reviewBody.appendChild(block);
        });
        refreshSummary();
    };

    const bindStockToggle = (container, boxClass, qtyClass, key) => {
        container?.addEventListener('change', (event) => {
            const box = event.target;
            if (!box.classList?.contains(boxClass)) return;
            const qty = container.querySelector(`.${qtyClass}[data-${key}="${box.dataset[key === 'stock-id' ? 'stockId' : 'postId']}"]`);
            if (qty) qty.disabled = !box.checked;
            refreshSummary();
        });
    };
    bindStockToggle(stockList, 'stock-checkbox', 'stock-qty', 'stock-id');
    bindStockToggle(providerStockList, 'provider-stock-checkbox', 'provider-stock-qty', 'post-id');

    reviewOpen?.addEventListener('click', () => {
        buildReview();
        openModal('transfer-ammo-review');
    });
    sendAmmo?.addEventListener('change', () => { syncReviewButton(); refreshSummary(); });
    sendProv?.addEventListener('change', () => { syncReviewButton(); refreshSummary(); });
    list.addEventListener('change', refreshSummary);

    const writePayload = () => {
        if (!payload) return;
        payload.innerHTML = '';
        const add = (name, value) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            payload.appendChild(input);
        };

        if (sendAmmo?.checked) {
            if (ammoExplicit) ammoExplicit.value = '1';
            let index = 0;
            selectedIds().forEach((id) => {
                weaponCatalog(id)?.lines.forEach((line) => {
                    const quantity = lineQty(line.id, line.quantity);
                    if (quantity < 1) return;
                    add(`ammo_lines[${index}][line_id]`, String(line.id));
                    add(`ammo_lines[${index}][quantity]`, String(quantity));
                    index += 1;
                });
            });
        }
        if (sendProv?.checked) {
            if (providersExplicit) providersExplicit.value = '1';
            selectedIds().forEach((id) => {
                const weapon = weaponCatalog(id);
                if (weapon) add(`providers[${id}]`, String(providerQty(id, weapon.providers)));
            });
        }
        let stockIndex = 0;
        checkedStocks().forEach(({ box, qty }) => {
            const quantity = Number(qty.value || 0);
            if (quantity < 1) return;
            add(`stock_lines[${stockIndex}][stock_id]`, box.dataset.stockId);
            add(`stock_lines[${stockIndex}][quantity]`, String(quantity));
            stockIndex += 1;
        });
        let providerStockIndex = 0;
        checkedProviderStocks().forEach(({ box, qty }) => {
            const quantity = Number(qty.value || 0);
            if (quantity < 1) return;
            add(`provider_stocks[${providerStockIndex}][post_id]`, box.dataset.postId);
            add(`provider_stocks[${providerStockIndex}][quantity]`, String(quantity));
            providerStockIndex += 1;
        });
    };

    bulkForm?.addEventListener('submit', (event) => {
        if (bulkForm.dataset.confirmed === '1') return;
        event.preventDefault();
        refreshSummary();
        const rest = remainderText();
        const sent = summary?.textContent?.replace(rest, '').trim() || i18n.weaponAlone;
        if (confirmText) {
            confirmText.textContent = `${i18n.willSend} ${sent}. ${rest || i18n.acceptAssigns}`;
        }
        openModal('transfer-confirm');
    });
    confirmCancel?.addEventListener('click', () => closeModal('transfer-confirm'));
    confirmOk?.addEventListener('click', () => {
        writePayload();
        if (bulkForm) {
            bulkForm.dataset.confirmed = '1';
            bulkForm.requestSubmit ? bulkForm.requestSubmit() : bulkForm.submit();
        }
    });

    syncReviewButton();
    updateCount();
    if (config.openBulk) {
        openModal('bulk-transfer');
    }
}

export function initTransfersPage() {
    const config = readConfig();
    if (!config) {
        return;
    }

    initCancelModal(config);
    document.getElementById('sj-dismiss-accept-alert')?.addEventListener('click', () => {
        document.getElementById('sj-accept-transfer-alert')?.remove();
    });

    if (config.canManage) {
        initAcceptModal(config);
        initBulkModal(config);
    }
}
