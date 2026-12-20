<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Mapa') }}</h2>
                <span class="pf-head__sub">{{ __('Ubicación operativa de las armas.') }}</span>
            </div>
        </div>
    </x-slot>

    <div class="py-2 sj-map-page">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                <div class="sj-ui-card sj-map-card overflow-visible">
                    <div class="sj-ui-card__body p-0 text-gray-900">
                        <div class="sj-map-stage sj-map-compact">
                            <div class="sj-map-controls" id="weapons-map-controls">
                                <div class="sj-map-search sj-map-search--compact" id="weapons-map-search-shell">
                                    <label class="pf-search sj-map-search__field">
                                        <input
                                            id="weapons-map-search"
                                            type="text"
                                            class="sj-map-search__input"
                                            placeholder="{{ __('Serie, tipo, cliente o lugar') }}"
                                            autocomplete="off"
                                        >
                                    </label>
                                    <button type="button" id="weapons-map-search-clear" class="pf-btn sj-map-search__clear" hidden>{{ __('Limpiar') }}</button>
                                    <div id="weapons-map-search-results" class="sj-map-search__results hidden"></div>
                                </div>
                                <div class="pf-segmented sj-map-controls__types" role="group" aria-label="{{ __('Tipo de mapa') }}">
                                    <button type="button" data-map-type="roadmap">{{ __('Mapa') }}</button>
                                    <button type="button" class="is-active" data-map-type="hybrid">{{ __('Satélite') }}</button>
                                </div>
                                <div class="sj-map-controls__zoom" role="group" aria-label="{{ __('Zoom') }}">
                                    <button type="button" id="weapons-map-zoom-out" class="pf-btn" aria-label="{{ __('Reducir') }}">−</button>
                                    <button type="button" id="weapons-map-zoom-in" class="pf-btn" aria-label="{{ __('Ampliar') }}">+</button>
                                </div>
                                <button type="button" id="weapons-map-fullscreen" class="pf-btn sj-map-controls__fullscreen" aria-label="{{ __('Pantalla completa') }}">⛶</button>
                            </div>
                            <div id="weapons-map" data-endpoint="{{ route('maps.weapons') }}" class="sj-map-stage__canvas"></div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    @include('maps.partials.help')
</x-app-layout>

@include('partials.google-maps')
@vite('resources/js/map.js')
