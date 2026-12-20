<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Proveedores') }}</h2>
                <span class="pf-head__sub">{{ __('Armeros y demás proveedores.') }}</span>
            </div>
            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value" id="suppliers-count">{{ $countLabel }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="suppliers-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif
                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
                @endif

                <div class="pf-toolbar suppliers-toolbar">
                    <label class="pf-search suppliers-toolbar__search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input
                            id="suppliers-search"
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="{{ __('Nombre, NIT o contacto') }}"
                            aria-label="{{ __('Buscar proveedor') }}"
                            autocomplete="off"
                        >
                    </label>
                    <button type="button" id="suppliers-search-clear" class="pf-link" @if ($search === '') hidden @endif>{{ __('Limpiar') }}</button>
                    <span class="pf-toolbar__spacer"></span>
                    @if (auth()->user()->canManageModule('posts'))
                        <a href="{{ route('suppliers.create') }}" class="pf-btn pf-btn--primary">{{ __('Nuevo proveedor') }}</a>
                    @endif
                </div>

                <div id="suppliers-results">
                    @include('suppliers.partials.index_results', ['suppliers' => $suppliers, 'search' => $search])
                </div>
            </section>
        </div>
    </div>

    @include('suppliers.partials.help')

    @push('scripts')
        <script>
            (() => {
                const input = document.getElementById('suppliers-search');
                const clearButton = document.getElementById('suppliers-search-clear');
                const results = document.getElementById('suppliers-results');
                const count = document.getElementById('suppliers-count');
                if (!input || !clearButton || !results || !count) {
                    return;
                }

                const syncClear = () => {
                    clearButton.hidden = input.value.trim() === '';
                };

                const updateList = async (url) => {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        return;
                    }
                    const data = await response.json();
                    results.innerHTML = data.results;
                    if (data.countLabel) {
                        count.textContent = data.countLabel;
                    }
                };

                let timer = null;
                input.addEventListener('input', () => {
                    syncClear();
                    const url = new URL(window.location.href);
                    const query = input.value.trim();
                    url.search = '';
                    if (query !== '') {
                        url.searchParams.set('q', query);
                    }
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
            })();
        </script>
    @endpush
</x-app-layout>
