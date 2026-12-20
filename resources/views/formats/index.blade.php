<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Formatos') }}</h2>
                <span class="pf-head__sub">{{ __('Descargue la plantilla y súbala diligenciada en Cargas masivas.') }}</span>
            </div>
            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value" id="formats-count">{{ auth()->user()->can('import', App\Models\Vest::class) ? '5 formatos' : '4 formatos' }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="formats-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif

                <div class="pf-toolbar formats-toolbar">
                    <label class="pf-search formats-toolbar__search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input
                            id="formats-search"
                            type="search"
                            placeholder="{{ __('Nombre o uso') }}"
                            aria-label="{{ __('Buscar formato') }}"
                            autocomplete="off"
                        >
                    </label>
                    <button type="button" id="formats-search-clear" class="pf-link" hidden>{{ __('Limpiar') }}</button>
                    <span class="pf-toolbar__spacer"></span>
                    <a href="{{ route('weapon-imports.index') }}" class="pf-btn">{{ __('Cargas masivas') }}</a>
                </div>

                <div class="pf-table hidden md:block" id="formats-results">
                    <div class="pf-row pf-row--head fm-row">
                        <span>{{ __('Formato') }}</span>
                        <span>{{ __('Uso') }}</span>
                        <span>{{ __('Destino') }}</span>
                        <span></span>
                    </div>

                    <div class="pf-row fm-row" data-format-row data-format-text="relacion para revista fo-op-03 impresion">
                        <span class="fm-row__lead"><strong>{{ __('Relación para revista') }}</strong></span>
                        <span class="pf-cell-muted">FO-OP-03</span>
                        <span class="pf-cell-muted">{{ __('Impresión') }}</span>
                        <span class="rv-actions">
                            <a href="{{ route('formatos.revista-mensual.vacio') }}" class="pf-link">{{ __('Descargar vacío') }}</a>
                            <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'monthly-review-filters')" class="pf-link">{{ __('Relación para revista') }}</button>
                        </span>
                    </div>

                    <div class="pf-row fm-row" data-format-row data-format-text="formato de armas carga masiva">
                        <span class="fm-row__lead"><strong>{{ __('Formato de armas') }}</strong></span>
                        <span class="pf-cell-muted">{{ __('Carga · Armas') }}</span>
                        <span class="pf-cell-muted">{{ __('Cargas masivas') }}</span>
                        <span class="rv-actions">
                            <a href="{{ route('formatos.plantillas.armas') }}" class="pf-link">{{ __('Descargar formato') }}</a>
                        </span>
                    </div>

                    <div class="pf-row fm-row" data-format-row data-format-text="formato de clientes carga masiva">
                        <span class="fm-row__lead"><strong>{{ __('Formato de clientes') }}</strong></span>
                        <span class="pf-cell-muted">{{ __('Carga · Clientes') }}</span>
                        <span class="pf-cell-muted">{{ __('Cargas masivas') }}</span>
                        <span class="rv-actions">
                            <a href="{{ route('formatos.plantillas.clientes') }}" class="pf-link">{{ __('Descargar formato') }}</a>
                        </span>
                    </div>

                    <div class="pf-row fm-row" data-format-row data-format-text="formato de trabajadores carga masiva">
                        <span class="fm-row__lead"><strong>{{ __('Formato de trabajadores') }}</strong></span>
                        <span class="pf-cell-muted">{{ __('Carga · Trabajadores') }}</span>
                        <span class="pf-cell-muted">{{ __('Cargas masivas') }}</span>
                        <span class="rv-actions">
                            <a href="{{ route('formatos.plantillas.trabajadores') }}" class="pf-link">{{ __('Descargar formato') }}</a>
                        </span>
                    </div>

                    @can('import', App\Models\Vest::class)
                        <div class="pf-row fm-row" data-format-row data-format-text="carga masiva de chalecos formato">
                            <span class="fm-row__lead"><strong>{{ __('Carga masiva de chalecos') }}</strong></span>
                            <span class="pf-cell-muted">{{ __('Carga · Chalecos') }}</span>
                            <span class="pf-cell-muted">{{ __('Subir chalecos') }}</span>
                            <span class="rv-actions">
                                <a href="{{ route('vest-imports.templates.vest') }}" class="pf-link">{{ __('Descargar formato') }}</a>
                            </span>
                        </div>
                    @endcan
                </div>

                <div class="formats-cards md:hidden" id="formats-cards">
                    <article class="formats-card" data-format-row data-format-text="relacion para revista fo-op-03 impresion">
                        <div>
                            <strong>{{ __('Relación para revista') }}</strong>
                            <p class="pf-cell-muted">FO-OP-03 · {{ __('Impresión') }}</p>
                        </div>
                        <span class="rv-actions">
                            <a href="{{ route('formatos.revista-mensual.vacio') }}" class="pf-link">{{ __('Descargar vacío') }}</a>
                            <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'monthly-review-filters')" class="pf-link">{{ __('Relación para revista') }}</button>
                        </span>
                    </article>
                    <article class="formats-card" data-format-row data-format-text="formato de armas carga masiva">
                        <div>
                            <strong>{{ __('Formato de armas') }}</strong>
                            <p class="pf-cell-muted">{{ __('Cargas masivas') }}</p>
                        </div>
                        <a href="{{ route('formatos.plantillas.armas') }}" class="pf-link">{{ __('Descargar formato') }}</a>
                    </article>
                    <article class="formats-card" data-format-row data-format-text="formato de clientes carga masiva">
                        <div>
                            <strong>{{ __('Formato de clientes') }}</strong>
                            <p class="pf-cell-muted">{{ __('Cargas masivas') }}</p>
                        </div>
                        <a href="{{ route('formatos.plantillas.clientes') }}" class="pf-link">{{ __('Descargar formato') }}</a>
                    </article>
                    <article class="formats-card" data-format-row data-format-text="formato de trabajadores carga masiva">
                        <div>
                            <strong>{{ __('Formato de trabajadores') }}</strong>
                            <p class="pf-cell-muted">{{ __('Cargas masivas') }}</p>
                        </div>
                        <a href="{{ route('formatos.plantillas.trabajadores') }}" class="pf-link">{{ __('Descargar formato') }}</a>
                    </article>
                    @can('import', App\Models\Vest::class)
                        <article class="formats-card" data-format-row data-format-text="carga masiva de chalecos formato">
                            <div>
                                <strong>{{ __('Carga masiva de chalecos') }}</strong>
                                <p class="pf-cell-muted">{{ __('Subir chalecos') }}</p>
                            </div>
                            <a href="{{ route('vest-imports.templates.vest') }}" class="pf-link">{{ __('Descargar formato') }}</a>
                        </article>
                    @endcan
                </div>
                <div id="formats-empty" class="pf-empty hidden">{{ __('No hay formatos con esa búsqueda.') }}</div>
            </section>
        </div>
    </div>

    @include('formats.partials.help')

    <x-modal name="monthly-review-filters" maxWidth="7xl" variant="pf" focusable :bodyScroll="false">
        <div id="monthly-review-picker" class="formats-picker">
            <div class="pf-modal__header">
                <div>
                    <h3 class="pf-modal__title">{{ __('Relación para revista') }}</h3>
                    <p class="pf-cell-muted">{{ __('Seleccione las armas a exportar. La tabla muestra las mismas columnas del formato FO-OP-03. Cada hoja del Excel conserva 20 filas para impresión en carta horizontal.') }}</p>
                </div>
                <button type="button" class="pf-modal__close" x-data="" x-on:click.prevent="$dispatch('close-modal', 'monthly-review-filters')" aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>

            <div class="formats-picker__filters">
                <div class="uf-field formats-picker__q">
                    <label for="monthly-review-q" class="uf-label">{{ __('Búsqueda general') }}</label>
                    <input id="monthly-review-q" type="text" class="pf-input" placeholder="{{ __('SERIAL No., NOMBRE PUESTO, NOMBRE DEL RESPONSABLE...') }}">
                </div>
                <div class="uf-field">
                    <label for="monthly-review-inventory" class="uf-label">{{ __('Inventario') }}</label>
                    <select id="monthly-review-inventory" class="pf-select">
                        @foreach ($formOptions['inventory_scopes'] as $value => $label)
                            <option value="{{ $value }}" @selected($value === 'operational')>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="uf-field">
                    <label for="monthly-review-destination" class="uf-label">{{ __('Destino') }}</label>
                    <select id="monthly-review-destination" class="pf-select">
                        @foreach ($formOptions['destinations'] as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="uf-field">
                    <label for="monthly-review-from" class="uf-label">{{ __('Vence desde') }}</label>
                    <input id="monthly-review-from" type="date" class="pf-input">
                </div>
                <div class="uf-field">
                    <label for="monthly-review-to" class="uf-label">{{ __('Vence hasta') }}</label>
                    <input id="monthly-review-to" type="date" class="pf-input">
                </div>
            </div>

            <div class="formats-picker__date rv-excel-options">
                <label class="grid gap-1">
                    <span class="pf-eyebrow">{{ __('Fecha del reporte') }}</span>
                    <input type="date" id="monthly-review-date" class="pf-input" value="{{ now()->toDateString() }}">
                </label>
                <fieldset class="rv-excel-date-mode">
                    <legend class="pf-eyebrow">{{ __('Fecha en el archivo') }}</legend>
                    <label class="rv-excel-date-mode__option">
                        <input type="radio" name="monthly_review_include_date" value="1" checked>
                        <span>{{ __('Con fecha') }}</span>
                    </label>
                    <label class="rv-excel-date-mode__option">
                        <input type="radio" name="monthly_review_include_date" value="0">
                        <span>{{ __('Sin fecha') }}</span>
                    </label>
                </fieldset>
            </div>

            <div class="formats-picker__bar">
                <div class="formats-picker__bar-actions">
                    <button type="button" id="monthly-review-select-visible" class="pf-btn">{{ __('Seleccionar visibles') }}</button>
                    <button type="button" id="monthly-review-clear-selection" class="pf-btn">{{ __('Limpiar selección') }}</button>
                    <button type="button" id="monthly-review-clear-column-filters" class="pf-btn hidden">{{ __('Limpiar filtros de columna') }}</button>
                </div>
                <div class="pf-cell-muted">
                    <span id="monthly-review-results-count">0 {{ __('resultados') }}</span>
                    <span> · </span>
                    <span id="monthly-review-selected-count">0 {{ __('seleccionadas') }}</span>
                    <span> · </span>
                    <span id="monthly-review-preview">0 {{ __('hoja(s)') }}</span>
                </div>
            </div>

            <div class="formats-picker__table">
                <div class="formats-picker__head">
                    <table>
                        <colgroup>
                            <col class="formats-picker__col-check">
                            @foreach ($tableColumnKeys as $columnKey)
                                <col class="formats-picker__col formats-picker__col--{{ $columnKey }}">
                            @endforeach
                        </colgroup>
                        <thead>
                            <tr>
                                <th>
                                    <input id="monthly-review-select-page" type="checkbox" aria-label="{{ __('Seleccionar página') }}">
                                </th>
                                @foreach ($tableColumnKeys as $index => $columnKey)
                                    @php $label = $tableHeaders[$index] ?? $columnKey; @endphp
                                    <th>
                                        <div class="formats-picker__th">
                                            <span>{{ $label }}</span>
                                            @if (in_array($columnKey, $columnKeys, true))
                                                <button type="button"
                                                        class="monthly-review-col-filter-trigger"
                                                        data-col-filter="{{ $columnKey }}"
                                                        aria-label="{{ __('Filtrar') }} {{ $label }}">
                                                    ▾
                                                </button>
                                            @endif
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                    </table>
                </div>

                <div id="monthly-review-table-scroll" class="formats-picker__scroll">
                    <table>
                        <colgroup>
                            <col class="formats-picker__col-check">
                            @foreach ($tableColumnKeys as $columnKey)
                                <col class="formats-picker__col formats-picker__col--{{ $columnKey }}">
                            @endforeach
                        </colgroup>
                        <tbody id="monthly-review-tbody"></tbody>
                    </table>
                </div>
            </div>

            <div class="formats-picker__foot">
                <div id="monthly-review-pagination"></div>
                <form id="monthly-review-form" method="POST" action="{{ route('formatos.revista-mensual.descargar') }}">
                    @csrf
                    <div id="monthly-review-form-inputs"></div>
                    <button type="submit" id="monthly-review-submit" class="pf-btn pf-btn--primary" disabled>{{ __('Generar Excel') }}</button>
                </form>
            </div>
        </div>
    </x-modal>

    <div id="monthly-review-col-popover" class="pf formats-col-popover hidden">
        <input type="search" data-col-filter-search class="pf-input" placeholder="{{ __('Buscar...') }}">
        <div class="formats-col-popover__tools">
            <button type="button" data-col-filter-select-all class="pf-link">{{ __('Seleccionar todo') }}</button>
            <button type="button" data-col-filter-clear class="pf-link">{{ __('Limpiar') }}</button>
        </div>
        <div data-col-filter-list></div>
        <button type="button" data-col-filter-apply class="pf-btn pf-btn--primary">{{ __('Aplicar') }}</button>
    </div>

    @push('scripts')
    <script>
        (() => {
            const search = document.getElementById('formats-search');
            const clearButton = document.getElementById('formats-search-clear');
            const count = document.getElementById('formats-count');
            const empty = document.getElementById('formats-empty');
            const rows = Array.from(document.querySelectorAll('[data-format-row]'));

            const applyFormatSearch = () => {
                const term = (search?.value || '').trim().toLowerCase();
                let visible = 0;
                rows.forEach((row) => {
                    const match = term === '' || (row.dataset.formatText || '').includes(term);
                    row.hidden = !match;
                    if (match && row.closest('#formats-results')) {
                        visible += 1;
                    }
                });
                if (clearButton) {
                    clearButton.hidden = term === '';
                }
                if (count) {
                    count.textContent = `${visible} ${visible === 1 ? 'formato' : 'formatos'}`;
                }
                empty?.classList.toggle('hidden', visible > 0);
            };

            search?.addEventListener('input', applyFormatSearch);
            clearButton?.addEventListener('click', () => {
                if (!search) return;
                search.value = '';
                applyFormatSearch();
                search.focus();
            });
            applyFormatSearch();

            const picker = document.getElementById('monthly-review-picker');
            if (!picker) return;

            const COLUMN_KEYS = @json($columnKeys);
            const TABLE_COLUMN_KEYS = @json($tableColumnKeys);
            const TABLE_COLSPAN = TABLE_COLUMN_KEYS.length + 1;
            const weaponsUrl = @json(route('formatos.revista-mensual.armas'));
            const columnOptionsUrl = @json(route('formatos.revista-mensual.column-options'));
            const previewUrl = @json(route('formatos.revista-mensual.vista-previa'));
            const csrf = @json(csrf_token());

            const qInput = document.getElementById('monthly-review-q');
            const inventorySelect = document.getElementById('monthly-review-inventory');
            const destinationSelect = document.getElementById('monthly-review-destination');
            const fromInput = document.getElementById('monthly-review-from');
            const toInput = document.getElementById('monthly-review-to');
            const dateInput = document.getElementById('monthly-review-date');
            const includeDateInputs = Array.from(document.querySelectorAll('input[name="monthly_review_include_date"]'));
            const tbody = document.getElementById('monthly-review-tbody');
            const tableScroll = document.getElementById('monthly-review-table-scroll');
            const tableHeadScroll = tableScroll?.previousElementSibling;
            const pagination = document.getElementById('monthly-review-pagination');
            const resultsCount = document.getElementById('monthly-review-results-count');
            const selectedCount = document.getElementById('monthly-review-selected-count');
            const previewLabel = document.getElementById('monthly-review-preview');
            const selectVisibleBtn = document.getElementById('monthly-review-select-visible');
            const clearSelectionBtn = document.getElementById('monthly-review-clear-selection');
            const clearColumnFiltersBtn = document.getElementById('monthly-review-clear-column-filters');
            const selectPageCheckbox = document.getElementById('monthly-review-select-page');
            const submitBtn = document.getElementById('monthly-review-submit');
            const form = document.getElementById('monthly-review-form');
            const formInputs = document.getElementById('monthly-review-form-inputs');
            const popover = document.getElementById('monthly-review-col-popover');
            const popoverSearch = popover?.querySelector('[data-col-filter-search]');
            const popoverList = popover?.querySelector('[data-col-filter-list]');
            const popoverSelectAll = popover?.querySelector('[data-col-filter-select-all]');
            const popoverClear = popover?.querySelector('[data-col-filter-clear]');
            const popoverApply = popover?.querySelector('[data-col-filter-apply]');

            const columnFilters = Object.fromEntries(COLUMN_KEYS.map((key) => [key, new Set()]));
            const selectedIds = new Set();
            let currentPage = 1;
            let openFilterKey = null;
            let draftSelection = new Set();
            let visibleRows = [];
            let debounceTimer = null;
            let popoverOptionsCache = [];

            const resetTableScroll = () => {
                if (tableScroll) {
                    tableScroll.scrollTop = 0;
                    tableScroll.scrollLeft = 0;
                }
                if (tableHeadScroll) {
                    tableHeadScroll.scrollLeft = 0;
                }
            };

            tableScroll?.addEventListener('scroll', () => {
                if (tableHeadScroll) {
                    tableHeadScroll.scrollLeft = tableScroll.scrollLeft;
                }
            }, { passive: true });

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');

            const countActiveColumnFilters = () => COLUMN_KEYS.reduce((count, key) => count + (columnFilters[key].size > 0 ? 1 : 0), 0);

            const includeDate = () => includeDateInputs.find((input) => input.checked)?.value !== '0';

            const appendStateToParams = (params) => {
                const q = qInput.value.trim();
                if (q !== '') params.set('q', q);
                params.set('inventory_scope', inventorySelect.value || 'operational');
                const destination = destinationSelect.value;
                if (destination !== '') params.set('destination', destination);
                if (fromInput.value) params.set('permit_expires_from', fromInput.value);
                if (toInput.value) params.set('permit_expires_to', toInput.value);
                params.set('include_date', includeDate() ? '1' : '0');
                if (includeDate() && dateInput?.value) params.set('review_date', dateInput.value);
                COLUMN_KEYS.forEach((key) => {
                    columnFilters[key].forEach((value) => params.append(`col[${key}][]`, value));
                });
            };

            const updateColumnFilterTriggers = () => {
                document.querySelectorAll('.monthly-review-col-filter-trigger').forEach((trigger) => {
                    const key = trigger.getAttribute('data-col-filter');
                    const active = key && columnFilters[key]?.size > 0;
                    trigger.classList.toggle('is-active', Boolean(active));
                });
                clearColumnFiltersBtn?.classList.toggle('hidden', countActiveColumnFilters() === 0);
            };

            const syncFormInputs = () => {
                formInputs.innerHTML = '';
                selectedIds.forEach((id) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'weapon_ids[]';
                    input.value = String(id);
                    formInputs.appendChild(input);
                });
                const includeField = document.createElement('input');
                includeField.type = 'hidden';
                includeField.name = 'include_date';
                includeField.value = includeDate() ? '1' : '0';
                formInputs.appendChild(includeField);
                if (includeDate() && dateInput?.value) {
                    const dateField = document.createElement('input');
                    dateField.type = 'hidden';
                    dateField.name = 'review_date';
                    dateField.value = dateInput.value;
                    formInputs.appendChild(dateField);
                }
                submitBtn.disabled = selectedIds.size === 0;
            };

            const updateSelectionUi = async () => {
                const count = selectedIds.size;
                selectedCount.textContent = `${count} {{ __('seleccionadas') }}`;
                syncFormInputs();

                if (count === 0) {
                    previewLabel.textContent = `0 {{ __('hoja(s)') }}`;
                    return;
                }

                try {
                    const response = await fetch(previewUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            weapon_ids: Array.from(selectedIds),
                            include_date: includeDate() ? 1 : 0,
                            review_date: includeDate() ? (dateInput?.value || null) : null,
                        }),
                    });
                    if (!response.ok) throw new Error('preview_failed');
                    const data = await response.json();
                    previewLabel.textContent = `${data.pages} {{ __('hoja(s)') }} (${data.count} {{ __('armas') }})`;
                } catch (error) {
                    previewLabel.textContent = `${Math.ceil(count / 20)} {{ __('hoja(s)') }}`;
                }
            };

            const renderRows = () => {
                if (visibleRows.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="${TABLE_COLSPAN}" class="formats-picker__empty">{{ __('No hay armas con los filtros actuales.') }}</td></tr>`;
                    selectPageCheckbox.checked = false;
                    selectPageCheckbox.indeterminate = false;
                    return;
                }

                tbody.innerHTML = visibleRows.map((row) => {
                    const checked = selectedIds.has(row.id) ? 'checked' : '';
                    const cells = TABLE_COLUMN_KEYS.map((key) => `<td>${escapeHtml(row[key] ?? '')}</td>`).join('');
                    return `<tr>
                        <td><input type="checkbox" class="monthly-review-row-check" data-weapon-id="${row.id}" ${checked}></td>
                        ${cells}
                    </tr>`;
                }).join('');

                const visibleIds = visibleRows.map((row) => row.id);
                const selectedVisible = visibleIds.filter((id) => selectedIds.has(id)).length;
                selectPageCheckbox.checked = visibleIds.length > 0 && selectedVisible === visibleIds.length;
                selectPageCheckbox.indeterminate = selectedVisible > 0 && selectedVisible < visibleIds.length;
            };

            const renderPagination = (meta) => {
                if (!meta || meta.last_page <= 1) {
                    pagination.innerHTML = '';
                    return;
                }

                pagination.innerHTML = `
                    <button type="button" class="pf-btn ${meta.current_page <= 1 ? 'opacity-40 pointer-events-none' : ''}" data-page="${meta.current_page - 1}">{{ __('Anterior') }}</button>
                    <span>{{ __('Página') }} ${meta.current_page} {{ __('de') }} ${meta.last_page}</span>
                    <button type="button" class="pf-btn ${meta.current_page >= meta.last_page ? 'opacity-40 pointer-events-none' : ''}" data-page="${meta.current_page + 1}">{{ __('Siguiente') }}</button>
                `;

                pagination.querySelectorAll('[data-page]').forEach((button) => {
                    button.addEventListener('click', () => {
                        currentPage = Number(button.getAttribute('data-page'));
                        loadRows();
                    });
                });
            };

            const loadRows = async () => {
                const params = new URLSearchParams();
                params.set('page', String(currentPage));
                appendStateToParams(params);

                tbody.innerHTML = `<tr><td colspan="${TABLE_COLSPAN}" class="formats-picker__empty">{{ __('Cargando...') }}</td></tr>`;
                resetTableScroll();

                try {
                    const response = await fetch(`${weaponsUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) throw new Error('load_failed');
                    const data = await response.json();
                    visibleRows = data.rows || [];
                    resultsCount.textContent = `${data.meta.total} {{ __('resultados') }}`;
                    renderRows();
                    renderPagination(data.meta);
                } catch (error) {
                    tbody.innerHTML = `<tr><td colspan="${TABLE_COLSPAN}" class="formats-picker__empty">{{ __('No se pudo cargar la tabla.') }}</td></tr>`;
                }
            };

            const closePopover = () => {
                openFilterKey = null;
                popover.classList.add('hidden');
            };

            const renderPopoverOptions = (values) => {
                const term = popoverSearch.value.trim().toLowerCase();
                const filtered = values.filter((value) => value.toLowerCase().includes(term));
                if (filtered.length === 0) {
                    popoverList.innerHTML = `<p class="pf-cell-muted">{{ __('Sin opciones') }}</p>`;
                    return;
                }

                popoverList.innerHTML = filtered.map((value) => {
                    const checked = draftSelection.has(value) ? 'checked' : '';
                    const label = value === '' ? @json(__('(vacío)')) : value;
                    return `<label class="formats-col-popover__option">
                        <input type="checkbox" value="${escapeHtml(value)}" ${checked}>
                        <span>${escapeHtml(label)}</span>
                    </label>`;
                }).join('');
            };

            const openPopover = async (trigger, key) => {
                openFilterKey = key;
                draftSelection = new Set(columnFilters[key]);
                popoverSearch.value = '';

                const rect = trigger.getBoundingClientRect();
                popover.style.top = `${Math.min(window.innerHeight - 320, rect.bottom + 6)}px`;
                popover.style.left = `${Math.min(window.innerWidth - 300, rect.left)}px`;
                popover.classList.remove('hidden');

                popoverList.innerHTML = `<p class="pf-cell-muted">{{ __('Cargando...') }}</p>`;

                const params = new URLSearchParams();
                params.set('target', key);
                appendStateToParams(params);

                try {
                    const response = await fetch(`${columnOptionsUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) throw new Error('options_failed');
                    const data = await response.json();
                    popoverOptionsCache = data.values || [];
                    renderPopoverOptions(popoverOptionsCache);
                } catch (error) {
                    popoverList.innerHTML = `<p class="pf-cell-muted">{{ __('Error al cargar opciones.') }}</p>`;
                }
            };

            const scheduleReload = (resetPage = true) => {
                if (resetPage) currentPage = 1;
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(loadRows, 250);
            };

            document.querySelectorAll('.monthly-review-col-filter-trigger').forEach((trigger) => {
                trigger.addEventListener('click', (event) => {
                    event.stopPropagation();
                    const key = trigger.getAttribute('data-col-filter');
                    if (!key) return;
                    if (openFilterKey === key && !popover.classList.contains('hidden')) {
                        closePopover();
                        return;
                    }
                    openPopover(trigger, key);
                });
            });

            popoverSearch?.addEventListener('input', () => {
                if (!openFilterKey) return;
                renderPopoverOptions(popoverOptionsCache);
            });

            popoverList?.addEventListener('change', (event) => {
                const input = event.target.closest('input[type="checkbox"]');
                if (!input) return;
                if (input.checked) draftSelection.add(input.value);
                else draftSelection.delete(input.value);
            });

            popoverSelectAll?.addEventListener('click', () => {
                popoverList.querySelectorAll('input[type="checkbox"]').forEach((input) => {
                    input.checked = true;
                    draftSelection.add(input.value);
                });
            });

            popoverClear?.addEventListener('click', () => {
                draftSelection.clear();
                popoverList.querySelectorAll('input[type="checkbox"]').forEach((input) => {
                    input.checked = false;
                });
            });

            popoverApply?.addEventListener('click', () => {
                if (!openFilterKey) return;
                columnFilters[openFilterKey] = new Set(draftSelection);
                updateColumnFilterTriggers();
                closePopover();
                scheduleReload(true);
            });

            document.addEventListener('click', (event) => {
                if (!popover.contains(event.target) && !event.target.closest('.monthly-review-col-filter-trigger')) {
                    closePopover();
                }
            });

            [qInput, inventorySelect, destinationSelect, fromInput, toInput, dateInput].forEach((element) => {
                element?.addEventListener('change', () => scheduleReload(true));
                element?.addEventListener('input', () => scheduleReload(true));
            });

            includeDateInputs.forEach((input) => {
                input.addEventListener('change', () => {
                    if (dateInput) dateInput.disabled = !includeDate();
                    syncFormInputs();
                    scheduleReload(true);
                    if (selectedIds.size > 0) updateSelectionUi();
                });
            });

            dateInput?.addEventListener('change', () => {
                syncFormInputs();
                if (selectedIds.size > 0) updateSelectionUi();
            });

            tbody.addEventListener('change', (event) => {
                const checkbox = event.target.closest('.monthly-review-row-check');
                if (!checkbox) return;
                const id = Number(checkbox.dataset.weaponId);
                if (checkbox.checked) selectedIds.add(id);
                else selectedIds.delete(id);
                updateSelectionUi();
                renderRows();
            });

            selectPageCheckbox?.addEventListener('change', () => {
                visibleRows.forEach((row) => {
                    if (selectPageCheckbox.checked) selectedIds.add(row.id);
                    else selectedIds.delete(row.id);
                });
                updateSelectionUi();
                renderRows();
            });

            selectVisibleBtn?.addEventListener('click', () => {
                visibleRows.forEach((row) => selectedIds.add(row.id));
                updateSelectionUi();
                renderRows();
            });

            clearSelectionBtn?.addEventListener('click', () => {
                selectedIds.clear();
                updateSelectionUi();
                renderRows();
            });

            clearColumnFiltersBtn?.addEventListener('click', () => {
                COLUMN_KEYS.forEach((key) => columnFilters[key].clear());
                updateColumnFilterTriggers();
                scheduleReload(true);
            });

            form?.addEventListener('submit', (event) => {
                if (selectedIds.size === 0) {
                    event.preventDefault();
                }
            });

            window.addEventListener('open-modal', (event) => {
                if (event.detail !== 'monthly-review-filters') return;
                currentPage = 1;
                loadRows();
            });

            updateColumnFilterTriggers();
            syncFormInputs();
        })();
    </script>
    @endpush
</x-app-layout>
