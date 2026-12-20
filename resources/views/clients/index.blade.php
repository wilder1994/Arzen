<x-app-layout header-compact>
    @php
        $pageTitle = Auth::user()->isResponsible() && !Auth::user()->isAdmin() ? __('Mis clientes') : __('Clientes');
        $clientCountLabel = number_format($clients->total()) . ' ' . ($clients->total() === 1 ? 'cliente' : 'clientes');
    @endphp

    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ $pageTitle }}</h2>
                <span class="pf-head__sub">{{ __('Clientes, sedes e instalaciones.') }}</span>
            </div>
            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value" id="clients-count">{{ $clientCountLabel }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="clients-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif

                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert">
                        <ul class="list-disc pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="pf-toolbar clients-toolbar">
                    <label class="pf-search clients-toolbar__search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input
                            id="clients-search"
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="{{ __('Buscar cliente') }}"
                            aria-label="{{ __('Buscar cliente') }}"
                            autocomplete="off"
                        >
                    </label>
                    <button type="button" id="clients-search-clear" class="pf-link" @if ($search === '') hidden @endif>{{ __('Limpiar') }}</button>
                    <span class="pf-toolbar__spacer"></span>
                    @can('create', App\Models\Client::class)
                        <a href="{{ route('clients.create') }}" class="pf-btn pf-btn--primary">{{ __('Nuevo cliente') }}</a>
                    @endcan
                </div>

                <div id="clients-results">
                    @include('clients.partials.index_results', ['clients' => $clients, 'search' => $search])
                </div>
            </section>
        </div>

        <div id="client-ficha-modal" class="pf-modal hidden" role="dialog" aria-modal="true" aria-labelledby="client-ficha-title">
            <div class="pf-modal__backdrop" data-close-ficha></div>
            <div class="pf pf-modal__dialog pf-modal__dialog--lg">
                <div class="pf-modal__header">
                    <h3 id="client-ficha-title" class="pf-modal__title"></h3>
                    <button type="button" class="pf-modal__close" data-close-ficha aria-label="{{ __('Cerrar') }}">&times;</button>
                </div>
                <div id="client-ficha-body" class="pf-modal__body clients-ficha-body"></div>
            </div>
        </div>

        <div id="location-modal" class="pf-modal hidden" role="dialog" aria-modal="true" aria-labelledby="location-modal-title">
            <div class="pf-modal__backdrop" data-close-map></div>
            <div class="pf pf-modal__dialog pf-modal__dialog--lg">
                <div class="pf-modal__header">
                    <h3 id="location-modal-title" class="pf-modal__title"></h3>
                    <button type="button" class="pf-modal__close" data-close-map aria-label="{{ __('Cerrar') }}">&times;</button>
                </div>
                <iframe id="location-modal-frame" class="clients-location-frame" title="{{ __('Ubicación') }}"></iframe>
            </div>
        </div>
    </div>

    @include('clients.partials.help')

    @push('scripts')
        <script>
            (() => {
                const input = document.getElementById('clients-search');
                const clearButton = document.getElementById('clients-search-clear');
                const results = document.getElementById('clients-results');
                const count = document.getElementById('clients-count');
                const modal = document.getElementById('location-modal');
                const modalTitle = document.getElementById('location-modal-title');
                const modalFrame = document.getElementById('location-modal-frame');
                const fichaModal = document.getElementById('client-ficha-modal');
                const fichaTitle = document.getElementById('client-ficha-title');
                const fichaBody = document.getElementById('client-ficha-body');

                if (!input || !results || !count || !clearButton || !modal || !fichaModal) {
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

                const closeFicha = () => {
                    fichaModal.classList.add('hidden');
                    fichaBody.replaceChildren();
                };

                const openFicha = (id, title) => {
                    const template = document.getElementById(id);
                    if (!template) {
                        return;
                    }

                    fichaTitle.textContent = title;
                    fichaBody.replaceChildren(template.content.cloneNode(true));
                    fichaModal.classList.remove('hidden');
                };

                const currentState = () => ({
                    q: input.value.trim(),
                });

                const applyStateToUrl = (url, { resetPage = false } = {}) => {
                    const state = currentState();
                    const page = resetPage ? '1' : (url.searchParams.get('page') || '1');

                    url.search = '';

                    if (state.q !== '') {
                        url.searchParams.set('q', state.q);
                    }

                    url.searchParams.set('page', page);
                };

                const updateList = async (url) => {
                    closeFicha();

                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });

                    if (!response.ok) {
                        return;
                    }

                    const data = await response.json();
                    results.innerHTML = data.results;
                    count.textContent = data.countLabel;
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

                    timer = setTimeout(() => {
                        updateList(url.toString());
                    }, 300);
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

                fichaModal.addEventListener('click', (event) => {
                    if (event.target.closest('[data-close-ficha]')) {
                        closeFicha();
                    }
                });

                results.addEventListener('click', (event) => {
                    const fichaButton = event.target.closest('[data-open-ficha]');
                    if (fichaButton) {
                        openFicha(fichaButton.dataset.openFicha || '', fichaButton.dataset.fichaTitle || '');
                        return;
                    }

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
