<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Armas') }}</h2>
                <span class="pf-head__sub">{{ __('Inventario, permisos y destino operativo.') }}</span>
            </div>
            <div class="wp-list__head-meta">
                <span id="weapons-results-count">
                    {{ $weapons->count() }} de {{ $weapons->total() }} {{ __('resultados') }}
                </span>
                <span id="weapons-selected-count">
                    {{ __('0 seleccionadas') }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-2 wp-list-page">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd wp-list">
            @if (session('status'))
                <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
            @endif

            @if ($errors->has('weapon'))
                <div class="wd-flash wd-flash--warn" role="alert"><p>{{ $errors->first('weapon') }}</p></div>
            @endif

            <div class="pf-toolbar weapon-toolbar">
                <label class="pf-search wp-list__search">
                    <svg width="11" height="11" viewBox="0 0 11 11" aria-hidden="true">
                        <circle cx="4.7" cy="4.7" r="3.2" fill="none" stroke="currentColor"/>
                        <path d="m7.2 7.2 2.6 2.6" stroke="currentColor"/>
                    </svg>
                    <input
                        id="weapons-search"
                        type="search"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="{{ __('Buscar por cliente, responsable, serie, marca o permiso...') }}"
                        autocomplete="off"
                    >
                </label>

                <span class="pf-toolbar__spacer"></span>

                <label class="sr-only" for="weapons-inventory-scope">{{ __('Inventario') }}</label>
                <select id="weapons-inventory-scope" class="pf-select wp-list__scope">
                    <option value="operational" @selected(($filters['inventory_scope'] ?? 'operational') === 'operational')>{{ __('Operativas') }}</option>
                    <option value="all" @selected(($filters['inventory_scope'] ?? null) === 'all')>{{ __('Todas') }}</option>
                    <option value="non_operational" @selected(($filters['inventory_scope'] ?? null) === 'non_operational')>{{ __('No operativas') }}</option>
                </select>

                <a
                    id="weapon-view-action"
                    href="#"
                    class="pf-btn weapon-toolbar-action is-disabled"
                    aria-disabled="true"
                >
                    {{ __('Ver') }}
                </a>

                @if (auth()->user()?->isAdmin())
                    <a
                        id="weapon-edit-action"
                        href="#"
                        class="pf-btn weapon-toolbar-action is-disabled"
                        aria-disabled="true"
                    >
                        {{ __('Editar') }}
                    </a>
                @endif

                <details id="weapons-export-menu" class="relative">
                    <summary class="pf-btn list-none">{{ __('Exportar') }}</summary>
                    <div class="wp-list__export-menu">
                        <form id="weapons-export-filtered-form" method="GET" action="{{ route('weapons.export') }}">
                            <div id="weapons-export-filtered-inputs"></div>
                            <button type="submit" class="wp-list__export-item">
                                {{ __('Exportar filtrado') }}
                            </button>
                        </form>

                        <form id="weapons-export-selected-form" method="POST" action="{{ route('weapons.export.selected') }}">
                            @csrf
                            <div id="weapons-export-selected-inputs"></div>
                            <button
                                type="submit"
                                id="weapons-export-selected-button"
                                class="wp-list__export-item"
                                disabled
                            >
                                {{ __('Exportar selección') }}
                            </button>
                        </form>
                    </div>
                </details>

                @can('create', App\Models\Weapon::class)
                    <a href="{{ route('weapons.create') }}" class="pf-btn pf-btn--primary">
                        {{ __('Nueva arma') }}
                    </a>
                @endcan
            </div>

                    @php
                        $weaponTableColumns = [
                            ['key' => 'cliente', 'label' => __('Cliente'), 'class' => 'min-w-[200px]'],
                            ['key' => 'tipo', 'label' => __('Tipo')],
                            ['key' => 'marca', 'label' => __('Marca')],
                            ['key' => 'serie', 'label' => __('Serie')],
                            ['key' => 'calibre', 'label' => __('Calibre')],
                            ['key' => 'capacidad', 'label' => __('Capacidad')],
                            ['key' => 'tipo_permiso', 'label' => __('Tipo de permiso')],
                            ['key' => 'numero_permiso', 'label' => __('N° de permiso')],
                            ['key' => 'vence', 'label' => __('Vence')],
                            ['key' => 'estado', 'label' => __('Estado')],
                            ['key' => 'municion', 'label' => __('Cant. Munición')],
                            ['key' => 'proveedor', 'label' => __('Cant. Proveedor')],
                            ['key' => 'responsable', 'label' => __('Responsable'), 'class' => 'min-w-[200px]'],
                            ['key' => 'destino', 'label' => __('Puesto o trabajador'), 'class' => 'min-w-[220px]'],
                            ['key' => 'cedula', 'label' => __('Cédula')],
                        ];
                    @endphp
                    <div class="pf-table wp-list__table">
                    <div id="weapons-table-scroll" class="wp-list__scroll weapons-table-scroll">
                        <table class="wp-table">
                            <thead>
                                <tr>
                                    <th class="whitespace-nowrap">
                                        <span class="sr-only">{{ __('Seleccionar') }}</span>
                                    </th>
                                    @foreach ($weaponTableColumns as $column)
                                        <th class="whitespace-nowrap {{ $column['class'] ?? '' }}">
                                            <div class="weapon-col-filter">
                                                <span class="weapon-col-filter__label">{{ $column['label'] }}</span>
                                                <button
                                                    type="button"
                                                    class="weapon-col-filter__trigger"
                                                    data-weapon-col-filter-trigger
                                                    data-weapon-col-filter="{{ $column['key'] }}"
                                                    aria-expanded="false"
                                                    aria-haspopup="dialog"
                                                    aria-controls="weapons-column-filter-popover"
                                                    aria-label="{{ __('Filtrar columna :column', ['column' => $column['label']]) }}"
                                                >
                                                    <svg class="weapon-col-filter__icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </th>
                                    @endforeach
                                    <th class="whitespace-nowrap">{{ __('Impronta') }}</th>
                                </tr>
                            </thead>
                            <tbody id="weapons-tbody">
                                @include('weapons.partials.index_rows', ['weapons' => $weapons])
                            </tbody>
                        </table>
                    </div>
                    </div>

                    <div class="weapon-table-footer">
                        <button type="button" id="weapons-clear-column-filters" class="hidden pf-btn pf-btn--sm">
                            {{ __('Limpiar filtros de columna') }}
                        </button>
                        <div id="weapons-pagination">
                            @include('weapons.partials.index_pagination', ['weapons' => $weapons])
                        </div>
                    </div>

            <div
                id="weapons-column-filter-popover"
                class="weapon-col-filter-popover hidden"
                hidden
                role="dialog"
                aria-hidden="true"
                aria-label="{{ __('Filtrar valores de columna') }}"
            >
                <input type="search" class="weapon-col-filter-popover__search" data-weapon-col-filter-search placeholder="{{ __('Buscar en la lista…') }}">
                <div class="weapon-col-filter-popover__list" data-weapon-col-filter-list></div>
                <div class="weapon-col-filter-popover__actions">
                    <button type="button" class="weapon-col-filter-popover__btn weapon-col-filter-popover__btn--ghost" data-weapon-col-filter-select-all>{{ __('Seleccionar todo') }}</button>
                    <button type="button" class="weapon-col-filter-popover__btn weapon-col-filter-popover__btn--ghost" data-weapon-col-filter-clear>{{ __('Limpiar') }}</button>
                    <button type="button" class="weapon-col-filter-popover__btn weapon-col-filter-popover__btn--primary" data-weapon-col-filter-apply>{{ __('Aplicar') }}</button>
                </div>
            </div>

            <div id="weapons-scrollbar-shell" class="fixed z-40 pointer-events-none">
                <div id="weapons-scrollbar" class="pointer-events-auto w-full overflow-x-scroll overflow-y-hidden">
                    <div id="weapons-scrollbar-spacer" class="h-px w-[2200px]"></div>
                </div>
            </div>

            <div
                id="weapons-export-modal"
                class="weapon-export-modal hidden"
                aria-hidden="true"
            >
                <div class="weapon-export-modal__backdrop"></div>
                <div class="weapon-export-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="weapons-export-modal-title">
                    <div class="weapon-export-modal__header">
                        <div>
                            <h3 id="weapons-export-modal-title" class="weapon-export-modal__title">{{ __('Confirmar exportación') }}</h3>
                            <p id="weapons-export-modal-description" class="weapon-export-modal__description"></p>
                        </div>
                        <button type="button" id="weapons-export-modal-close" class="weapon-export-modal__close" aria-label="{{ __('Cerrar') }}">
                            &times;
                        </button>
                    </div>

                    <div id="weapons-export-modal-warning" class="weapon-export-modal__warning hidden"></div>

                    <div class="weapon-export-modal__format">
                        <span class="weapon-export-modal__format-label">{{ __('Formato de archivo') }}</span>
                        <label class="weapon-export-modal__format-option">
                            <input type="radio" name="weapon_export_format" value="xlsx" checked>
                            <span>{{ __('Excel (.xlsx)') }}</span>
                        </label>
                        <label class="weapon-export-modal__format-option">
                            <input type="radio" name="weapon_export_format" value="csv">
                            <span>{{ __('CSV (.csv)') }}</span>
                        </label>
                    </div>

                    <div id="weapons-export-modal-table-shell" class="weapon-export-modal__table-shell hidden">
                        <table class="weapon-export-modal__table">
                            <thead>
                                <tr>
                                    <th>{{ __('Cliente') }}</th>
                                    <th>{{ __('Tipo') }}</th>
                                    <th>{{ __('Marca') }}</th>
                                    <th>{{ __('Serie') }}</th>
                                    <th>{{ __('Calibre') }}</th>
                                    <th>{{ __('Tipo de permiso') }}</th>
                                    <th>{{ __('Número de permiso') }}</th>
                                    <th>{{ __('Vence') }}</th>
                                </tr>
                            </thead>
                            <tbody id="weapons-export-modal-tbody"></tbody>
                        </table>
                    </div>

                    <div class="weapon-export-modal__footer">
                        <button type="button" id="weapons-export-modal-cancel" class="weapon-export-modal__button weapon-export-modal__button--ghost">
                            {{ __('Cancelar') }}
                        </button>
                        <button type="button" id="weapons-export-modal-edit" class="weapon-export-modal__button weapon-export-modal__button--secondary">
                            {{ __('Editar selección') }}
                        </button>
                        <button type="button" id="weapons-export-modal-confirm" class="weapon-export-modal__button weapon-export-modal__button--primary">
                            {{ __('Aceptar y descargar') }}
                        </button>
                    </div>
                </div>
            </div>
            </section>

        </div>
    </div>

    @include('weapons.partials.index-help')
</x-app-layout>

<style>
    .sj-shell:has(.wp-list) {
        height: 100vh;
        height: 100dvh;
        min-height: 0;
        overflow: hidden;
    }

    .sj-shell:has(.wp-list) .sj-content {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: hidden;
        margin-bottom: 0.5rem;
        padding-bottom: 0;
    }

    .sj-shell:has(.wp-list) .sj-developer-mark {
        flex: none;
        position: relative;
        z-index: 50;
    }

    .sj-shell:has(.wp-list) .sj-content > .sj-page-shell {
        padding-bottom: 0;
    }

    .wp-list-page,
    .wp-list-page > .sj-page-shell {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
        max-height: 100%;
        height: 100%;
        width: 100%;
    }

    .wp-list-page {
        padding-bottom: 0;
    }

    .wp-list {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
        max-height: 100%;
    }

    .wp-list > .wd-flash,
    .wp-list > .weapon-toolbar,
    .wp-list > .weapon-table-footer {
        flex: none;
    }

    #weapons-table-scroll {
        position: relative;
        z-index: 1;
        flex: 1 1 auto;
        min-height: 0;
        overflow-x: hidden;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: rgba(90, 111, 104, 0.45) transparent;
        -ms-overflow-style: auto;
    }

    #weapons-table-scroll::-webkit-scrollbar {
        width: 8px;
        height: 0;
        background: transparent;
    }

    #weapons-table-scroll::-webkit-scrollbar-track {
        background: transparent;
    }

    #weapons-table-scroll::-webkit-scrollbar-thumb {
        background: rgba(90, 111, 104, 0.45);
        border-radius: 99px;
    }

    #weapons-table-scroll::-webkit-scrollbar-button {
        display: none;
        width: 0;
        height: 0;
    }

    #weapons-scrollbar-shell {
        bottom: var(--wp-footer-h, 2.5rem);
    }

    #weapons-scrollbar {
        background: transparent;
        border: 0;
        box-shadow: none;
        height: 0.5rem;
        overflow-x: scroll;
        scrollbar-width: thin;
        scrollbar-color: rgba(90, 111, 104, 0.5) transparent;
        -ms-overflow-style: auto;
    }

    #weapons-scrollbar::-webkit-scrollbar {
        height: 6px;
        background: transparent;
    }

    #weapons-scrollbar::-webkit-scrollbar-track,
    #weapons-scrollbar::-webkit-scrollbar-corner {
        background: transparent;
    }

    #weapons-scrollbar::-webkit-scrollbar-thumb {
        background: rgba(90, 111, 104, 0.5);
        border-radius: 99px;
    }

    #weapons-scrollbar::-webkit-scrollbar-button {
        display: none;
        width: 0;
        height: 0;
    }

    .sj-module-tabs {
        scrollbar-width: thin;
        scrollbar-color: rgba(232, 238, 248, 0.45) transparent;
    }

    .sj-module-tabs::-webkit-scrollbar {
        height: 4px;
        background: transparent;
    }

    .sj-module-tabs::-webkit-scrollbar-track {
        background: transparent;
    }

    .sj-module-tabs::-webkit-scrollbar-thumb {
        background: rgba(232, 238, 248, 0.45);
        border-radius: 99px;
    }

    .sj-module-tabs::-webkit-scrollbar-button {
        display: none;
        width: 0;
        height: 0;
    }

    #weapons-scrollbar-spacer {
        min-width: 100%;
    }

    .sj-page-header {
        overflow: visible;
    }

    #weapons-export-menu {
        position: relative;
        z-index: 90;
        display: block;
    }

    #weapons-export-menu[open] {
        z-index: 110;
    }

    #weapons-export-menu > summary::-webkit-details-marker {
        display: none;
    }

    #weapons-export-menu > summary.pf-btn {
        list-style: none;
    }

    .wp-list .hidden,
    .wp-list .pf-btn.hidden {
        display: none !important;
    }

    .wp-list__head-meta {
        align-items: center;
        color: var(--pf-text-3);
        display: inline-flex;
        flex: none;
        font-size: 0.65625rem;
        gap: 0.75rem;
        margin-left: auto;
        white-space: nowrap;
    }

    .weapon-toolbar {
        flex-wrap: nowrap;
    }

    .wp-list__search {
        flex: 0 1 22rem;
        max-width: 28rem;
        min-width: 10rem;
    }

    .wp-list__search input {
        width: 100%;
    }

    .wp-list__scope {
        width: auto;
        min-width: 8.5rem;
    }

    .wp-list__export-menu {
        position: absolute;
        right: 0;
        z-index: 120;
        margin-top: 0.25rem;
        width: 12.5rem;
        border: 1px solid var(--pf-line);
        border-radius: 4px;
        background: var(--pf-surface);
        padding: 0.25rem;
    }

    .wp-list__export-item {
        display: block;
        width: 100%;
        border: 0;
        background: transparent;
        color: var(--pf-text);
        font-size: 0.71875rem;
        font-weight: 500;
        text-align: left;
        padding: 0.35rem 0.5rem;
        border-radius: 3px;
        cursor: pointer;
    }

    .wp-list__export-item:hover {
        background: var(--pf-fill);
    }

    .wp-list__export-item:disabled {
        cursor: not-allowed;
        opacity: 0.45;
    }

    .weapon-toolbar-action.is-disabled {
        pointer-events: none;
        opacity: 0.45;
    }

    .wp-list__table {
        background: var(--pf-surface);
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-height: 0;
        overflow: hidden;
    }

    .wp-list__scroll {
        overflow-x: hidden;
        overflow-y: auto;
        width: 100%;
    }

    .wp-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        min-width: 2200px;
        font-size: 0.75rem;
        font-weight: 400;
        color: var(--pf-text);
    }

    .wp-table th,
    .wp-table td {
        border-right: 1px solid var(--pf-line);
        border-bottom: 1px solid var(--pf-line);
        padding: 0.28rem 0.5rem;
        height: 1.9375rem;
        vertical-align: middle;
        font-weight: 400;
        white-space: nowrap;
    }

    .wp-table th:first-child,
    .wp-table td:first-child {
        border-left: 1px solid var(--pf-line);
    }

    .wp-table thead th {
        position: sticky;
        top: 0;
        z-index: 3;
        background: #1a6572;
        color: #f3faf9;
        font-size: 0.625rem;
        font-weight: 500;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        height: 1.625rem;
        border-top: 1px solid #1a6572;
        border-right-color: rgba(243, 250, 249, 0.28);
        border-bottom-color: #145560;
        border-left-color: #1a6572;
    }

    html[data-theme="dark"] .wp-table thead th {
        background: #1a4d56;
        color: #e7f1ef;
        border-top-color: #1a4d56;
        border-right-color: rgba(231, 241, 239, 0.22);
        border-bottom-color: #123840;
        border-left-color: #1a4d56;
    }

    .wp-table tbody tr.bg-red-100 td {
        background: #fee2e2;
    }

    .wp-table tbody tr.bg-amber-50 td {
        background: #fffbeb;
    }

    .wp-table tbody tr.bg-violet-50 td {
        background: #f5f3ff;
    }

    .wp-table tbody tr:hover td {
        background: var(--pf-fill);
    }

    .wp-table tbody tr.bg-red-100:hover td {
        background: #fecaca;
    }

    .wp-table tbody tr.bg-amber-50:hover td {
        background: #fef3c7;
    }

    .wp-table tbody tr.bg-violet-50:hover td {
        background: #ede9fe;
    }

    html[data-theme="dark"] .wp-table tbody tr.bg-red-100 td {
        background: rgba(220, 38, 38, 0.22);
    }

    html[data-theme="dark"] .wp-table tbody tr.bg-amber-50 td {
        background: rgba(217, 119, 6, 0.18);
    }

    html[data-theme="dark"] .wp-table tbody tr.bg-violet-50 td {
        background: rgba(124, 58, 237, 0.2);
    }

    .weapon-row.is-selected td {
        box-shadow: inset 0 0 0 1px var(--pf-accent);
        background: color-mix(in srgb, var(--pf-accent) 10%, transparent);
    }

    .weapon-col-filter {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }

    .weapon-col-filter__label {
        font-weight: 500;
        white-space: nowrap;
    }

    .weapon-col-filter__trigger {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1rem;
        height: 1rem;
        border: 0;
        border-radius: 3px;
        background: transparent;
        color: rgba(243, 250, 249, 0.82);
        cursor: pointer;
    }

    .weapon-col-filter__trigger:hover,
    .weapon-col-filter__trigger.is-active {
        color: #ffffff;
        background: rgba(255, 255, 255, 0.16);
    }

    .weapon-col-filter__icon {
        width: 0.8rem;
        height: 0.8rem;
    }

    .weapon-col-filter-popover {
        position: fixed;
        z-index: 250;
        width: 280px;
        border: 1px solid var(--pf-line-strong, rgba(90, 111, 104, 0.45));
        border-radius: 4px;
        background: #fff;
        padding: 0.5rem;
    }

    html[data-theme="dark"] .weapon-col-filter-popover {
        background: #122226;
        color: #e7f1ef;
    }

    .weapon-col-filter-popover__search {
        width: 100%;
        border: 1px solid var(--pf-line-strong, rgba(90, 111, 104, 0.45));
        border-radius: 4px;
        padding: 0.3rem 0.45rem;
        font-size: 0.71875rem;
        margin-bottom: 0.45rem;
        background: transparent;
        color: inherit;
    }

    .weapon-col-filter-popover__list {
        max-height: 240px;
        overflow: auto;
        display: grid;
        gap: 0.25rem;
    }

    .weapon-col-filter-option {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.71875rem;
        font-weight: 400;
    }

    .weapon-col-filter-popover__empty {
        color: var(--sj-muted);
        font-size: 0.6875rem;
        margin: 0.2rem 0;
    }

    .weapon-col-filter-popover__actions {
        margin-top: 0.5rem;
        display: flex;
        gap: 0.35rem;
        justify-content: flex-end;
    }

    .weapon-col-filter-popover__btn {
        border-radius: 4px;
        font-size: 0.6875rem;
        font-weight: 500;
        padding: 0.25rem 0.5rem;
        border: 1px solid var(--pf-line-strong, rgba(90, 111, 104, 0.45));
        background: transparent;
        cursor: pointer;
    }

    .weapon-col-filter-popover__btn--primary {
        background: var(--sj-accent);
        border-color: var(--sj-accent);
        color: #fff;
    }

    .weapon-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-top: 0;
        min-height: 0;
    }

    .weapon-table-footer:has(nav),
    .weapon-table-footer:has(#weapons-clear-column-filters:not(.hidden)) {
        margin-top: 0.35rem;
        min-height: 1.75rem;
    }

    .weapon-table-footer #weapons-pagination {
        margin-left: auto;
    }

    .wp-list__pager {
        margin: 0;
    }

    .wp-list__pager nav {
        font-size: 0.6875rem;
    }

    .wp-list__pager span,
    .wp-list__pager a {
        min-height: 1.625rem;
        padding: 0.2rem 0.45rem !important;
        font-size: 0.6875rem !important;
        font-weight: 500 !important;
        line-height: 1.2 !important;
        color: var(--pf-text-2) !important;
        background: var(--pf-surface) !important;
        border-color: var(--pf-line) !important;
        box-shadow: none !important;
    }

    .wp-list__pager svg {
        width: 0.85rem;
        height: 0.85rem;
    }

    .wp-list__empty {
        text-align: center;
        color: var(--pf-text-3);
        padding: 0.85rem 0.5rem !important;
        height: auto !important;
    }

    .wp-list__imprint {
        color: var(--pf-ok);
        font-weight: 500;
    }

    .weapon-export-modal {
        inset: 0;
        position: fixed;
        z-index: 5000;
    }

    .weapon-export-modal.hidden {
        display: none;
    }

    .weapon-export-modal__backdrop {
        background: rgba(15, 23, 42, 0.42);
        inset: 0;
        position: absolute;
        z-index: 0;
    }

    .weapon-export-modal__dialog {
        background: var(--pf-surface, #fff);
        border: 1px solid var(--pf-line, rgba(90, 111, 104, 0.28));
        border-radius: 5px;
        display: flex;
        flex-direction: column;
        inset: 50% auto auto 50%;
        max-height: min(85vh, 52rem);
        overflow: hidden;
        position: absolute;
        transform: translate(-50%, -50%);
        width: min(92vw, 96rem);
        z-index: 1;
    }

    .weapon-export-modal__header {
        align-items: flex-start;
        border-bottom: 1px solid var(--pf-line, rgba(90, 111, 104, 0.28));
        display: flex;
        flex-shrink: 0;
        gap: 0.75rem;
        justify-content: space-between;
        padding: 0.7rem 0.85rem;
    }

    .weapon-export-modal__title {
        color: var(--pf-text, var(--sj-ink));
        font-size: 0.8125rem;
        font-weight: 600;
        margin: 0;
    }

    .weapon-export-modal__description {
        color: var(--pf-text-3, var(--sj-muted));
        font-size: 0.71875rem;
        margin: 0.2rem 0 0;
    }

    .weapon-export-modal__close {
        align-items: center;
        background: transparent;
        border: 0;
        color: var(--pf-text-3, var(--sj-muted));
        cursor: pointer;
        display: inline-flex;
        font-size: 1.25rem;
        height: 1.5rem;
        justify-content: center;
        line-height: 1;
        width: 1.5rem;
    }

    .weapon-export-modal__warning {
        background: color-mix(in srgb, var(--sj-warning) 12%, transparent);
        border-bottom: 1px solid var(--pf-line, rgba(90, 111, 104, 0.28));
        color: var(--sj-warning);
        flex-shrink: 0;
        font-size: 0.71875rem;
        margin: 0;
        padding: 0.55rem 0.85rem;
    }

    .weapon-export-modal__format {
        align-items: center;
        display: flex;
        flex-shrink: 0;
        flex-wrap: wrap;
        gap: 0.55rem;
        padding: 0.6rem 0.85rem 0.2rem;
    }

    .weapon-export-modal__format-label {
        color: var(--pf-text-2, var(--sj-ink));
        font-size: 0.71875rem;
        font-weight: 500;
    }

    .weapon-export-modal__format-option {
        align-items: center;
        border: 1px solid var(--pf-line-strong, rgba(90, 111, 104, 0.45));
        border-radius: 4px;
        color: var(--pf-text, var(--sj-ink));
        cursor: pointer;
        display: inline-flex;
        font-size: 0.71875rem;
        font-weight: 500;
        gap: 0.35rem;
        padding: 0.25rem 0.5rem;
    }

    .weapon-export-modal__table-shell {
        flex: 1 1 auto;
        min-height: 0;
        overflow: auto;
        margin: 0.5rem 0.85rem;
        border: 1px solid var(--pf-line, rgba(90, 111, 104, 0.28));
        border-radius: 4px;
    }

    .weapon-export-modal__table {
        border-collapse: collapse;
        width: 100%;
        font-size: 0.75rem;
    }

    .weapon-export-modal__table th,
    .weapon-export-modal__table td {
        border: 1px solid var(--pf-line, rgba(90, 111, 104, 0.28));
        padding: 0.28rem 0.5rem;
        font-weight: 400;
        text-align: left;
    }

    .weapon-export-modal__table thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        background: var(--pf-fill, rgba(20, 33, 30, 0.035));
        color: var(--pf-text-3, var(--sj-muted));
        font-size: 0.625rem;
        font-weight: 500;
        letter-spacing: 0.05em;
        text-transform: uppercase;
    }

    .weapon-export-modal__footer {
        align-items: center;
        border-top: 1px solid var(--pf-line, rgba(90, 111, 104, 0.28));
        display: flex;
        flex-shrink: 0;
        flex-wrap: wrap;
        gap: 0.45rem;
        justify-content: flex-end;
        padding: 0.6rem 0.85rem;
    }

    .weapon-export-modal__button {
        align-items: center;
        border-radius: 4px;
        display: inline-flex;
        font-size: 0.71875rem;
        font-weight: 500;
        height: 1.625rem;
        justify-content: center;
        padding: 0 0.6rem;
        cursor: pointer;
    }

    .weapon-export-modal__button--ghost,
    .weapon-export-modal__button--secondary {
        background: transparent;
        border: 1px solid var(--pf-line-strong, rgba(90, 111, 104, 0.45));
        color: var(--pf-text, var(--sj-ink));
    }

    .weapon-export-modal__button--primary {
        background: var(--sj-accent);
        border: 1px solid var(--sj-accent);
        color: #fff;
    }

    @media (max-width: 1100px) {
        .weapon-table-footer {
            flex-direction: column;
            align-items: stretch;
        }

        .weapon-table-footer #weapons-pagination {
            margin-left: 0;
        }

        .weapon-export-modal__dialog {
            max-height: 86vh;
            width: min(96vw, 96rem);
        }

        .weapon-export-modal__format {
            align-items: stretch;
            flex-direction: column;
        }

        .weapon-export-modal__footer {
            justify-content: stretch;
        }

        .weapon-export-modal__button {
            width: 100%;
        }
    }

</style>

<script>
    (() => {
        const tableScroll = document.getElementById('weapons-table-scroll');
        const scrollbarShell = document.getElementById('weapons-scrollbar-shell');
        const scrollbar = document.getElementById('weapons-scrollbar');
        const spacer = document.getElementById('weapons-scrollbar-spacer');

        if (!tableScroll || !scrollbarShell || !scrollbar || !spacer) {
            return;
        }

        let syncing = false;
        let resizeObserver = null;

        const syncMetrics = () => {
            const rect = tableScroll.getBoundingClientRect();
            const footer = document.querySelector('.sj-developer-mark');
            const footerHeight = footer ? Math.ceil(footer.getBoundingClientRect().height) : 40;
            document.documentElement.style.setProperty('--wp-footer-h', `${footerHeight}px`);
            scrollbarShell.style.left = `${Math.max(rect.left, 0)}px`;
            scrollbarShell.style.width = `${tableScroll.clientWidth}px`;
            spacer.style.width = `${tableScroll.scrollWidth}px`;
            scrollbar.scrollLeft = tableScroll.scrollLeft;
        };

        const syncScroll = (from, to) => {
            if (syncing) {
                return;
            }

            syncing = true;
            to.scrollLeft = from.scrollLeft;
            syncing = false;
        };

        scrollbar.addEventListener('scroll', () => syncScroll(scrollbar, tableScroll));
        tableScroll.addEventListener('scroll', () => syncScroll(tableScroll, scrollbar));
        window.addEventListener('resize', syncMetrics);

        if ('ResizeObserver' in window) {
            resizeObserver = new ResizeObserver(() => syncMetrics());
            resizeObserver.observe(tableScroll);

            const table = tableScroll.querySelector('table');
            if (table) {
                resizeObserver.observe(table);
            }

            const footer = document.querySelector('.sj-developer-mark');
            if (footer) {
                resizeObserver.observe(footer);
            }
        }

        window.syncWeaponsHorizontalScrollbar = syncMetrics;
        syncMetrics();
    })();
</script>
<script>
    (() => {
        const input = document.getElementById('weapons-search');
        const inventoryScope = document.getElementById('weapons-inventory-scope');
        const resultsCount = document.getElementById('weapons-results-count');
        const tbody = document.getElementById('weapons-tbody');
        const pagination = document.getElementById('weapons-pagination');
        const clearColumnFiltersBtn = document.getElementById('weapons-clear-column-filters');
        const columnFilterPopover = document.getElementById('weapons-column-filter-popover');
        const columnFilterSearch = columnFilterPopover?.querySelector('[data-weapon-col-filter-search]');
        const columnFilterList = columnFilterPopover?.querySelector('[data-weapon-col-filter-list]');
        const columnFilterSelectAllBtn = columnFilterPopover?.querySelector('[data-weapon-col-filter-select-all]');
        const columnFilterClearBtn = columnFilterPopover?.querySelector('[data-weapon-col-filter-clear]');
        const columnFilterApplyBtn = columnFilterPopover?.querySelector('[data-weapon-col-filter-apply]');
        const viewAction = document.getElementById('weapon-view-action');
        const editAction = document.getElementById('weapon-edit-action');
        const selectedCount = document.getElementById('weapons-selected-count');
        const exportFilteredForm = document.getElementById('weapons-export-filtered-form');
        const exportFilteredInputs = document.getElementById('weapons-export-filtered-inputs');
        const exportSelectedForm = document.getElementById('weapons-export-selected-form');
        const exportSelectedInputs = document.getElementById('weapons-export-selected-inputs');
        const exportSelectedButton = document.getElementById('weapons-export-selected-button');
        const exportMenu = document.getElementById('weapons-export-menu');
        const exportPreviewUrl = @json(route('weapons.export.preview'));
        const filterOptionsUrl = @json(route('weapons.filter_options'));
        const exportModal = document.getElementById('weapons-export-modal');
        const exportModalTitle = document.getElementById('weapons-export-modal-title');
        const exportModalDescription = document.getElementById('weapons-export-modal-description');
        const exportModalWarning = document.getElementById('weapons-export-modal-warning');
        const exportModalTableShell = document.getElementById('weapons-export-modal-table-shell');
        const exportModalTbody = document.getElementById('weapons-export-modal-tbody');
        const exportModalConfirm = document.getElementById('weapons-export-modal-confirm');
        const exportModalCancel = document.getElementById('weapons-export-modal-cancel');
        const exportModalEdit = document.getElementById('weapons-export-modal-edit');
        const exportModalClose = document.getElementById('weapons-export-modal-close');
        const exportModalBackdrop = exportModal?.querySelector('.weapon-export-modal__backdrop');
        const exportFormatInputs = Array.from(document.querySelectorAll('input[name="weapon_export_format"]'));

        if (!input || !inventoryScope || !resultsCount || !tbody || !pagination || !viewAction || !selectedCount || !exportFilteredForm || !exportFilteredInputs || !exportSelectedForm || !exportSelectedInputs || !exportSelectedButton || !exportMenu || !exportModal || !exportModalTitle || !exportModalDescription || !exportModalWarning || !exportModalTableShell || !exportModalTbody || !exportModalConfirm || !exportModalCancel || !exportModalEdit || !exportModalClose || !exportModalBackdrop || exportFormatInputs.length === 0) {
            return;
        }

        const COLUMN_KEYS = ['cliente', 'tipo', 'marca', 'serie', 'calibre', 'capacidad', 'tipo_permiso', 'numero_permiso', 'vence', 'estado', 'municion', 'proveedor', 'responsable', 'destino', 'cedula'];
        const initialColumnFilters = @json($columnFilters ?? []);
        const columnFilters = Object.fromEntries(COLUMN_KEYS.map((key) => [key, new Set(initialColumnFilters[key] ?? [])]));
        const exportSelection = new Set();
        const exportSelectionData = new Map();
        let selectedWeaponId = null;
        let pendingExportForm = null;
        let openFilterContext = null;
        let draftSelection = new Set();

        const setDisabledState = (element, disabled) => {
            if (!element) return;
            element.classList.toggle('is-disabled', disabled);
            if (element.tagName === 'BUTTON') {
                element.disabled = disabled;
            } else if (disabled) {
                element.setAttribute('aria-disabled', 'true');
                element.setAttribute('tabindex', '-1');
            } else {
                element.removeAttribute('aria-disabled');
                element.removeAttribute('tabindex');
            }
        };

        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        const highlight = (term) => {
            const cells = tbody.querySelectorAll('td:not([data-searchable="false"])');
            if (!term) {
                cells.forEach((cell) => {
                    if (cell.dataset.original !== undefined) {
                        cell.innerHTML = cell.dataset.original;
                    }
                });
                return;
            }
            const escaped = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const regex = new RegExp(escaped, 'gi');
            cells.forEach((cell) => {
                if (cell.dataset.original === undefined) {
                    cell.dataset.original = cell.innerHTML;
                }
                cell.innerHTML = cell.dataset.original.replace(regex, (match) => `<mark class="bg-yellow-200">${match}</mark>`);
            });
        };

        const extractWeaponSummary = (row) => ({
            id: row.dataset.weaponId,
            client: row.dataset.exportClient || '{{ __('Sin destino') }}',
            type: row.dataset.exportType || '-',
            brand: row.dataset.exportBrand || '-',
            serial: row.dataset.exportSerial || '-',
            caliber: row.dataset.exportCaliber || '-',
            permit_type: row.dataset.exportPermitType || '-',
            permit_number: row.dataset.exportPermitNumber || '-',
            expires_at: row.dataset.exportExpiresAt || '-',
        });

        const selectedExportFormat = () => exportFormatInputs.find((input) => input.checked)?.value || 'xlsx';
        const countActiveColumnFilters = () => COLUMN_KEYS.reduce((count, key) => count + (columnFilters[key].size > 0 ? 1 : 0), 0);
        const updateResultsCount = (shown, total) => {
            const safeShown = Number.isFinite(Number(shown)) ? Number(shown) : 0;
            const safeTotal = Number.isFinite(Number(total)) ? Number(total) : 0;
            resultsCount.textContent = `${safeShown} de ${safeTotal} {{ __('resultados') }}`;
        };

        const updateColumnFilterTriggerStates = () => {
            document.querySelectorAll('[data-weapon-col-filter-trigger]').forEach((trigger) => {
                const key = trigger.getAttribute('data-weapon-col-filter');
                const active = key && columnFilters[key]?.size > 0;
                trigger.classList.toggle('is-active', Boolean(active));
                trigger.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            clearColumnFiltersBtn?.classList.toggle('hidden', countActiveColumnFilters() === 0);
        };

        const appendCurrentStateToSearchParams = (params, includePage = true) => {
            const q = input.value.trim();
            if (q !== '') {
                params.set('q', q);
            }
            params.set('inventory_scope', inventoryScope.value || 'operational');
            COLUMN_KEYS.forEach((key) => {
                columnFilters[key].forEach((value) => params.append(`col[${key}][]`, value));
            });
            if (includePage) {
                params.set('page', params.get('page') || '1');
            } else {
                params.delete('page');
            }
        };

        const applyStateToUrl = (url, { resetPage = false } = {}) => {
            const next = new URL(url.toString());
            const page = resetPage ? '1' : (next.searchParams.get('page') || '1');
            next.search = '';
            appendCurrentStateToSearchParams(next.searchParams, false);
            next.searchParams.set('page', page);
            return next;
        };

        const syncExportForms = () => {
            exportFilteredInputs.innerHTML = '';
            exportSelectedInputs.innerHTML = '';

            const q = input.value.trim();
            if (q !== '') {
                const qInput = document.createElement('input');
                qInput.type = 'hidden';
                qInput.name = 'q';
                qInput.value = q;
                exportFilteredInputs.appendChild(qInput);
            }

            const inventoryInput = document.createElement('input');
            inventoryInput.type = 'hidden';
            inventoryInput.name = 'inventory_scope';
            inventoryInput.value = inventoryScope.value || 'operational';
            exportFilteredInputs.appendChild(inventoryInput);

            COLUMN_KEYS.forEach((key) => {
                columnFilters[key].forEach((value) => {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = `col[${key}][]`;
                    hidden.value = value;
                    exportFilteredInputs.appendChild(hidden);
                });
            });

            const filteredFormatInput = document.createElement('input');
            filteredFormatInput.type = 'hidden';
            filteredFormatInput.name = 'format';
            filteredFormatInput.value = selectedExportFormat();
            exportFilteredInputs.appendChild(filteredFormatInput);

            Array.from(exportSelection).forEach((weaponId) => {
                const selectedInput = document.createElement('input');
                selectedInput.type = 'hidden';
                selectedInput.name = 'weapon_ids[]';
                selectedInput.value = weaponId;
                exportSelectedInputs.appendChild(selectedInput);
            });

            const qSelectedInput = document.createElement('input');
            qSelectedInput.type = 'hidden';
            qSelectedInput.name = 'q';
            qSelectedInput.value = q;
            exportSelectedInputs.appendChild(qSelectedInput);

            const inventorySelectedInput = document.createElement('input');
            inventorySelectedInput.type = 'hidden';
            inventorySelectedInput.name = 'inventory_scope';
            inventorySelectedInput.value = inventoryScope.value || 'operational';
            exportSelectedInputs.appendChild(inventorySelectedInput);

            COLUMN_KEYS.forEach((key) => {
                columnFilters[key].forEach((value) => {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = `col[${key}][]`;
                    hidden.value = value;
                    exportSelectedInputs.appendChild(hidden);
                });
            });

            const selectedFormatInput = document.createElement('input');
            selectedFormatInput.type = 'hidden';
            selectedFormatInput.name = 'format';
            selectedFormatInput.value = selectedExportFormat();
            exportSelectedInputs.appendChild(selectedFormatInput);

            const count = exportSelection.size;
            selectedCount.textContent = count === 1 ? '{{ __('1 seleccionada') }}' : `${count} {{ __('seleccionadas') }}`;
            exportSelectedButton.disabled = count === 0;
        };

        const syncSelectionDetailsFromVisibleRows = () => {
            tbody.querySelectorAll('.weapon-row').forEach((row) => {
                if (exportSelection.has(row.dataset.weaponId)) {
                    exportSelectionData.set(row.dataset.weaponId, extractWeaponSummary(row));
                }
            });
        };

        const clearSelectedRow = () => {
            selectedWeaponId = null;
            tbody.querySelectorAll('.weapon-row').forEach((row) => row.classList.remove('is-selected'));
            viewAction.href = '#';
            setDisabledState(viewAction, true);
            if (editAction) {
                editAction.href = '#';
                setDisabledState(editAction, true);
            }
        };

        const weaponShowUrl = (row) => {
            const showUrl = new URL(row.dataset.showUrl, window.location.origin);
            showUrl.searchParams.set('return', window.location.pathname + window.location.search);
            return showUrl.toString();
        };

        const setSelectedRow = (row) => {
            clearSelectedRow();
            if (!row) return;
            selectedWeaponId = row.dataset.weaponId;
            row.classList.add('is-selected');
            viewAction.href = weaponShowUrl(row);
            setDisabledState(viewAction, false);
            if (editAction) {
                editAction.href = row.dataset.editUrl;
                setDisabledState(editAction, row.dataset.canEdit !== '1');
            }
        };

        viewAction.addEventListener('click', () => {
            const row = tbody.querySelector('.weapon-row.is-selected');
            if (!row?.dataset.showUrl) {
                return;
            }
            viewAction.href = weaponShowUrl(row);
        });

        const syncExportCheckboxes = () => {
            tbody.querySelectorAll('.weapon-export-checkbox').forEach((checkbox) => {
                checkbox.checked = exportSelection.has(checkbox.value);
                checkbox.disabled = false;
            });
        };

        const closeColumnFilterPopover = () => {
            if (!columnFilterPopover) return;
            columnFilterPopover.classList.add('hidden');
            columnFilterPopover.hidden = true;
            document.querySelectorAll('[data-weapon-col-filter-trigger][aria-expanded="true"]').forEach((trigger) => {
                trigger.setAttribute('aria-expanded', 'false');
            });
            openFilterContext = null;
            draftSelection = new Set();
            if (columnFilterSearch) columnFilterSearch.value = '';
        };

        const positionColumnFilterPopover = (trigger) => {
            if (!columnFilterPopover) return;
            const rect = trigger.getBoundingClientRect();
            let left = rect.left;
            const maxLeft = window.innerWidth - 312;
            if (left > maxLeft) left = maxLeft;
            if (left < 12) left = 12;
            columnFilterPopover.style.left = `${left}px`;
            columnFilterPopover.style.top = `${rect.bottom + 6}px`;
        };

        const renderColumnFilterList = () => {
            if (!columnFilterList || !openFilterContext) return;
            const term = (columnFilterSearch?.value || '').trim().toLowerCase();
            const values = openFilterContext.values || [];
            const filteredValues = term === '' ? values : values.filter((value) => value.toLowerCase().includes(term));
            columnFilterList.innerHTML = '';

            if (filteredValues.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'weapon-col-filter-popover__empty';
                empty.textContent = '{{ __('Sin valores para mostrar.') }}';
                columnFilterList.appendChild(empty);
                return;
            }

            filteredValues.forEach((value) => {
                const label = document.createElement('label');
                label.className = 'weapon-col-filter-option';
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.value = value;
                checkbox.checked = draftSelection.has(value);
                checkbox.addEventListener('change', () => {
                    if (checkbox.checked) draftSelection.add(value);
                    else draftSelection.delete(value);
                });
                const text = document.createElement('span');
                text.textContent = value;
                label.append(checkbox, text);
                columnFilterList.appendChild(label);
            });
        };

        const loadColumnValues = async (columnKey) => {
            const url = new URL(filterOptionsUrl, window.location.origin);
            appendCurrentStateToSearchParams(url.searchParams, false);
            url.searchParams.set('target', columnKey);
            const response = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) return [];
            const data = await response.json();
            return Array.isArray(data.values) ? data.values : [];
        };

        const openColumnFilterPopover = async (trigger) => {
            const columnKey = trigger.getAttribute('data-weapon-col-filter');
            if (!columnKey || !columnFilterPopover) return;
            if (openFilterContext?.columnKey === columnKey && trigger.getAttribute('aria-expanded') === 'true') {
                closeColumnFilterPopover();
                return;
            }

            closeColumnFilterPopover();
            openFilterContext = { columnKey, trigger, values: [] };
            draftSelection = new Set(columnFilters[columnKey]);
            document.querySelectorAll('[data-weapon-col-filter-trigger]').forEach((btn) => {
                btn.setAttribute('aria-expanded', btn === trigger ? 'true' : 'false');
            });
            columnFilterPopover.classList.remove('hidden');
            columnFilterPopover.hidden = false;
            positionColumnFilterPopover(trigger);
            renderColumnFilterList();
            columnFilterSearch?.focus();

            const values = await loadColumnValues(columnKey);
            if (!openFilterContext || openFilterContext.columnKey !== columnKey) return;
            openFilterContext.values = values;
            renderColumnFilterList();
        };

        const updateList = async (url) => {
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) return;
            const data = await response.json();
            tbody.innerHTML = data.tbody;
            pagination.innerHTML = data.pagination;
            updateResultsCount(data.shown_count ?? 0, data.total_count ?? 0);
            clearSelectedRow();
            syncExportCheckboxes();
            syncSelectionDetailsFromVisibleRows();
            highlight(input.value.trim());
            syncExportForms();
            window.syncWeaponsHorizontalScrollbar?.();
        };

        const exportPreviewDescription = (count, type, truncated = false) => {
            const base = type === 'selected'
                ? (count === 1 ? '{{ __('Se exportará 1 arma seleccionada.') }}' : `{{ __('Se exportarán') }} ${count} {{ __('armas seleccionadas.') }}`)
                : (count === 1 ? '{{ __('Se exportará 1 arma filtrada.') }}' : `{{ __('Se exportarán') }} ${count} {{ __('armas filtradas.') }}`);
            return truncated ? `${base} {{ __('Se muestra una vista previa de las primeras 50.') }}` : base;
        };

        const closeExportModal = () => {
            exportModal.classList.add('hidden');
            exportModal.setAttribute('aria-hidden', 'true');
            pendingExportForm = null;
        };

        const renderExportPreviewRows = (items) => {
            exportModalTbody.innerHTML = items.map((item) => `
                <tr>
                    <td>${escapeHtml(item.client)}</td>
                    <td>${escapeHtml(item.type)}</td>
                    <td>${escapeHtml(item.brand)}</td>
                    <td>${escapeHtml(item.serial)}</td>
                    <td>${escapeHtml(item.caliber)}</td>
                    <td>${escapeHtml(item.permit_type)}</td>
                    <td>${escapeHtml(item.permit_number)}</td>
                    <td>${escapeHtml(item.expires_at)}</td>
                </tr>
            `).join('');
        };

        const openExportModal = ({ description, items = [], warning = '', editLabel = '{{ __('Editar selección') }}', showEdit = true, submitForm = null, defaultFormat = 'xlsx' }) => {
            exportModalTitle.textContent = '{{ __('Confirmar exportación') }}';
            exportModalDescription.textContent = description;
            exportModalWarning.textContent = warning;
            exportModalWarning.classList.toggle('hidden', warning === '');
            exportModalTableShell.classList.toggle('hidden', items.length === 0);
            exportModalEdit.classList.toggle('hidden', !showEdit);
            exportModalEdit.textContent = editLabel;
            exportFormatInputs.forEach((radio) => { radio.checked = radio.value === defaultFormat; });
            exportModalTbody.innerHTML = '';
            if (items.length > 0) renderExportPreviewRows(items);
            pendingExportForm = submitForm;
            exportModal.classList.remove('hidden');
            exportModal.setAttribute('aria-hidden', 'false');
        };

        let timer = null;
        input.addEventListener('input', () => {
            const url = applyStateToUrl(new URL(window.location.href), { resetPage: true });
            window.history.replaceState({}, '', url.toString());
            if (timer) clearTimeout(timer);
            timer = setTimeout(() => updateList(url.toString()), 300);
        });

        inventoryScope.addEventListener('change', async () => {
            const url = applyStateToUrl(new URL(window.location.href), { resetPage: true });
            window.history.replaceState({}, '', url.toString());
            await updateList(url.toString());
        });

        document.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) return;
            const trigger = target.closest('[data-weapon-col-filter-trigger]');
            if (trigger) {
                event.preventDefault();
                event.stopPropagation();
                openColumnFilterPopover(trigger);
                return;
            }
            if (columnFilterPopover && !columnFilterPopover.contains(target)) {
                closeColumnFilterPopover();
            }
        });

        columnFilterSearch?.addEventListener('input', renderColumnFilterList);
        columnFilterSelectAllBtn?.addEventListener('click', () => {
            if (!openFilterContext) return;
            const term = (columnFilterSearch?.value || '').trim().toLowerCase();
            const values = openFilterContext.values || [];
            const filteredValues = term === '' ? values : values.filter((value) => value.toLowerCase().includes(term));
            filteredValues.forEach((value) => draftSelection.add(value));
            renderColumnFilterList();
        });
        columnFilterClearBtn?.addEventListener('click', () => {
            draftSelection.clear();
            renderColumnFilterList();
        });
        columnFilterApplyBtn?.addEventListener('click', async () => {
            if (!openFilterContext) return;
            columnFilters[openFilterContext.columnKey] = new Set(draftSelection);
            closeColumnFilterPopover();
            updateColumnFilterTriggerStates();
            syncExportForms();
            const url = applyStateToUrl(new URL(window.location.href), { resetPage: true });
            window.history.replaceState({}, '', url.toString());
            await updateList(url.toString());
        });
        clearColumnFiltersBtn?.addEventListener('click', async () => {
            COLUMN_KEYS.forEach((key) => columnFilters[key].clear());
            closeColumnFilterPopover();
            updateColumnFilterTriggerStates();
            syncExportForms();
            const url = applyStateToUrl(new URL(window.location.href), { resetPage: true });
            window.history.replaceState({}, '', url.toString());
            await updateList(url.toString());
        });

        pagination.addEventListener('click', (event) => {
            const link = event.target.closest('a');
            if (!link) return;
            event.preventDefault();
            const url = applyStateToUrl(new URL(link.href), { resetPage: false });
            window.history.replaceState({}, '', url.toString());
            updateList(url.toString());
        });

        tbody.addEventListener('click', (event) => {
            const row = event.target.closest('.weapon-row');
            if (!row) return;
            if (event.target.closest('.weapon-export-checkbox, button, a, label')) return;
            if (selectedWeaponId === row.dataset.weaponId) {
                clearSelectedRow();
                return;
            }
            setSelectedRow(row);
        });

        tbody.addEventListener('change', (event) => {
            const exportCheckbox = event.target.closest('.weapon-export-checkbox');
            if (exportCheckbox) {
                const row = exportCheckbox.closest('.weapon-row');
                if (exportCheckbox.checked) {
                    exportSelection.add(exportCheckbox.value);
                    if (row) exportSelectionData.set(exportCheckbox.value, extractWeaponSummary(row));
                } else {
                    exportSelection.delete(exportCheckbox.value);
                    exportSelectionData.delete(exportCheckbox.value);
                }
                syncExportForms();
            }
        });

        exportFilteredForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            syncExportForms();
            exportMenu.removeAttribute('open');
            const previewUrl = new URL(exportPreviewUrl, window.location.origin);
            appendCurrentStateToSearchParams(previewUrl.searchParams, false);
            const response = await fetch(previewUrl.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) return;
            const data = await response.json();
            if (data.has_filters) {
                openExportModal({
                    description: exportPreviewDescription(data.count, 'filtered', data.truncated),
                    items: Array.isArray(data.items) ? data.items : [],
                    editLabel: '{{ __('Editar filtros') }}',
                    submitForm: exportFilteredForm,
                });
                return;
            }
            openExportModal({
                description: `{{ __('Se descargarán') }} ${data.count} ${data.count === 1 ? '{{ __('arma') }}' : '{{ __('armas') }}'}.`,
                warning: '{{ __('Vas a exportar todas las armas.') }}',
                showEdit: false,
                submitForm: exportFilteredForm,
            });
        });

        exportSelectedForm.addEventListener('submit', (event) => {
            event.preventDefault();
            syncExportForms();
            if (exportSelection.size === 0) return;
            const items = Array.from(exportSelection).map((id) => exportSelectionData.get(id)).filter(Boolean);
            exportMenu.removeAttribute('open');
            openExportModal({
                description: exportPreviewDescription(exportSelection.size, 'selected'),
                items,
                editLabel: '{{ __('Editar selección') }}',
                submitForm: exportSelectedForm,
            });
        });

        exportModalConfirm.addEventListener('click', () => {
            if (!pendingExportForm) return;
            const formToSubmit = pendingExportForm;
            syncExportForms();
            closeExportModal();
            HTMLFormElement.prototype.submit.call(formToSubmit);
        });

        exportModalCancel.addEventListener('click', closeExportModal);
        exportModalEdit.addEventListener('click', closeExportModal);
        exportModalClose.addEventListener('click', closeExportModal);
        exportModalBackdrop.addEventListener('click', closeExportModal);

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            if (openFilterContext) {
                closeColumnFilterPopover();
                return;
            }
            if (!exportModal.classList.contains('hidden')) {
                closeExportModal();
            }
        });

        if (input.value.trim() !== '') highlight(input.value.trim());
        syncSelectionDetailsFromVisibleRows();
        syncExportForms();
        clearSelectedRow();
        syncExportCheckboxes();
        updateResultsCount({{ $weapons->count() }}, {{ $weapons->total() }});
        updateColumnFilterTriggerStates();

        window.addEventListener('resize', () => {
            if (openFilterContext?.trigger) positionColumnFilterPopover(openFilterContext.trigger);
        });
        window.addEventListener('scroll', () => {
            if (openFilterContext?.trigger) positionColumnFilterPopover(openFilterContext.trigger);
        }, { passive: true });
        document.getElementById('weapons-table-scroll')?.addEventListener('scroll', () => {
            if (openFilterContext?.trigger) positionColumnFilterPopover(openFilterContext.trigger);
        }, { passive: true });
    })();
</script>

<script>
    (() => {
        const tableScroll = document.getElementById('weapons-table-scroll');
        const fakeScrollbar = document.getElementById('weapons-scrollbar');
        const scrollTop = sessionStorage.getItem('weaponsScrollTop');
        const tableLeft = sessionStorage.getItem('weaponsTableScrollLeft');

        if (scrollTop !== null && tableScroll) {
            tableScroll.scrollTop = Number(scrollTop);
            sessionStorage.removeItem('weaponsScrollTop');
        }
        if (tableScroll && tableLeft !== null) {
            tableScroll.scrollLeft = Number(tableLeft);
            if (fakeScrollbar) {
                fakeScrollbar.scrollLeft = Number(tableLeft);
            }
            sessionStorage.removeItem('weaponsTableScrollLeft');
        }
        window.syncWeaponsHorizontalScrollbar?.();
    })();
</script>
