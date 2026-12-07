<x-app-layout>
    <x-slot name="header">
        @php
            $selectedYear = $filters['year'] ?? null;
            $incidentsUrl = $selectedType ? route('reports.weapon-incidents.show', $selectedType) : route('reports.weapon-incidents.index');
        @endphp

        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ $selectedType ? __('Novedades: ') . $selectedType->name : __('Novedades operativas') }}</h2>
                <span class="pf-head__sub">{{ __('Consolidado histórico por tipo, modalidad y arma.') }}</span>
            </div>

            <div class="pf-toolbar pf-toolbar--inline">
                <a href="{{ route('reports.index') }}" class="pf-link">{{ __('Volver a reportes') }}</a>

                <form method="GET" action="{{ $incidentsUrl }}" class="pf-toolbar pf-toolbar--inline">
                    <select id="incident-year" name="year" class="pf-select" aria-label="{{ __('Año') }}" onchange="this.form.submit()">
                        <option value="" @selected($selectedYear === null)>{{ __('Todos los años') }}</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected($selectedYear === (int) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                    @if ($selectedYear !== null)
                        <a href="{{ $incidentsUrl }}" class="pf-link">{{ __('Limpiar') }}</a>
                    @endif
                </form>

                <button
                    type="button"
                    class="pf-btn"
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'weapon-incidents-list')"
                >
                    {{ __('Lista') }}
                </button>

                @can('create', App\Models\WeaponIncident::class)
                    <button type="button" class="pf-btn pf-btn--primary" data-open-modal="weapon-incident-modal">
                        {{ __('Agregar reporte') }}
                    </button>
                @endcan
            </div>
        </div>
    </x-slot>

    <div
        class="py-8"
        data-incident-module
        data-incident-modality-map='@json($modalityMap)'
        data-open-create-modal="{{ old('incident_type_id') && !old('focus_incident_id') ? '1' : '0' }}"
        data-open-incident-case="{{ old('focus_incident_id', request('focus_incident')) }}"
    >
        <div class="sj-report-shell mx-auto space-y-6 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="rounded-xl bg-green-50 p-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            @include('reports.weapon-incidents.base')
        </div>
    </div>

    <x-modal name="weapon-incidents-list" maxWidth="7xl" focusable>
        <div class="border-b border-gray-100 px-4 py-4 sm:px-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Detalle') }}</p>
                    <h3 class="sj-type-section text-gray-900">{{ __('Listado de reportes') }}</h3>
                    <p class="mt-1 max-w-2xl text-sm text-gray-600">
                        {{ __('Mismo alcance que los filtros de año y tipo. Busca por cualquier texto visible (serie, código, cliente, tipo…).') }}
                    </p>
                </div>
                <button
                    type="button"
                    class="sj-ui-btn sj-ui-btn--ghost shrink-0"
                    x-on:click="$dispatch('close-modal', 'weapon-incidents-list')"
                >
                    {{ __('Cerrar') }}
                </button>
            </div>
        </div>

        <div class="space-y-4 px-4 pb-6 pt-4 sm:px-6" x-data="{ q: '' }">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="w-full sm:max-w-xl">
                    <label for="weapon-incidents-list-search" class="sr-only">{{ __('Buscar en la tabla') }}</label>
                    <input
                        id="weapon-incidents-list-search"
                        type="search"
                        x-model.debounce.300ms="q"
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="{{ __('Buscar (ej. número de serie, código arma, cliente, tipo…)') }}"
                        class="sj-ui-field__control block w-full"
                    />
                </div>
                <p class="text-xs text-gray-500">
                    {{ __('Mostrando :count registros', ['count' => $incidents->count()]) }}
                </p>
            </div>

            @include('reports.weapon-incidents.partials.incidents-table')
        </div>
    </x-modal>

    @can('create', App\Models\WeaponIncident::class)
        @include('reports.weapon-incidents.modal')
    @endcan
</x-app-layout>
