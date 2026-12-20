<x-app-layout header-compact>
    @php
        $installationCountLabel = number_format($installations->total()) . ' ' . ($installations->total() === 1 ? 'instalación' : 'instalaciones');
    @endphp

    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Instalaciones') }}</h2>
                <span class="pf-head__sub">{{ __('Sedes del cliente, con puestos, personas y armas.') }}</span>
            </div>
            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value" id="installations-count">{{ $installationCountLabel }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="installations-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif
                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
                @endif

                <div class="pf-toolbar installations-toolbar">
                    <label class="pf-search installations-toolbar__search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input
                            id="installations-q"
                            name="q"
                            type="search"
                            value="{{ $search }}"
                            placeholder="{{ __('Cliente o instalación') }}"
                            aria-label="{{ __('Cliente o instalación') }}"
                            autocomplete="off"
                        >
                    </label>
                    <button type="button" id="installations-search-clear" class="pf-link" aria-label="{{ __('Limpiar búsqueda') }}" @if ($search === '') hidden @endif>{{ __('Limpiar') }}</button>
                    <span class="pf-toolbar__spacer"></span>
                    @can('create', App\Models\Post::class)
                        <a href="{{ route('installations.create') }}" class="pf-btn pf-btn--primary">{{ __('Nueva instalación') }}</a>
                    @endcan
                </div>

                <div id="installations-results">
                    @include('installations.partials.index_results', [
                        'installations' => $installations,
                        'search' => $search,
                    ])
                </div>
            </section>
        </div>

        <div id="location-modal" class="pf-modal hidden" role="dialog" aria-modal="true" aria-labelledby="location-modal-title">
            <div class="pf-modal__backdrop" data-close-map></div>
            <div class="pf pf-modal__dialog pf-modal__dialog--lg">
                <div class="pf-modal__header">
                    <h3 id="location-modal-title" class="pf-modal__title"></h3>
                    <button type="button" class="pf-modal__close" data-close-map aria-label="{{ __('Cerrar') }}">&times;</button>
                </div>
                <iframe id="location-modal-frame" class="installations-location-frame" title="{{ __('Ubicación') }}"></iframe>
            </div>
        </div>
    </div>

    @include('installations.partials.help')

    @push('scripts')
        <script>
            (() => {
                const input = document.getElementById('installations-q');
                const clearButton = document.getElementById('installations-search-clear');
                const results = document.getElementById('installations-results');
                const modal = document.getElementById('location-modal');
                const modalTitle = document.getElementById('location-modal-title');
                const modalFrame = document.getElementById('location-modal-frame');

                if (!input || !clearButton || !results || !modal) {
                    return;
                }

                const syncClear = () => {
                    clearButton.hidden = input.value.trim() === '';
                };

                const openMap = (title, lat, lng) => {
                    modalTitle.textContent = title;
                    modalFrame.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(lat + ',' + lng) + '&z=16&output=embed';
                    modal.classList.remove('hidden');
                };

                const closeMap = () => {
                    modal.classList.add('hidden');
                    modalFrame.src = '';
                };

                const applyStateToUrl = (url, { resetPage = false } = {}) => {
                    const query = input.value.trim();
                    const page = resetPage ? '1' : (url.searchParams.get('page') || '1');
                    url.search = '';
                    if (query !== '') {
                        url.searchParams.set('q', query);
                    }
                    url.searchParams.set('page', page);
                };

                const updateList = async (url) => {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) {
                        return;
                    }
                    const data = await response.json();
                    results.innerHTML = data.results;
                    const count = document.getElementById('installations-count');
                    if (count && data.countLabel) {
                        count.textContent = data.countLabel;
                    }
                };

                let timer = null;
                input.addEventListener('input', () => {
                    syncClear();
                    const url = new URL(window.location.href);
                    applyStateToUrl(url, { resetPage: true });
                    window.history.replaceState({}, '', url.toString());
                    if (timer) {
                        clearTimeout(timer);
                    }
                    timer = setTimeout(() => updateList(url.toString()), 300);
                });

                clearButton.addEventListener('click', () => {
                    input.value = '';
                    input.dispatchEvent(new Event('input'));
                    input.focus();
                });

                modal.addEventListener('click', (event) => {
                    if (event.target.closest('[data-close-map]')) {
                        closeMap();
                    }
                });

                results.addEventListener('click', (event) => {
                    const mapButton = event.target.closest('.sj-map-pin');
                    if (mapButton) {
                        openMap(mapButton.dataset.mapTitle || '', mapButton.dataset.mapLat || '', mapButton.dataset.mapLng || '');
                        return;
                    }

                    const link = event.target.closest('a');
                    if (link && link.href && link.closest('.pagination, nav')) {
                        event.preventDefault();
                        const url = new URL(link.href);
                        applyStateToUrl(url);
                        window.history.replaceState({}, '', url.toString());
                        updateList(url.toString());
                    }
                });
            })();
        </script>
    @endpush
</x-app-layout>
