@php
    $stateLabels = [
        'blocked' => __('Bloqueado'),
        'assigned' => __('Asignado'),
        'available' => __('Disponible'),
    ];

    $stateCounts = $clients
        ->map(fn ($client): string => (int) ($blockedClientCounts[$client->id] ?? 0) > 0
            ? 'blocked'
            : (in_array($client->id, $assigned, true) ? 'assigned' : 'available'))
        ->countBy();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('portfolios.index') }}" class="pf-head__back">&larr; {{ __('Asignaciones') }}</a>
                <h2>{{ $user->name }}</h2>
                <span class="pf-tag">{{ $user->isAdmin() ? __('Administrador') : __('Responsable') }}</span>
            </div>

            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $assignedCount }}</span>
                    <span class="pf-keystats__label">{{ __('asignados') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $blockedCount }}</span>
                    <span class="pf-keystats__label">{{ __('bloqueados') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $availableCount }}</span>
                    <span class="pf-keystats__label">{{ __('disponibles') }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="pf-edit">
        <div class="sj-page-shell sj-page-shell--wide pf">
            @if ($errors->any())
                <div class="pf-edit__alert mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="pf-layout">
                <form method="POST" action="{{ route('portfolios.update', $user) }}" id="portfolio-update-form" class="pf-form">
                    @csrf
                    @method('PUT')

                    <div class="pf-toolbar">
                        <label class="pf-search">
                            <svg width="11" height="11" viewBox="0 0 11 11" aria-hidden="true">
                                <circle cx="4.7" cy="4.7" r="3.2" fill="none" stroke="currentColor"/>
                                <path d="m7.2 7.2 2.6 2.6" stroke="currentColor"/>
                            </svg>
                            <input id="portfolio-search" type="search" placeholder="{{ __('Buscar cliente...') }}" autocomplete="off">
                        </label>

                        <div class="pf-segmented" role="tablist" aria-label="{{ __('Filtro de clientes') }}">
                            <button type="button" class="portfolio-filter is-active" data-filter="all">{{ __('Todos') }} <span>{{ $clients->count() }}</span></button>
                            <button type="button" class="portfolio-filter" data-filter="assigned">{{ __('Asignados') }} <span>{{ $stateCounts['assigned'] ?? 0 }}</span></button>
                            <button type="button" class="portfolio-filter" data-filter="available">{{ __('Disponibles') }} <span>{{ $stateCounts['available'] ?? 0 }}</span></button>
                            <button type="button" class="portfolio-filter" data-filter="blocked">{{ __('Bloqueados') }} <span>{{ $stateCounts['blocked'] ?? 0 }}</span></button>
                        </div>

                        <span class="pf-toolbar__spacer"></span>
                        <span id="portfolio-visible-count" class="pf-toolbar__meta"></span>
                        <button type="button" id="portfolio-select-visible" class="pf-btn">{{ __('Seleccionar visibles') }}</button>
                        <button type="button" id="portfolio-clear-visible" class="pf-btn">{{ __('Limpiar visibles') }}</button>
                    </div>

                    <div class="pf-table pf-table--fill">
                        <div class="pf-row pf-row--clients pf-row--head">
                            <span></span>
                            <span>{{ __('Cliente') }}</span>
                            <span>{{ __('Estado') }}</span>
                            <span class="pf-cell-r">{{ __('Armas') }}</span>
                        </div>

                        <div class="pf-list" id="portfolio-cards">
                            @foreach ($clients as $client)
                                @php
                                    $isAssigned = in_array($client->id, $assigned, true);
                                    $blockedWeapons = (int) ($blockedClientCounts[$client->id] ?? 0);
                                    $state = $blockedWeapons > 0 ? 'blocked' : ($isAssigned ? 'assigned' : 'available');
                                @endphp
                                <label
                                    class="pf-row pf-row--clients pf-client"
                                    data-client-card
                                    data-state="{{ $state }}"
                                    data-state-label="{{ $stateLabels[$state] }}"
                                    data-weapons="{{ $blockedWeapons }}"
                                    data-label="{{ $client->name }}"
                                    data-name="{{ \Illuminate\Support\Str::lower($client->name) }}"
                                    @if ($state === 'blocked') title="{{ __('Tiene armas asignadas') }} ({{ $blockedWeapons }})" @endif
                                >
                                    <input
                                        type="checkbox"
                                        name="clients[]"
                                        value="{{ $client->id }}"
                                        @checked($isAssigned)
                                        data-client-checkbox
                                    >
                                    <span class="pf-client__name pf-cell-trunc">{{ $client->name }}</span>
                                    <span @class(['pf-state', 'pf-state--available' => $state === 'available'])>
                                        <i @class(['pf-dot', 'pf-dot--lock' => $state === 'blocked', 'pf-dot--ok' => $state === 'assigned'])></i>
                                        {{ $stateLabels[$state] }}
                                        @if ($state === 'blocked')
                                            <svg width="9" height="10" viewBox="0 0 9 10" aria-hidden="true">
                                                <rect x="0.5" y="4.5" width="8" height="5" rx="1" fill="none" stroke="currentColor"/>
                                                <path d="M2.5 4.5V3a2 2 0 0 1 4 0v1.5" fill="none" stroke="currentColor"/>
                                            </svg>
                                        @endif
                                    </span>
                                    <span @class(['pf-weapons', 'pf-weapons--none' => $blockedWeapons === 0])>{{ $blockedWeapons > 0 ? $blockedWeapons : '—' }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="pf-savebar">
                        <span id="portfolio-selected-count" class="pf-savebar__note"></span>
                        <div class="pf-savebar__actions">
                            <a href="{{ route('portfolios.index') }}" class="pf-btn">{{ __('Cancelar') }}</a>
                            <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar asignaciones') }}</button>
                        </div>
                    </div>
                </form>

                <aside class="pf-rail">
                    <div class="pf-rail__sel">
                        <span class="pf-eyebrow">{{ __('Selección') }}</span>
                        <span class="pf-rail__big">
                            <strong id="portfolio-rail-clients">0</strong>
                            <span>{{ __('clientes') }}</span>
                            <em>·</em>
                            <strong id="portfolio-rail-weapons" class="is-sm">0</strong>
                            <span>{{ __('armas') }}</span>
                        </span>
                    </div>

                    <div class="pf-rail__rule"></div>

                    <form method="POST" action="{{ route('portfolios.transfer', $user) }}" class="pf-transfer" id="portfolio-transfer-form">
                        @csrf

                        <label for="portfolio-transfer-user" class="pf-eyebrow">{{ __('Transferir cartera') }}</label>
                        <div class="pf-transfer__row">
                            <select id="portfolio-transfer-user" name="to_user_id" class="pf-select" required>
                                <option value="">{{ __('Usuario destino') }}</option>
                                @foreach ($responsibles as $responsible)
                                    @if ($responsible->id !== $user->id)
                                        <option value="{{ $responsible->id }}" data-email="{{ $responsible->email }}">{{ $responsible->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <button type="submit" class="pf-btn pf-btn--primary">
                                {{ __('Transferir') }} <span id="portfolio-transfer-count" class="pf-num">0</span>
                            </button>
                        </div>
                        <span class="pf-transfer__hint">{{ __('Las armas activas de los clientes seleccionados pasan al destino.') }}</span>
                    </form>
                </aside>
            </div>
        </div>
    </div>

    <div id="portfolio-transfer-modal" class="pf pf-modal hidden" aria-hidden="true">
        <div class="pf-modal__backdrop"></div>
        <div class="pf-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="portfolio-transfer-modal-title">
            <div class="pf-modal__header">
                <h3 id="portfolio-transfer-modal-title" class="pf-modal__title">{{ __('Confirmar transferencia') }}</h3>
                <button type="button" id="portfolio-transfer-modal-close" class="pf-modal__close" aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>

            <div class="pf-modal__body">
                <div class="pf-modal__flow">
                    <span class="pf-modal__party">
                        <x-portfolio-avatar :name="$user->name" size="lg" />
                        <div>
                            <strong>{{ $user->name }}</strong>
                            <span>{{ __('Origen') }}</span>
                        </div>
                    </span>
                    <svg class="pf-modal__arrow" width="46" height="8" viewBox="0 0 46 8" aria-hidden="true">
                        <path d="M0 4h44M40 1l4 3-4 3" fill="none" stroke="currentColor"/>
                    </svg>
                    <span class="pf-modal__party">
                        <span id="portfolio-transfer-modal-avatar" class="pf-avatar pf-avatar--lg" aria-hidden="true"></span>
                        <div>
                            <strong id="portfolio-transfer-modal-destination"></strong>
                            <span>{{ __('Destino') }}</span>
                        </div>
                    </span>
                    <span class="pf-keystats pf-modal__stats">
                        <span class="pf-keystats__item">
                            <span class="pf-keystats__value" id="portfolio-transfer-modal-clients">0</span>
                            <span class="pf-keystats__label">{{ __('clientes') }}</span>
                        </span>
                        <span class="pf-keystats__item">
                            <span class="pf-keystats__value" id="portfolio-transfer-modal-weapons">0</span>
                            <span class="pf-keystats__label">{{ __('armas') }}</span>
                        </span>
                    </span>
                </div>

                <div class="pf-table">
                    <div class="pf-row pf-row--modal pf-row--head">
                        <span>{{ __('Cliente') }}</span>
                        <span>{{ __('Estado') }}</span>
                        <span class="pf-cell-r">{{ __('Armas') }}</span>
                    </div>
                    <div class="pf-modal__list" id="portfolio-transfer-modal-list"></div>
                </div>

                <p id="portfolio-transfer-modal-description" class="pf-modal__note"></p>
                <p id="portfolio-transfer-modal-summary" class="pf-modal__note"></p>
            </div>

            <div class="pf-modal__footer">
                <button type="button" id="portfolio-transfer-modal-edit" class="pf-link">&larr; {{ __('Editar selección') }}</button>
                <div class="pf-modal__actions">
                    <button type="button" id="portfolio-transfer-modal-cancel" class="pf-btn">{{ __('Cancelar') }}</button>
                    <button type="button" id="portfolio-transfer-modal-confirm" class="pf-btn pf-btn--primary">{{ __('Confirmar transferencia') }}</button>
                </div>
            </div>
        </div>
    </div>

    @include('portfolios.partials.help-edit')
</x-app-layout>

<script>
    (() => {
        const $ = (id) => document.getElementById(id);

        const searchInput = $('portfolio-search');
        const cards = Array.from(document.querySelectorAll('[data-client-card]'));
        const filterButtons = Array.from(document.querySelectorAll('.portfolio-filter'));
        const visibleCount = $('portfolio-visible-count');
        const selectedCount = $('portfolio-selected-count');
        const transferCount = $('portfolio-transfer-count');
        const railClients = $('portfolio-rail-clients');
        const railWeapons = $('portfolio-rail-weapons');
        const selectVisible = $('portfolio-select-visible');
        const clearVisible = $('portfolio-clear-visible');
        const transferForm = $('portfolio-transfer-form');
        const destinationSelect = $('portfolio-transfer-user');
        const transferModal = $('portfolio-transfer-modal');
        const modalSummary = $('portfolio-transfer-modal-summary');
        const modalDescription = $('portfolio-transfer-modal-description');
        const modalDestination = $('portfolio-transfer-modal-destination');
        const modalAvatar = $('portfolio-transfer-modal-avatar');
        const modalClients = $('portfolio-transfer-modal-clients');
        const modalWeapons = $('portfolio-transfer-modal-weapons');
        const modalList = $('portfolio-transfer-modal-list');
        const modalConfirm = $('portfolio-transfer-modal-confirm');
        const modalCancel = $('portfolio-transfer-modal-cancel');
        const modalEdit = $('portfolio-transfer-modal-edit');
        const modalClose = $('portfolio-transfer-modal-close');
        const modalBackdrop = transferModal?.querySelector('.pf-modal__backdrop');

        const required = [searchInput, visibleCount, selectedCount, transferCount, railClients, railWeapons, selectVisible, clearVisible, transferForm, destinationSelect, transferModal, modalSummary, modalDescription, modalDestination, modalAvatar, modalClients, modalWeapons, modalList, modalConfirm, modalCancel, modalEdit, modalClose, modalBackdrop];
        if (!cards.length || required.some((element) => !element)) {
            return;
        }

        let activeFilter = 'all';

        const checkboxForCard = (card) => card.querySelector('[data-client-checkbox]');
        const selectedCards = () => cards.filter((card) => checkboxForCard(card)?.checked);
        const weaponsOf = (card) => Number.parseInt(card.dataset.weapons || '0', 10) || 0;

        const initials = (name) => name
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map((part) => part.charAt(0).toUpperCase())
            .join('');

        const selectedCountLabel = (count) => count === 1
            ? '{{ __('1 cliente seleccionado') }}'
            : `${count} {{ __('clientes seleccionados') }}`;

        const applyFilters = () => {
            const term = searchInput.value.trim().toLowerCase();
            let visible = 0;

            cards.forEach((card) => {
                const show = card.dataset.name.includes(term)
                    && (activeFilter === 'all' || card.dataset.state === activeFilter);
                card.classList.toggle('is-hidden', !show);
                visible += show ? 1 : 0;
            });

            visibleCount.textContent = visible === 1
                ? '{{ __('1 cliente visible') }}'
                : `${visible} {{ __('clientes visibles') }}`;
        };

        const syncSelection = () => {
            const chosen = selectedCards();
            const weapons = chosen.reduce((total, card) => total + weaponsOf(card), 0);

            selectedCount.textContent = selectedCountLabel(chosen.length);
            transferCount.textContent = String(chosen.length);
            railClients.textContent = String(chosen.length);
            railWeapons.textContent = String(weapons);
        };

        const setVisibleChecked = (checked) => {
            cards
                .filter((card) => !card.classList.contains('is-hidden'))
                .forEach((card) => {
                    const checkbox = checkboxForCard(card);
                    if (checkbox) {
                        checkbox.checked = checked;
                    }
                });
            syncSelection();
        };

        const buildModalRow = (card) => {
            const row = document.createElement('div');
            row.className = 'pf-row pf-row--modal';

            const name = document.createElement('span');
            name.className = 'pf-cell-trunc';
            name.textContent = card.dataset.label || '';

            const state = document.createElement('span');
            state.className = 'pf-state' + (card.dataset.state === 'available' ? ' pf-state--available' : '');
            const dot = document.createElement('i');
            dot.className = 'pf-dot' + (card.dataset.state === 'blocked' ? ' pf-dot--lock' : (card.dataset.state === 'assigned' ? ' pf-dot--ok' : ''));
            state.append(dot, document.createTextNode(card.dataset.stateLabel || ''));

            const weapons = document.createElement('span');
            const count = weaponsOf(card);
            weapons.className = 'pf-weapons' + (count === 0 ? ' pf-weapons--none' : '');
            weapons.textContent = count > 0 ? String(count) : '—';

            row.append(name, state, weapons);

            return row;
        };

        const closeModal = () => {
            transferModal.classList.add('hidden');
            transferModal.setAttribute('aria-hidden', 'true');
        };

        const openModal = (chosen, destinationName) => {
            const weapons = chosen.reduce((total, card) => total + weaponsOf(card), 0);

            modalDestination.textContent = destinationName;
            modalAvatar.textContent = initials(destinationName);
            modalClients.textContent = String(chosen.length);
            modalWeapons.textContent = String(weapons);
            modalList.replaceChildren(...chosen.map(buildModalRow));

            modalDescription.textContent = @json(__('Se transferirán los clientes seleccionados desde :user hacia :destination.'))
                .replace(':user', @json($user->name))
                .replace(':destination', destinationName);
            modalSummary.textContent = @json(__('¿Confirmas la transferencia de :count cliente(s)?'))
                .replace(':count', chosen.length);

            transferModal.classList.remove('hidden');
            transferModal.setAttribute('aria-hidden', 'false');
        };

        searchInput.addEventListener('input', applyFilters);

        filterButtons.forEach((button) => {
            button.addEventListener('click', () => {
                activeFilter = button.dataset.filter || 'all';
                filterButtons.forEach((item) => item.classList.toggle('is-active', item === button));
                applyFilters();
            });
        });

        cards.forEach((card) => checkboxForCard(card)?.addEventListener('change', syncSelection));
        selectVisible.addEventListener('click', () => setVisibleChecked(true));
        clearVisible.addEventListener('click', () => setVisibleChecked(false));

        transferForm.addEventListener('submit', (event) => {
            event.preventDefault();

            const chosen = selectedCards();
            if (chosen.length === 0) {
                alert(@json(__('Seleccione al menos un cliente para transferir.')));
                return;
            }

            if (!destinationSelect.value) {
                destinationSelect.focus();
                return;
            }

            const destinationName = destinationSelect.selectedOptions?.[0]?.textContent?.trim() || @json(__('el nuevo usuario'));
            openModal(chosen, destinationName);
        });

        modalConfirm.addEventListener('click', () => {
            transferForm.querySelectorAll('input[name="clients[]"]').forEach((input) => input.remove());

            selectedCards().forEach((card) => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'clients[]';
                hidden.value = checkboxForCard(card).value;
                transferForm.appendChild(hidden);
            });

            closeModal();
            HTMLFormElement.prototype.submit.call(transferForm);
        });

        [modalCancel, modalEdit, modalClose, modalBackdrop].forEach((element) => element.addEventListener('click', closeModal));

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !transferModal.classList.contains('hidden')) {
                closeModal();
            }
        });

        applyFilters();
        syncSelection();
    })();
</script>
