<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Inicio') }}</h2>
                <span class="pf-head__sub">{{ data_get($dashboard, 'scope_label') }}</span>
            </div>
            <span
                class="pf-toolbar__meta db-asof"
                x-data
                x-init="$store.dbClock.setFrom(@js(data_get($dashboard, 'as_of'))); $store.dbClock.start()"
                x-text="'{{ __('Actualizado') }} · ' + $store.dbClock.formatted()"
            ></span>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="sj-page-shell sj-page-shell--wide">
            <div
                class="db-home"
                data-dashboard-root
                x-data="dashboardMonitor({
                    initialData: @js($dashboard),
                    dataUrl: '{{ route('dashboard.metrics') }}',
                    i18n: {
                        reported: @js(__('Reportadas')),
                        closed: @js(__('Cerradas')),
                        pending: @js(__('Pendientes')),
                        accepted: @js(__('Aceptadas')),
                        compliance: @js(__('% vigentes')),
                        vigente: @js(__('Vigente')),
                        preventiva: @js(__('Preventiva')),
                        porVencer: @js(__('Por vencer')),
                        vencido: @js(__('Vencido')),
                        incautada: @js(__('Incautación en trámite')),
                        noData: @js(__('Sin datos para el filtro actual.')),
                        allResponsibles: @js(__('Todos los responsables')),
                        noResponsibleMatch: @js(__('Sin responsables para ese filtro.')),
                    },
                })"
                x-init="init()"
            >
                <section class="ni-pills db-meta">
                    <template x-for="item in dashboard.meta" :key="item.label">
                        <a
                            class="ni-pill"
                            :class="{ 'ni-pill--link': !!item.url }"
                            :href="item.url || undefined"
                            :role="item.url ? undefined : 'group'"
                            @click="if (!item.url) $event.preventDefault()"
                        >
                            <span class="ni-pill__label" x-text="item.label"></span>
                            <strong class="ni-pill__value tabular-nums" x-text="formatNumber(item.value)"></strong>
                        </a>
                    </template>
                </section>

                <section class="db-kpis">
                    <template x-for="item in dashboard.kpis" :key="item.key || item.label">
                        <a
                            class="db-kpi"
                            :class="`db-kpi--${item.tone}`"
                            :href="item.url || undefined"
                            :role="item.url ? undefined : 'group'"
                            @click="if (!item.url) $event.preventDefault()"
                        >
                            <span class="db-kpi__label" x-text="item.label"></span>
                            <strong class="db-kpi__value" x-text="formatNumber(item.value)"></strong>
                            <span class="db-kpi__helper" x-text="item.helper"></span>
                        </a>
                    </template>
                </section>

                <section class="db-board ni-box">
                    <h3 class="ni-box__title">{{ __('Operación por responsable') }}</h3>

                    <div class="pf-toolbar db-board__toolbar">
                        <span class="pf-toolbar__spacer"></span>
                        <div
                            class="db-board__combo"
                            @keydown.escape.window="closeResponsibleCombo()"
                            @click.outside="closeResponsibleCombo()"
                        >
                            <label class="sr-only" for="db-responsible-search">{{ __('Buscar responsable') }}</label>
                            <div class="db-board__combo-field">
                                <input
                                    id="db-responsible-search"
                                    type="text"
                                    class="pf-input"
                                    placeholder="{{ __('Buscar responsable') }}"
                                    autocomplete="off"
                                    spellcheck="false"
                                    role="combobox"
                                    :aria-expanded="responsibleComboOpen ? 'true' : 'false'"
                                    aria-controls="db-responsible-options"
                                    aria-autocomplete="list"
                                    x-model="responsibleQuery"
                                    @focus="openResponsibleCombo()"
                                    @input="openResponsibleCombo()"
                                    @keydown.arrow-down.prevent="openResponsibleCombo()"
                                >
                                <button
                                    type="button"
                                    class="db-board__combo-toggle"
                                    @click="toggleResponsibleCombo()"
                                    :aria-label="responsibleComboOpen ? '{{ __('Cerrar opciones') }}' : '{{ __('Mostrar opciones') }}'"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                            <div
                                id="db-responsible-options"
                                class="db-board__combo-panel"
                                x-show="responsibleComboOpen"
                                x-cloak
                                role="listbox"
                            >
                                <button
                                    type="button"
                                    class="db-board__combo-option"
                                    role="option"
                                    @click="selectResponsible('')"
                                >
                                    <strong x-text="i18n.allResponsibles"></strong>
                                </button>
                                <template x-for="row in responsibleComboOptions()" :key="row.name">
                                    <button
                                        type="button"
                                        class="db-board__combo-option"
                                        role="option"
                                        @click="selectResponsible(row.name)"
                                    >
                                        <strong x-text="row.name"></strong>
                                        <small class="pf-cell-muted" x-text="row.zone || '—'"></small>
                                    </button>
                                </template>
                                <p
                                    class="db-board__combo-empty"
                                    x-show="responsibleComboOptions().length === 0"
                                    x-text="i18n.noResponsibleMatch"
                                ></p>
                            </div>
                        </div>
                    </div>

                    <div class="db-board__scroll">
                        <div class="db-board__table" role="table" aria-label="{{ __('Operación por responsable') }}">
                            <div class="db-board__row db-board__row--head" role="row">
                                <span role="columnheader">{{ __('Responsable') }}</span>
                                <span class="text-right" role="columnheader">{{ __('Armas') }}</span>
                                <span class="text-right" role="columnheader">{{ __('Munición') }}</span>
                                <span class="text-right" role="columnheader">{{ __('Proveedores') }}</span>
                                <span class="text-right" role="columnheader">{{ __('Novedades abiertas') }}</span>
                                <span class="text-right" role="columnheader">{{ __('Cerradas') }}</span>
                                <span class="text-right" role="columnheader">{{ __('Total reportes') }}</span>
                            </div>
                            <template x-for="row in filteredResponsibleRows()" :key="row.name">
                                <div class="db-board__row" role="row">
                                    <span role="cell">
                                        <strong x-text="row.name"></strong>
                                        <small class="pf-cell-muted" x-text="row.zone || '—'"></small>
                                    </span>
                                    <span class="text-right tabular-nums" role="cell" x-text="formatNumber(row.weapons)"></span>
                                    <span class="text-right tabular-nums" role="cell" x-text="formatNumber(row.ammo)"></span>
                                    <span class="text-right tabular-nums" role="cell" x-text="formatNumber(row.providers)"></span>
                                    <span class="text-right tabular-nums" role="cell" :class="row.open > 0 ? 'db-board__open' : ''" x-text="formatNumber(row.open)"></span>
                                    <span class="text-right tabular-nums" role="cell" x-text="formatNumber(row.closed)"></span>
                                    <span class="text-right tabular-nums font-semibold" role="cell" x-text="formatNumber(row.total)"></span>
                                </div>
                            </template>
                            <div class="db-board__row db-board__row--empty" role="row" x-show="filteredResponsibleRows().length === 0">
                                <span role="cell">{{ __('Sin responsables en este filtro.') }}</span>
                            </div>
                        </div>
                    </div>
                </section>

                <div id="dashboard-charts" class="db-charts">
                    <div class="db-charts__row db-charts__row--2">
                        <article class="ni-chart-card">
                            <header class="ni-chart-card__head">
                                <span class="pf-cell-muted">{{ __('Tendencia') }}</span>
                                <strong>{{ __('Novedades reportadas y cerradas') }}</strong>
                            </header>
                            <div class="ni-chart" id="db-chart-incident-timeline" role="img" aria-label="{{ __('Novedades reportadas y cerradas') }}"></div>
                        </article>
                        <article class="ni-chart-card">
                            <header class="ni-chart-card__head">
                                <span class="pf-cell-muted">{{ __('Cumplimiento') }}</span>
                                <strong>{{ __('% documentos vigentes') }}</strong>
                            </header>
                            <div class="ni-chart" id="db-chart-compliance" role="img" aria-label="{{ __('Porcentaje de documentos vigentes') }}"></div>
                        </article>
                    </div>

                    <div class="db-charts__row db-charts__row--3">
                        <article class="ni-chart-card">
                            <header class="ni-chart-card__head">
                                <span class="pf-cell-muted">{{ __('Cilindros') }}</span>
                                <strong>{{ __('Novedades abiertas por tipo') }}</strong>
                            </header>
                            <div class="ni-chart" id="db-chart-incidents-type" role="img" aria-label="{{ __('Novedades abiertas por tipo') }}"></div>
                        </article>
                        <article class="ni-chart-card">
                            <header class="ni-chart-card__head">
                                <span class="pf-cell-muted">{{ __('Cilindros') }}</span>
                                <strong>{{ __('Aging de casos abiertos') }}</strong>
                            </header>
                            <div class="ni-chart" id="db-chart-aging" role="img" aria-label="{{ __('Aging de casos abiertos') }}"></div>
                        </article>
                        <article class="ni-chart-card">
                            <header class="ni-chart-card__head">
                                <span class="pf-cell-muted">{{ __('Cilindros') }}</span>
                                <strong>{{ __('Custodia y taller') }}</strong>
                            </header>
                            <div class="ni-chart" id="db-chart-custody" role="img" aria-label="{{ __('Custodia y taller') }}"></div>
                        </article>
                    </div>

                    <div class="db-charts__row db-charts__row--2">
                        <article class="ni-chart-card">
                            <header class="ni-chart-card__head">
                                <div class="db-chart-card__title-row">
                                    <div>
                                        <span class="pf-cell-muted">{{ __('Planeación') }}</span>
                                        <strong>{{ __('Renovaciones por mes') }}</strong>
                                    </div>
                                    <label class="db-year" x-show="dashboard.renewal_chart?.years?.length">
                                        <span class="pf-cell-muted">{{ __('Año') }}</span>
                                        <select
                                            class="pf-select"
                                            :value="String(renewalYear)"
                                            @change="applyRenewalYear($event.target.value)"
                                        >
                                            <template x-for="year in dashboard.renewal_chart.years" :key="year">
                                                <option
                                                    :value="String(year)"
                                                    :selected="String(year) === String(renewalYear)"
                                                    x-text="year"
                                                ></option>
                                            </template>
                                        </select>
                                    </label>
                                </div>
                            </header>
                            <div class="ni-chart ni-chart--tall" id="db-chart-renewal" role="img" aria-label="{{ __('Renovaciones por mes') }}"></div>
                        </article>
                        <article class="ni-chart-card">
                            <header class="ni-chart-card__head">
                                <span class="pf-cell-muted">{{ __('Flujo') }}</span>
                                <strong>{{ __('Transferencias en el tiempo') }}</strong>
                            </header>
                            <div class="ni-chart ni-chart--tall" id="db-chart-transfer-timeline" role="img" aria-label="{{ __('Transferencias en el tiempo') }}"></div>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
