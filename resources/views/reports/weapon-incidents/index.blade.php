@php
    $filters = $filters ?? [];
    $selectedYear = ($filters['year'] ?? null) !== null && $filters['year'] !== '' ? (int) $filters['year'] : null;
    $selectedStatus = (string) ($filters['status'] ?? '');
    $search = (string) ($filters['q'] ?? '');
    $selectedClient = ($filters['client_id'] ?? null) !== null && $filters['client_id'] !== '' ? (int) $filters['client_id'] : null;
    $selectedTypeId = ($filters['type_id'] ?? null) !== null && $filters['type_id'] !== '' ? (int) $filters['type_id'] : null;

    $selectedType = $selectedType ?? null;
    $canCreate = (bool) ($canCreate ?? false);
    $clients = collect($clients ?? []);
    $incidentsUrl = $selectedType
        ? route('reports.weapon-incidents.show', $selectedType)
        : route('reports.weapon-incidents.index');

    $counts = $dashboard['status_counts'] ?? [];
    $statusSegments = [
        '' => ['label' => __('Todas'), 'count' => (int) ($counts['total'] ?? 0)],
        'open' => ['label' => __('Abiertas'), 'count' => (int) ($counts['open'] ?? 0)],
        'in_progress' => ['label' => __('En proceso'), 'count' => (int) ($counts['in_progress'] ?? 0)],
        'closed' => ['label' => __('Cerradas'), 'count' => (int) ($counts['closed'] ?? 0)],
    ];

    $hasFilters = $search !== ''
        || $selectedStatus !== ''
        || $selectedYear !== null
        || $selectedClient !== null
        || ($selectedType === null && $selectedTypeId !== null);

    $periodHelper = $dashboard['period_helper'] ?? null;
    $kpis = collect($dashboard['kpis'] ?? []);
    $chartData = $dashboard['chart_config'] ?? $dashboard['charts'] ?? [];

    $caseRouteName = 'reports.weapon-incidents.case';
    $caseUrlTemplate = \Illuminate\Support\Facades\Route::has($caseRouteName)
        ? route($caseRouteName, ['__INCIDENT__'])
        : '';

    $typesMeta = collect($types ?? [])->map(fn ($type) => [
        'id' => $type->id,
        'name' => $type->name,
        'requires_modality' => (bool) data_get($type, 'requires_modality', ! empty(($modalityMap ?? [])[$type->id] ?? [])),
        'requires_attachment' => (bool) data_get($type, 'requires_attachment', false),
    ])->values()->all();

    $openCreate = old('incident_type_id') && ! old('focus_incident_id');
    $openCaseId = old('focus_incident_id', request('focus_incident'));

    $incidentConfig = array_replace_recursive([
        'modalityMap' => $modalityMap ?? [],
        'searchUrl' => route('reports.weapon-incidents.weapons.search'),
        'caseUrlTemplate' => $caseUrlTemplate,
        'casePlaceholder' => '__INCIDENT__',
        'openCreate' => (bool) $openCreate,
        'openCaseId' => $openCaseId ? (int) $openCaseId : null,
        'types' => $typesMeta,
        'i18n' => [
            'loading' => __('Cargando expediente…'),
            'loadError' => __('No se pudo cargar el expediente.'),
            'retry' => __('Reintentar'),
            'caseTitle' => __('Expediente'),
            'notApplicable' => __('No aplica'),
            'select' => __('Seleccione'),
            'searching' => __('Buscando…'),
            'noWeapons' => __('Sin armas para esa búsqueda.'),
            'searchError' => __('No se pudo buscar armas.'),
            'attachmentRequired' => __('Este tipo de novedad requiere soporte documental.'),
            'attachmentOptional' => __('El soporte documental es opcional para este tipo.'),
            'previewEmpty' => __('Seleccione un documento para previsualizarlo.'),
            'previewUnavailable' => __('Este formato no admite vista previa. Descárguelo para revisarlo.'),
            'previewLoading' => __('Cargando vista previa…'),
            'previewFailed' => __('No se pudo abrir la vista previa. Use Descargar para revisar el archivo.'),
            'reported' => __('Reportadas'),
            'closed' => __('Cerradas'),
            'within' => __('Dentro del plazo'),
            'outside' => __('Fuera del plazo'),
            'noData' => __('Sin datos para el filtro actual.'),
        ],
    ], $incidentConfig ?? []);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('reports.index') }}" class="pf-head__back">&larr; {{ __('Reportes') }}</a>
                <h2>{{ $selectedType ? __('Novedades: ') . $selectedType->name : __('Novedades operativas') }}</h2>
                <span class="pf-head__sub">{{ __('Hurtos, pérdidas, incautaciones y bajas') }}</span>
            </div>

            <div class="pf-keystats" id="incidents-stats" data-live-region>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ number_format((int) ($counts['open'] ?? 0)) }}</span>
                    <span class="pf-keystats__label">{{ mb_strtolower(__('Abiertas')) }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ number_format((int) ($counts['in_progress'] ?? 0)) }}</span>
                    <span class="pf-keystats__label">{{ mb_strtolower(__('En proceso')) }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ number_format((int) ($counts['overdue'] ?? 0)) }}</span>
                    <span class="pf-keystats__label">{{ mb_strtolower(__('Plazo vencido')) }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ number_format((int) ($counts['closed'] ?? 0)) }}</span>
                    <span class="pf-keystats__label">{{ mb_strtolower(__('Cerradas')) }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="ni-page" data-incident-module>
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd ni ni-viewport">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok ni-viewport__flash" role="status"><p>{{ session('status') }}</p></div>
                @endif

                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger ni-viewport__flash" role="alert">
                        <p class="wd-flash__title">{{ __('No fue posible completar la operación.') }}</p>
                        @foreach ($errors->all() as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="GET" action="{{ $incidentsUrl }}" class="pf-toolbar ni-viewport__toolbar" id="incidents-filters">
                    @if ($selectedStatus !== '')
                        <input type="hidden" name="status" value="{{ $selectedStatus }}">
                    @endif

                    <label class="pf-search">
                        <svg width="11" height="11" viewBox="0 0 11 11" aria-hidden="true">
                            <circle cx="4.7" cy="4.7" r="3.2" fill="none" stroke="currentColor"/>
                            <path d="m7.2 7.2 2.6 2.6" stroke="currentColor"/>
                        </svg>
                        <input id="incidents-filter-q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Serie, código, cliente u observación') }}" autocomplete="off">
                    </label>

                    <div class="pf-segmented" id="incidents-segments" role="group" aria-label="{{ __('Estado') }}" data-live-region>
                        @foreach ($statusSegments as $key => $segment)
                            <a href="{{ request()->fullUrlWithQuery(['status' => $key === '' ? null : $key, 'page' => null]) }}" class="{{ $selectedStatus === $key ? 'is-active' : '' }}">{{ $segment['label'] }} <span>{{ $segment['count'] }}</span></a>
                        @endforeach
                    </div>

                    @if ($selectedType)
                        <a href="{{ route('reports.weapon-incidents.index', array_filter(['year' => $selectedYear])) }}" class="pf-link" title="{{ __('Quitar filtro de tipo') }}">{{ $selectedType->name }} &times;</a>
                    @else
                        <select id="incidents-filter-type" name="type_id" class="pf-select pf-select--type" aria-label="{{ __('Tipo') }}" onchange="this.form.submit()">
                            <option value="">{{ __('Todos los tipos') }}</option>
                            @foreach ($types as $type)
                                <option value="{{ $type->id }}" @selected($selectedTypeId === (int) $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    @endif

                    <select id="incidents-filter-year" name="year" class="pf-select pf-select--year" aria-label="{{ __('Año') }}" onchange="this.form.submit()">
                        <option value="" @selected($selectedYear === null)>{{ __('Todos los años') }}</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected($selectedYear === (int) $year)>{{ $year }}</option>
                        @endforeach
                    </select>

                    @if ($clients->isNotEmpty())
                        <select id="incidents-filter-client" name="client_id" class="pf-select pf-select--client" aria-label="{{ __('Cliente') }}" onchange="this.form.submit()">
                            <option value="">{{ __('Todos los clientes') }}</option>
                            @foreach ($clients as $clientId => $clientName)
                                @php
                                    $optionId = is_object($clientName) ? $clientName->id : $clientId;
                                    $optionName = is_object($clientName) ? $clientName->name : $clientName;
                                @endphp
                                <option value="{{ $optionId }}" @selected($selectedClient === (int) $optionId)>{{ $optionName }}</option>
                            @endforeach
                        </select>
                    @endif

                    @if ($hasFilters)
                        <a href="{{ $incidentsUrl }}" class="pf-link">{{ __('Limpiar') }}</a>
                    @endif

                    <span class="pf-toolbar__spacer"></span>
                    <span class="pf-toolbar__meta">{{ trans_choice('{1} 1 novedad|[0,*] :count novedades', $incidents->total(), ['count' => $incidents->total()]) }}</span>
                    @if ($canCreate)
                        <button type="button" class="pf-btn pf-btn--primary" x-data x-on:click.prevent="$dispatch('open-modal', 'weapon-incident-create')">{{ __('Nueva novedad') }}</button>
                    @endif
                </form>

                <div class="ni-viewport__split">
                    <div class="ni-viewport__list" id="incidents-live" data-live-region>
                        @include('reports.weapon-incidents.partials.list')
                    </div>

                    <div class="ni-viewport__charts">
                        <div class="ni-period pf-modal__note" id="incidents-period" data-live-region>
                            @if ($periodHelper)
                                <span>{{ $periodHelper }}</span>
                            @else
                                @foreach ($kpis as $kpi)
                                    <span class="ni-period__item">
                                        <strong>{{ number_format((int) ($kpi['value'] ?? 0)) }}</strong>
                                        {{ $kpi['label'] ?? '' }}
                                        @if (! empty($kpi['helper']))
                                            <em class="pf-cell-muted">{{ $kpi['helper'] }}</em>
                                        @endif
                                    </span>
                                @endforeach
                            @endif
                        </div>

                        <div id="incidents-charts" class="ni-charts" data-live-region>
                            <article class="ni-chart-card">
                                <header class="ni-chart-card__head">
                                    <strong>{{ __('Novedades por tipo') }}</strong>
                                    <span class="pf-cell-muted">{{ $selectedType ? __('Distribución de modalidades') : __('Casos reportados') }}</span>
                                </header>
                                <div class="ni-chart" id="ni-chart-types" role="img" aria-label="{{ __('Novedades por tipo') }}"></div>
                            </article>

                            <article class="ni-chart-card">
                                <header class="ni-chart-card__head">
                                    <strong>{{ __('Reportadas y cerradas') }}</strong>
                                    <span class="pf-cell-muted">{{ __('Casos por mes') }}</span>
                                </header>
                                <div class="ni-chart" id="ni-chart-timeline" role="img" aria-label="{{ __('Reportadas y cerradas') }}"></div>
                            </article>

                            <article class="ni-chart-card">
                                <header class="ni-chart-card__head">
                                    <strong>{{ __('Abiertas por dias') }}</strong>
                                    <span class="pf-cell-muted">{{ __('Casos abiertos por días desde el reporte') }}</span>
                                </header>
                                <div class="ni-chart" id="ni-chart-aging" role="img" aria-label="{{ __('Abiertas por dias') }}"></div>
                            </article>

                            <script type="application/json" id="incidents-charts-data">@json($chartData)</script>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    @if ($canCreate)
        @include('reports.weapon-incidents.partials.create-modal')
    @endif
    @include('reports.weapon-incidents.partials.case-modal')
    @include('reports.weapon-incidents.partials.help')

    <script type="application/json" id="incidents-config">@json($incidentConfig)</script>
</x-app-layout>
