<x-app-layout header-compact>
    @php
        $postsCountLabel = number_format($postsGlobalTotal, 0, ',', '.').' '.($postsGlobalTotal === 1 ? __('puesto') : __('puestos'));
        $hasFilters = $search !== '' || $clientId || $archiveFilter !== 'active';
    @endphp

    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Puestos') }}</h2>
                <span class="pf-head__sub">{{ __('Puntos de servicio de cada instalación.') }}</span>
            </div>
            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value" id="posts-global-total">{{ $postsCountLabel }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="posts-page py-2">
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

                <div class="pf-toolbar posts-toolbar">
                    <label class="pf-search posts-toolbar__search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input
                            id="posts-search"
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="{{ __('Nombre o dirección') }}"
                            aria-label="{{ __('Buscar puesto') }}"
                            autocomplete="off"
                        >
                    </label>
                    <select id="posts-filter-client" class="pf-select posts-toolbar__select" aria-label="{{ __('Cliente') }}">
                        <option value="">{{ __('Todos los clientes') }}</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected($clientId == $client->id)>{{ $client->name }}</option>
                        @endforeach
                    </select>
                    <select id="posts-filter-archive" class="pf-select posts-toolbar__select" aria-label="{{ __('Estado') }}">
                        <option value="active" @selected($archiveFilter === 'active')>{{ __('Solo activos') }}</option>
                        <option value="archived" @selected($archiveFilter === 'archived')>{{ __('Solo archivados') }}</option>
                        <option value="all" @selected($archiveFilter === 'all')>{{ __('Todos') }}</option>
                    </select>
                    <button type="button" id="posts-search-clear" class="pf-link" @if (! $hasFilters) hidden @endif>{{ __('Limpiar') }}</button>
                    <span class="pf-toolbar__spacer"></span>
                    @can('create', App\Models\Post::class)
                        <a href="{{ route('posts.create') }}" class="pf-btn pf-btn--primary">{{ __('Nuevo puesto') }}</a>
                    @endcan
                </div>

                <div id="posts-tbody">
                    @include('posts.partials.index_rows', ['posts' => $posts])
                </div>

                <div id="posts-pagination">
                    @include('posts.partials.index_pagination', ['posts' => $posts])
                </div>
            </section>

            <div class="pf-modal" x-show="historyOpen" x-cloak role="dialog" aria-modal="true" @keydown.escape.window="historyOpen = false">
                <div class="pf-modal__backdrop" @click="historyOpen = false"></div>
                <div class="pf pf-modal__dialog" @click.stop>
                    <div class="pf-modal__header">
                        <h3 class="pf-modal__title">{{ __('Historial') }}: <span x-text="historyTitle"></span></h3>
                        <button type="button" class="pf-modal__close" @click="historyOpen = false" aria-label="{{ __('Cerrar') }}">&times;</button>
                    </div>
                    <div class="pf-modal__body posts-history">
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

    @include('posts.partials.help')

    @push('scripts')
        <script>
            (() => {
                const input = document.getElementById('posts-search');
                const client = document.getElementById('posts-filter-client');
                const archive = document.getElementById('posts-filter-archive');
                const clearButton = document.getElementById('posts-search-clear');
                const results = document.getElementById('posts-tbody');
                const pagination = document.getElementById('posts-pagination');
                const count = document.getElementById('posts-global-total');
                if (!input || !client || !archive || !clearButton || !results || !pagination || !count) {
                    return;
                }

                const hasFilters = () => input.value.trim() !== '' || client.value !== '' || archive.value !== 'active';

                const syncClear = () => {
                    clearButton.hidden = !hasFilters();
                };

                const currentUrl = () => {
                    const url = new URL(window.location.href);
                    url.search = '';
                    const query = input.value.trim();
                    if (query !== '') {
                        url.searchParams.set('q', query);
                    }
                    if (client.value !== '') {
                        url.searchParams.set('client_id', client.value);
                    }
                    if (archive.value !== 'active') {
                        url.searchParams.set('archive', archive.value);
                    }
                    return url;
                };

                const updateList = async (url) => {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        return;
                    }
                    const data = await response.json();
                    if (typeof data.tbody === 'string') {
                        results.innerHTML = data.tbody;
                    }
                    if (typeof data.pagination === 'string') {
                        pagination.innerHTML = data.pagination;
                    }
                    if (data.total_global != null) {
                        const total = Number(data.total_global);
                        count.textContent = total.toLocaleString('es-CO') + ' ' + (total === 1 ? 'puesto' : 'puestos');
                    }
                    window.Alpine?.initTree?.(results);
                };

                let timer = null;
                const refresh = () => {
                    syncClear();
                    const url = currentUrl();
                    window.history.replaceState({}, '', url.toString());
                    if (timer) {
                        clearTimeout(timer);
                    }
                    timer = setTimeout(() => updateList(url.toString()), 250);
                };

                input.addEventListener('input', refresh);
                client.addEventListener('change', refresh);
                archive.addEventListener('change', refresh);
                clearButton.addEventListener('click', () => {
                    input.value = '';
                    client.value = '';
                    archive.value = 'active';
                    refresh();
                    input.focus();
                });
            })();
        </script>
    @endpush
</x-app-layout>
