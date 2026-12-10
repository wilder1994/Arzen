<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Inicio') }}</h2>
                <span class="pf-head__sub">{{ data_get($dashboard, 'scope_label') }}</span>
            </div>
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
                    },
                })"
                x-init="init()"
            >
                <div class="db-meta">
                    <span class="db-meta__chip">
                        <span class="pf-cell-muted">{{ __('Actualizado') }}</span>
                        <strong x-text="formattedAsOf()"></strong>
                    </span>
                    <template x-for="item in dashboard.meta" :key="item.label">
                        <span class="db-meta__chip">
                            <span class="pf-cell-muted" x-text="item.label"></span>
                            <strong x-text="formatNumber(item.value)"></strong>
                        </span>
                    </template>
                </div>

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
                    <div class="db-board__head">
                        <div>
                            <p class="pf-cell-muted db-board__eyebrow">{{ __('Operación por responsable') }}</p>
                            <h3 class="ni-box__title">{{ __('Inventario y novedades por responsable') }}</h3>
                            <p class="pf-cell-muted">{{ __('Armas, munición, proveedores y casos reportables. Contenedor con altura fija y scroll interno.') }}</p>
                        </div>
                        <label class="db-board__search">
                            <span class="sr-only">{{ __('Buscar responsable') }}</span>
                            <input
                                type="search"
                                class="pf-input"
                                placeholder="{{ __('Buscar responsable') }}"
                                x-model="responsibleQuery"
                                autocomplete="off"
                            >
                        </label>
                    </div>

                    <div class="db-board__scroll">
                        <table class="db-board__table">
                            <thead>
                                <tr>
                                    <th class="text-left">{{ __('Responsable') }}</th>
                                    <th class="text-right">{{ __('Armas') }}</th>
                                    <th class="text-right">{{ __('Munición') }}</th>
                                    <th class="text-right">{{ __('Proveedores') }}</th>
                                    <th class="text-right">{{ __('Novedades abiertas') }}</th>
                                    <th class="text-right">{{ __('Cerradas') }}</th>
                                    <th class="text-right">{{ __('Total reportes') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in filteredResponsibleRows()" :key="row.name">
                                    <tr>
                                        <td>
                                            <strong x-text="row.name"></strong>
                                            <small class="pf-cell-muted" x-text="row.zone || '—'"></small>
                                        </td>
                                        <td class="text-right tabular-nums" x-text="formatNumber(row.weapons)"></td>
                                        <td class="text-right tabular-nums" x-text="formatNumber(row.ammo)"></td>
                                        <td class="text-right tabular-nums" x-text="formatNumber(row.providers)"></td>
                                        <td class="text-right tabular-nums" :class="row.open > 0 ? 'db-board__open' : ''" x-text="formatNumber(row.open)"></td>
                                        <td class="text-right tabular-nums" x-text="formatNumber(row.closed)"></td>
                                        <td class="text-right tabular-nums font-semibold" x-text="formatNumber(row.total)"></td>
                                    </tr>
                                </template>
                                <tr x-show="filteredResponsibleRows().length === 0">
                                    <td colspan="7" class="db-board__empty">{{ __('Sin responsables en este filtro.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="db-board__foot">
                        <span class="pf-cell-muted" x-text="`${filteredResponsibleRows().length} responsables`"></span>
                        <span class="pf-cell-muted">{{ __('Encabezado fijo · scroll interno') }}</span>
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
