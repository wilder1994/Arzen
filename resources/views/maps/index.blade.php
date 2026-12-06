<x-app-layout>
    <div class="py-8">
        <div class="sj-page-shell sj-page-shell--wide">
            {{-- overflow-visible: el InfoWindow de Google Maps no debe recortarse con el card --}}
            <div class="sj-ui-card sj-map-card overflow-visible">
                <div class="sj-ui-card__body p-0 text-gray-900">
                    <div class="sj-map-stage">
                        <div class="sj-map-search" id="weapons-map-search-shell">
                            <input
                                id="weapons-map-search"
                                type="text"
                                class="sj-map-search__input"
                                placeholder="{{ __('Serie, tipo, cliente o lugar') }}"
                                autocomplete="off"
                            >
                            <button type="button" id="weapons-map-search-clear" class="sj-map-search__clear" hidden>{{ __('Limpiar') }}</button>
                            <div id="weapons-map-search-results" class="sj-map-search__results hidden"></div>
                        </div>
                        <div id="weapons-map" data-endpoint="{{ route('maps.weapons') }}" class="sj-map-stage__canvas"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

@include('partials.google-maps')
@vite('resources/js/map.js')




