<x-modal name="cancel-transfer" maxWidth="md" variant="pf" focusable>
    <form id="cancel-transfer-form" method="POST">
        @csrf
        @method('PATCH')
        <div class="pf-modal__header">
            <h3 class="pf-modal__title">{{ __('Cancelar transferencia') }}</h3>
            <button type="button" class="pf-modal__close" x-on:click="$dispatch('close-modal', 'cancel-transfer')" aria-label="{{ __('Cerrar') }}">&times;</button>
        </div>
        <div class="pf-modal__body">
            <p>{{ __('¿Cancelar esta transferencia pendiente?') }}</p>
            <p id="cancel-transfer-weapon" class="pf-modal__note"></p>
            <p class="pf-modal__note">{{ __('La munición y los cargadores reservados vuelven al origen.') }}</p>
        </div>
        <div class="pf-modal__footer">
            <span></span>
            <span class="pf-modal__actions">
                <button type="button" class="pf-btn" x-on:click="$dispatch('close-modal', 'cancel-transfer')">{{ __('Volver') }}</button>
                <button type="submit" class="pf-btn pf-btn--primary">{{ __('Confirmar cancelación') }}</button>
            </span>
        </div>
    </form>
</x-modal>

<x-modal name="transfer-history" maxWidth="6xl" variant="pf">
    <div data-transfers-history data-url="{{ route('transfers.history') }}">
        <div class="pf-modal__header">
            <h3 class="pf-modal__title">{{ __('Historial de transferencias') }}</h3>
            <button type="button" class="pf-modal__close" x-on:click="$dispatch('close-modal', 'transfer-history')" aria-label="{{ __('Cerrar') }}">&times;</button>
        </div>
        <div class="pf-modal__body">
            <div class="pf-toolbar" style="margin-bottom: 0">
                <div class="pf-segmented" role="group" aria-label="{{ __('Estado') }}" data-history-filters>
                    <button type="button" class="is-active" data-history-status="">{{ __('Todas') }}</button>
                    <button type="button" data-history-status="pending">{{ __('Pendientes') }}</button>
                    <button type="button" data-history-status="accepted">{{ __('Aceptadas') }}</button>
                    <button type="button" data-history-status="rejected">{{ __('Rechazadas') }}</button>
                    <button type="button" data-history-status="cancelled">{{ __('Canceladas') }}</button>
                </div>
                <span class="pf-toolbar__spacer"></span>
                <span class="pf-toolbar__meta" data-history-meta></span>
            </div>

            <div class="tr-history-scroll">
                <div class="pf-table">
                    <div class="pf-row pf-row--head tr-row--history">
                        <span>{{ __('Fecha') }}</span>
                        <span>{{ __('Estado') }}</span>
                        <span>{{ __('Arma') }}</span>
                        <span>{{ __('Munición') }}</span>
                        <span>{{ __('Solicitó → destinatario') }}</span>
                        <span>{{ __('Origen') }}</span>
                        <span>{{ __('Destino') }}</span>
                    </div>
                    <div data-history-body></div>
                    <p class="pf-empty" data-history-empty hidden>{{ __('Sin registros de historial.') }}</p>
                    <p class="pf-empty" data-history-loading>{{ __('Cargando…') }}</p>
                </div>
            </div>

            <div class="tr-history-more">
                <button type="button" class="pf-btn" data-history-more hidden>{{ __('Cargar más') }}</button>
            </div>
        </div>
        <div class="pf-modal__footer">
            <span class="pf-modal__note">{{ __('Últimas transferencias en las que participa, todos los estados.') }}</span>
            <span class="pf-modal__actions">
                <button type="button" class="pf-btn pf-btn--primary" x-on:click="$dispatch('close-modal', 'transfer-history')">{{ __('Cerrar') }}</button>
            </span>
        </div>
    </div>
</x-modal>

@if ($canManageTransfers)
    <x-modal name="bulk-transfer" maxWidth="4xl" variant="pf">
        <form method="POST" action="{{ route('transfers.bulk') }}" id="bulk-transfer-form">
            @csrf
            <input type="hidden" name="return" value="{{ $returnQuery }}">
            <input type="hidden" name="ammo_explicit" id="ammo-explicit" value="0">
            <input type="hidden" name="providers_explicit" id="providers-explicit" value="0">
            <div id="transfer-payload"></div>

            <div class="pf-modal__header">
                <h3 class="pf-modal__title">{{ __('Transferir armas') }}</h3>
                <button type="button" class="pf-modal__close" x-on:click="$dispatch('close-modal', 'bulk-transfer')" aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>

            <div class="pf-modal__body">
                <div class="tr-send">
                    <div class="tr-send__col">
                        <div class="tr-picker-bar">
                            <label class="pf-search">
                                <svg width="11" height="11" viewBox="0 0 11 11" aria-hidden="true">
                                    <circle cx="4.7" cy="4.7" r="3.2" fill="none" stroke="currentColor"/>
                                    <path d="m7.2 7.2 2.6 2.6" stroke="currentColor"/>
                                </svg>
                                <input id="weapons-filter" type="search" placeholder="{{ __('Filtrar armas…') }}" autocomplete="off">
                            </label>
                            <span class="pf-toolbar__meta">{{ __('Seleccionadas:') }} <strong id="selected-count">0</strong></span>
                            <span class="pf-toolbar__spacer"></span>
                            <label class="tr-check">
                                <input id="select-all" type="checkbox">
                                {{ __('Seleccionar todas') }}
                            </label>
                        </div>

                        <div class="pf-table tr-pick-table">
                            <div class="pf-row pf-row--head tr-row--pick">
                                <span></span>
                                <span>{{ __('Serie') }}</span>
                                <span>{{ __('Cliente') }}</span>
                                <span>{{ __('Responsable') }}</span>
                                <span>{{ __('Tipo') }}</span>
                            </div>
                            <div class="tr-pick-list" id="weapons-list">
                                @forelse ($weapons as $weapon)
                                    <label class="pf-row tr-row--pick"
                                        data-search="{{ strtolower(($weapon->internal_code ?? '') . ' ' . ($weapon->serial_number ?? '') . ' ' . ($weapon->weapon_type ?? '') . ' ' . ($weapon->activeClientAssignment?->client?->name ?? '') . ' ' . ($weapon->activeClientAssignment?->responsible?->name ?? '')) }}"
                                        data-responsible-id="{{ $weapon->activeClientAssignment?->responsible_user_id }}">
                                        <input type="checkbox" name="weapon_ids[]" value="{{ $weapon->id }}" @checked(in_array((string) $weapon->id, old('weapon_ids', []), true)) class="weapon-checkbox">
                                        <span class="tr-stack">
                                            <span>{{ $weapon->serial_number ?? $weapon->internal_code }}</span>
                                            <small>{{ $weapon->internal_code }}</small>
                                            <span class="tr-hint-conflict hidden" data-disabled-hint>{{ __('Ya pertenece al destinatario') }}</span>
                                        </span>
                                        <span class="pf-cell-trunc">{{ $weapon->activeClientAssignment?->client?->name ?? __('Sin destino') }}</span>
                                        <span class="pf-cell-trunc">{{ $weapon->activeClientAssignment?->responsible?->name ?? '—' }}</span>
                                        <span class="pf-cell-muted pf-cell-trunc">{{ $weapon->weapon_type }}</span>
                                    </label>
                                @empty
                                    <p class="pf-empty">{{ __('No hay armas disponibles para transferir.') }}</p>
                                @endforelse
                            </div>
                        </div>
                        @error('weapon_ids')
                            <p class="tr-field__error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="tr-send__col">
                        <div class="tr-field">
                            <label class="tr-field__label" for="bulk-to-user">{{ __('Destinatario') }}</label>
                            <select name="to_user_id" id="bulk-to-user" class="pf-select" required>
                                <option value="">{{ __('Seleccione') }}</option>
                                @foreach ($transferRecipients as $recipient)
                                    <option value="{{ $recipient->id }}" @selected(old('to_user_id') == $recipient->id)>{{ $recipient->name }}</option>
                                @endforeach
                            </select>
                            <p class="tr-field__hint">{{ __('El cliente y el puesto (o trabajador) de destino los asigna quien acepta la transferencia.') }}</p>
                            @error('to_user_id')
                                <p class="tr-field__error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="tr-field">
                            <span class="tr-field__label">{{ __('Fecha y hora') }}</span>
                            <input type="text" class="pf-input" value="{{ now()->format('Y-m-d H:i') }}" readonly tabindex="-1" aria-readonly="true">
                        </div>

                        <div class="tr-box">
                            <span class="tr-field__label">{{ __('Munición y proveedores') }}</span>
                            <p class="tr-field__hint">{{ __('Si no activa las opciones, el arma se envía sola. Quien acepta asigna el destino.') }}</p>
                            <div class="tr-inline">
                                <label class="tr-check">
                                    <input type="checkbox" name="send_ammo" id="transfer-send-ammo" value="1" @checked(old('send_ammo'))>
                                    {{ __('Incluir munición') }}
                                </label>
                                <label class="tr-check">
                                    <input type="checkbox" name="send_provider" id="transfer-send-provider" value="1" @checked(old('send_provider'))>
                                    {{ __('Incluir proveedores') }}
                                </label>
                                <button type="button" id="transfer-review-open" class="pf-btn pf-btn--sm" disabled>{{ __('Revisar munición') }}</button>
                            </div>
                            <p id="transfer-ammo-summary" class="tr-summary"></p>
                            @foreach (['ammo_lines', 'providers', 'stock_lines'] as $field)
                                @error($field)
                                    <p class="tr-field__error">{{ $message }}</p>
                                @enderror
                            @endforeach
                        </div>

                        @if ($transferCatalog['stocks'] !== [])
                            <div class="tr-box">
                                <span class="tr-field__label">{{ __('Munición en caja') }}</span>
                                <div id="transfer-stock-list" class="tr-stock-list">
                                    @foreach ($transferCatalog['stocks'] as $stock)
                                        <label class="tr-stock-row">
                                            <input type="checkbox" class="stock-checkbox" data-stock-id="{{ $stock['id'] }}">
                                            <span>{{ $stock['brand'] }} {{ $stock['caliber'] }} {{ $stock['lot'] }} · {{ $stock['post'] }}</span>
                                            <input type="number" class="stock-qty pf-input tr-qty" data-stock-id="{{ $stock['id'] }}" min="1" max="{{ $stock['quantity'] }}" value="{{ $stock['quantity'] }}" data-full="{{ $stock['quantity'] }}" data-brand="{{ $stock['brand'] }}" data-caliber="{{ $stock['caliber'] }}" data-post="{{ $stock['post'] }}" disabled>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (($transferCatalog['provider_stocks'] ?? []) !== [])
                            <div class="tr-box">
                                <span class="tr-field__label">{{ __('Proveedores en caja') }}</span>
                                <div id="transfer-provider-stock-list" class="tr-stock-list">
                                    @foreach ($transferCatalog['provider_stocks'] as $stock)
                                        <label class="tr-stock-row">
                                            <input type="checkbox" class="provider-stock-checkbox" data-post-id="{{ $stock['post_id'] }}">
                                            <span>{{ $stock['post'] }}</span>
                                            <input type="number" class="provider-stock-qty pf-input tr-qty" data-post-id="{{ $stock['post_id'] }}" min="1" max="{{ $stock['quantity'] }}" value="{{ $stock['quantity'] }}" data-full="{{ $stock['quantity'] }}" data-post="{{ $stock['post'] }}" disabled>
                                        </label>
                                    @endforeach
                                </div>
                                @error('provider_stocks')
                                    <p class="tr-field__error">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <div id="transfer-armerillo-note" class="wd-flash wd-flash--warn" role="note" hidden>
                            <p>{{ __('La munición o los proveedores de caja solo podrán aceptarse si el destinatario tiene un armerillo en el cliente que elija.') }}</p>
                        </div>

                        <div class="tr-field">
                            <label class="tr-field__label" for="transfer-note">{{ __('Observaciones') }}</label>
                            <textarea id="transfer-note" name="note" rows="2" spellcheck="true" class="pf-input pf-textarea">{{ old('note') }}</textarea>
                            @error('note')
                                <p class="tr-field__error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="pf-modal__footer">
                <span></span>
                <span class="pf-modal__actions">
                    <button type="button" class="pf-btn" x-on:click="$dispatch('close-modal', 'bulk-transfer')">{{ __('Cancelar') }}</button>
                    <button type="submit" class="pf-btn pf-btn--primary">{{ __('Transferir') }}</button>
                </span>
            </div>
        </form>
    </x-modal>

    <x-modal name="accept-transfer" maxWidth="xl" variant="pf">
        <form method="POST" id="accept-transfer-form">
            @csrf
            @method('PATCH')
            <input type="hidden" name="return" value="{{ $returnQuery }}">

            <div class="pf-modal__header">
                <h3 class="pf-modal__title">{{ __('Asignar destino operativo') }}</h3>
                <button type="button" class="pf-modal__close" x-on:click="$dispatch('close-modal', 'accept-transfer')" aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>

            <div class="pf-modal__body">
                <div class="tr-box">
                    <p id="accept-transfer-code" class="tr-review__title"></p>
                    <p id="accept-transfer-summary" class="tr-summary"></p>
                </div>

                <div class="tr-field">
                    <label class="tr-field__label" for="accept-client">{{ __('Cliente') }}</label>
                    <select name="client_id" id="accept-client" class="pf-select" required>
                        <option value="">{{ __('Seleccione') }}</option>
                        @foreach ($acceptClients as $client)
                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                        @endforeach
                    </select>
                    @error('client_id')
                        <p class="tr-field__error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="tr-field">
                    <label class="tr-field__label" for="accept-post" id="accept-post-label">{{ __('Puesto (opcional)') }}</label>
                    <select name="post_id" id="accept-post" class="pf-select">
                        <option value="">{{ __('Seleccione') }}</option>
                        @foreach ($acceptPosts as $post)
                            <option value="{{ $post->id }}" data-client-id="{{ $post->client_id }}" data-custody-role="{{ $post->custody_role }}">{{ $post->name }}@if ($post->custody_role === \App\Support\PostCustodyRole::ARMERILLO) ({{ __('Caja') }})@endif</option>
                        @endforeach
                    </select>
                    @error('post_id')
                        <p class="tr-field__error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="tr-field">
                    <label class="tr-field__label" for="accept-worker">{{ __('Trabajador (opcional)') }}</label>
                    <select name="worker_id" id="accept-worker" class="pf-select">
                        <option value="">{{ __('Seleccione') }}</option>
                        @foreach ($acceptWorkers as $worker)
                            <option value="{{ $worker->id }}" data-client-id="{{ $worker->client_id }}">{{ $worker->name }}</option>
                        @endforeach
                    </select>
                    @error('worker_id')
                        <p class="tr-field__error">{{ $message }}</p>
                    @enderror
                </div>

                <div id="accept-armerillo-warning" class="wd-flash wd-flash--warn" role="alert" hidden>
                    <p class="wd-flash__title">{{ __('Este cliente no tiene armerillos') }}</p>
                    <p>
                        {{ __('La munición y los proveedores de caja solo pueden guardarse en un armerillo. Cree primero un armerillo en el cliente y vuelva a aceptar.') }}
                        @if ($armerilloUrl)
                            <a class="wd-flash__link" href="{{ $armerilloUrl }}">{{ __('Ir a clientes e instalaciones') }}</a>
                        @endif
                    </p>
                </div>

                <p id="accept-ammo-hint" class="pf-modal__note">
                    {{ __('Puede elegir solo puesto, solo trabajador, o ambos. Si el puesto es un armerillo, la munición entra en esa caja. Si no, queda con el arma.') }}
                </p>
            </div>

            <div class="pf-modal__footer">
                <span></span>
                <span class="pf-modal__actions">
                    <button type="button" class="pf-btn" x-on:click="$dispatch('close-modal', 'accept-transfer')">{{ __('Cancelar') }}</button>
                    <button type="submit" id="accept-submit" class="pf-btn pf-btn--primary">{{ __('Aceptar transferencia') }}</button>
                </span>
            </div>
        </form>
    </x-modal>

    <x-modal name="transfer-ammo-review" maxWidth="xl" variant="pf">
        <div class="pf-modal__header">
            <h3 class="pf-modal__title">{{ __('Revisar munición') }}</h3>
            <button type="button" class="pf-modal__close" x-on:click="$dispatch('close-modal', 'transfer-ammo-review')" aria-label="{{ __('Cerrar') }}">&times;</button>
        </div>
        <div class="pf-modal__body">
            <div id="transfer-review-body" class="tr-review-body"></div>
            <p id="transfer-review-remainder" class="tr-summary"></p>
        </div>
        <div class="pf-modal__footer">
            <span></span>
            <span class="pf-modal__actions">
                <button type="button" class="pf-btn pf-btn--primary" x-on:click="$dispatch('close-modal', 'transfer-ammo-review')">{{ __('Listo') }}</button>
            </span>
        </div>
    </x-modal>

    <x-modal name="transfer-confirm" maxWidth="md" variant="pf" focusable>
        <div class="pf-modal__header">
            <h3 class="pf-modal__title">{{ __('Confirmar envío') }}</h3>
        </div>
        <div class="pf-modal__body">
            <p id="transfer-confirm-text"></p>
        </div>
        <div class="pf-modal__footer">
            <span></span>
            <span class="pf-modal__actions">
                <button type="button" id="transfer-confirm-cancel" class="pf-btn">{{ __('Volver') }}</button>
                <button type="button" id="transfer-confirm-ok" class="pf-btn pf-btn--primary">{{ __('Enviar') }}</button>
            </span>
        </div>
    </x-modal>
@endif
