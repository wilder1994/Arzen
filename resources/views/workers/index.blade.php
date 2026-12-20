<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Trabajadores') }}</h2>
                <span class="pf-head__sub">{{ __('Personal de la operación.') }}</span>
            </div>
            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value" id="workers-global-total">{{ $countLabel }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="workers-page py-2">
        <div
            class="sj-page-shell sj-page-shell--wide"
            x-data="{
                historyOpen: false,
                historyTitle: '',
                historyLoading: false,
                historyEntries: [],
                async openHistory(title, url) {
                    this.historyTitle = title;
                    this.historyOpen = true;
                    this.historyLoading = true;
                    this.historyEntries = [];
                    try {
                        const r = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '' }});
                        const d = await r.json();
                        this.historyEntries = d.entries || [];
                    } catch (e) {
                        this.historyEntries = [];
                    } finally {
                        this.historyLoading = false;
                    }
                }
            }"
        >
            <section class="pf wd">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif
                @if ($errors->has('restore'))
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first('restore') }}</p></div>
                @endif

                <div class="pf-toolbar workers-toolbar">
                    <label class="pf-search workers-toolbar__search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input
                            id="workers-search"
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="{{ __('Nombre o cédula') }}"
                            aria-label="{{ __('Nombre o cédula') }}"
                            autocomplete="off"
                        >
                    </label>
                    <button type="button" id="workers-search-clear" class="pf-link" aria-label="{{ __('Limpiar búsqueda') }}" @if ($search === '') hidden @endif>{{ __('Limpiar') }}</button>
                    <span class="pf-toolbar__spacer"></span>
                    <button type="button" id="workers-open-filters" class="pf-btn">{{ __('Filtros') }}</button>
                    @can('create', App\Models\Worker::class)
                        <a href="{{ route('workers.create') }}" class="pf-btn pf-btn--primary">{{ __('Nuevo trabajador') }}</a>
                    @endcan
                </div>

                <div id="workers-filters" class="pf-modal hidden" role="dialog" aria-modal="true" aria-labelledby="workers-filters-title">
                    <div class="pf-modal__backdrop" data-close-filters></div>
                    <form method="GET" action="{{ route('workers.index') }}" class="pf pf-modal__dialog">
                        <div class="pf-modal__header">
                            <h3 id="workers-filters-title" class="pf-modal__title">{{ __('Filtros') }}</h3>
                            <button type="button" class="pf-modal__close" data-close-filters aria-label="{{ __('Cerrar') }}">&times;</button>
                        </div>
                        <div class="pf-modal__body workers-filters">
                            <input type="hidden" name="q" id="workers-filter-q" value="{{ $search }}">
                            <div class="uf-field">
                                <label for="workers-filter-client" class="uf-label">{{ __('Cliente') }}</label>
                                <select id="workers-filter-client" name="client_id" class="pf-select">
                                    <option value="">{{ __('Todos') }}</option>
                                    @foreach ($clients as $client)
                                        <option value="{{ $client->id }}" @selected($clientId == $client->id)>{{ $client->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="uf-field">
                                <label for="workers-filter-position" class="uf-label">{{ __('Cargo') }}</label>
                                <select id="workers-filter-position" name="position_id" class="pf-select">
                                    <option value="">{{ __('Todos') }}</option>
                                    @foreach ($positions as $position)
                                        <option value="{{ $position->id }}" @selected($positionId == $position->id)>{{ $position->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if ($showResponsibleFilter)
                                <div class="uf-field">
                                    <label for="workers-filter-responsible" class="uf-label">{{ __('Responsable') }}</label>
                                    <select id="workers-filter-responsible" name="responsible_user_id" class="pf-select">
                                        <option value="">{{ __('Todos') }}</option>
                                        @foreach ($responsibles as $responsible)
                                            <option value="{{ $responsible->id }}" @selected($responsibleId == $responsible->id)>{{ $responsible->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="uf-field">
                                <label for="workers-filter-archive" class="uf-label">{{ __('Estado') }}</label>
                                <select id="workers-filter-archive" name="archive" class="pf-select">
                                    <option value="active" @selected($archiveFilter === 'active')>{{ __('Solo activos') }}</option>
                                    <option value="archived" @selected($archiveFilter === 'archived')>{{ __('Solo archivados') }}</option>
                                    <option value="all" @selected($archiveFilter === 'all')>{{ __('Todos') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="pf-modal__footer">
                            <button type="submit" class="pf-btn pf-btn--primary">{{ __('Aplicar') }}</button>
                        </div>
                    </form>
                </div>

                <div id="workers-tbody">
                    @include('workers.partials.index_rows', ['workers' => $workers])
                </div>

                <div id="workers-pagination">
                    @include('workers.partials.index_pagination', ['workers' => $workers])
                </div>
            </section>

            <div class="pf-modal" x-show="historyOpen" x-cloak role="dialog" aria-modal="true" @keydown.escape.window="historyOpen = false">
                <div class="pf-modal__backdrop" @click="historyOpen = false"></div>
                <div class="pf pf-modal__dialog" @click.stop>
                    <div class="pf-modal__header">
                        <h3 class="pf-modal__title">{{ __('Historial') }}: <span x-text="historyTitle"></span></h3>
                        <button type="button" class="pf-modal__close" @click="historyOpen = false" aria-label="{{ __('Cerrar') }}">&times;</button>
                    </div>
                    <div class="pf-modal__body workers-history">
                        <template x-if="historyLoading">
                            <p class="pf-cell-muted">{{ __('Cargando…') }}</p>
                        </template>
                        <template x-if="!historyLoading && historyEntries.length === 0">
                            <p class="pf-cell-muted">{{ __('No hay entradas en el historial.') }}</p>
                        </template>
                        <ul x-show="!historyLoading && historyEntries.length">
                            <template x-for="e in historyEntries" :key="e.id">
                                <li>
                                    <p class="pf-cell-muted">
                                        <span x-text="e.at"></span>
                                        <span x-show="e.user"> · <span x-text="e.user"></span></span>
                                    </p>
                                    <pre x-text="e.body"></pre>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('workers.partials.help')

    @push('scripts')
        <script>
            (() => {
                const input = document.getElementById('workers-search');
                const clearButton = document.getElementById('workers-search-clear');
                const count = document.getElementById('workers-global-total');
                const tbody = document.getElementById('workers-tbody');
                const pagination = document.getElementById('workers-pagination');
                const filters = document.getElementById('workers-filters');
                const openFilters = document.getElementById('workers-open-filters');
                const filterQuery = document.getElementById('workers-filter-q');
                const filterForm = filters?.querySelector('form');

                if (!input || !clearButton || !count || !tbody || !pagination || !filters || !openFilters) {
                    return;
                }

                const syncClear = () => {
                    clearButton.hidden = input.value.trim() === '';
                };

                const applyStateToUrl = (url, { resetPage = false } = {}) => {
                    const query = input.value.trim();
                    const page = resetPage ? '1' : (url.searchParams.get('page') || '1');
                    const kept = new URLSearchParams(url.search);
                    url.search = '';
                    ['client_id', 'position_id', 'responsible_user_id', 'archive'].forEach((key) => {
                        const value = kept.get(key);
                        if (value) {
                            url.searchParams.set(key, value);
                        }
                    });
                    if (query !== '') {
                        url.searchParams.set('q', query);
                    }
                    url.searchParams.set('page', page);
                };

                const updateList = async (url) => {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        return;
                    }
                    const data = await response.json();
                    tbody.innerHTML = data.tbody;
                    pagination.innerHTML = data.pagination;
                    if (data.count_label) {
                        count.textContent = data.count_label;
                    }
                    window.Alpine?.initTree?.(tbody);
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

                const openFilterModal = () => {
                    if (filterQuery) {
                        filterQuery.value = input.value.trim();
                    }
                    filters.classList.remove('hidden');
                };

                const closeFilterModal = () => {
                    filters.classList.add('hidden');
                };

                openFilters.addEventListener('click', openFilterModal);
                filters.addEventListener('click', (event) => {
                    if (event.target.closest('[data-close-filters]')) {
                        closeFilterModal();
                    }
                });
                filterForm?.addEventListener('submit', () => {
                    if (filterQuery) {
                        filterQuery.value = input.value.trim();
                    }
                });

                pagination.addEventListener('click', (event) => {
                    const link = event.target.closest('a');
                    if (!link || !link.href) {
                        return;
                    }
                    event.preventDefault();
                    const url = new URL(link.href);
                    applyStateToUrl(url);
                    window.history.replaceState({}, '', url.toString());
                    updateList(url.toString());
                });
            })();
        </script>
    @endpush
</x-app-layout>
