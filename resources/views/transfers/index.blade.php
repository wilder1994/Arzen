@php
    $statusSegments = [
        \App\Models\WeaponTransfer::STATUS_PENDING => __('Pendientes'),
        \App\Models\WeaponTransfer::STATUS_ACCEPTED => __('Aceptadas'),
        \App\Models\WeaponTransfer::STATUS_REJECTED => __('Rechazadas'),
        \App\Models\WeaponTransfer::STATUS_CANCELLED => __('Canceladas'),
    ];
    $hasFilters = $search !== '' || $status !== \App\Models\WeaponTransfer::STATUS_PENDING;
    $acceptAlert = session('reopen_accept_transfer') && $errors->any();
    $reopenKeys = ['weapon_ids', 'to_user_id', 'note', 'ammo_lines', 'providers', 'stock_lines', 'provider_stocks'];
    $reopenBulk = collect($reopenKeys)->contains(fn (string $key) => $errors->has($key));
    $transferConfig = [
        'canManage' => $canManageTransfers,
        'catalog' => $transferCatalog,
        'reopenAccept' => session('reopen_accept_transfer'),
        'armerilloRole' => \App\Support\PostCustodyRole::ARMERILLO,
        'oldAccept' => [
            'client_id' => old('client_id'),
            'post_id' => old('post_id'),
            'worker_id' => old('worker_id'),
        ],
        'openBulk' => $reopenBulk,
        'i18n' => [
            'weapon' => __('Arma'),
            'providers' => __('proveedores'),
            'leftInOrigin' => __('Quedan en la caja de origen:'),
            'willSend' => __('Vas a enviar'),
            'weaponAlone' => __('el arma sola'),
            'acceptAssigns' => __('Quien acepta asigna el destino.'),
            'historyEmpty' => __('Sin registros de historial.'),
            'historyError' => __('No se pudo cargar el historial.'),
            'shown' => __('mostrando'),
            'of' => __('de'),
            'postOptional' => __('Puesto (opcional)'),
            'armerilloLabel' => __('Armerillo de destino (obligatorio)'),
            'postHint' => __('Puede elegir solo puesto, solo trabajador, o ambos. Si el puesto es un armerillo, la munición entra en esa caja. Si no, queda con el arma.'),
            'armerilloHint' => __('La munición y los proveedores de caja solo pueden guardarse en un armerillo del destinatario. Elija el armerillo del cliente.'),
        ],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Transferencias') }}</h2>
                <a href="{{ $backUrl }}" class="pf-head__back">&larr; {{ $backLabel }}</a>
            </div>

            <div class="pf-keystats" id="transfers-stats" data-live-region>
                @foreach ($statusSegments as $key => $label)
                    <span class="pf-keystats__item">
                        <span class="pf-keystats__value">{{ $statusCounts[$key] ?? 0 }}</span>
                        <span class="pf-keystats__label">{{ mb_strtolower($label) }}</span>
                    </span>
                @endforeach
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd tr">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif

                @if (session('transfer_flash_error'))
                    <div class="wd-flash wd-flash--warn" role="alert"><p>{{ session('transfer_flash_error') }}</p></div>
                @endif

                @if ($acceptAlert)
                    <div id="sj-accept-transfer-alert" class="wd-flash wd-flash--danger" role="alert">
                        <p class="wd-flash__title">{{ __('No se pudo completar la aceptación') }}</p>
                        @foreach ($errors->all() as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                        <p class="tr-inline">
                            @if ($canManageTransfers)
                                <button type="button" id="sj-reopen-accept-modal" class="pf-btn pf-btn--primary pf-btn--sm">{{ __('Volver a seleccionar') }}</button>
                            @endif
                            <button type="button" id="sj-dismiss-accept-alert" class="pf-btn pf-btn--sm">{{ __('Cerrar aviso') }}</button>
                        </p>
                    </div>
                @endif

                <form method="GET" action="{{ route('transfers.index') }}" class="pf-toolbar" id="transfers-filters">
                    @if ($returnQuery !== '')
                        <input type="hidden" name="return" value="{{ $returnQuery }}">
                    @endif
                    @if ($status !== \App\Models\WeaponTransfer::STATUS_PENDING)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif

                    <label class="pf-search">
                        <svg width="11" height="11" viewBox="0 0 11 11" aria-hidden="true">
                            <circle cx="4.7" cy="4.7" r="3.2" fill="none" stroke="currentColor"/>
                            <path d="m7.2 7.2 2.6 2.6" stroke="currentColor"/>
                        </svg>
                        <input id="transfers-filter-q" type="search" name="q" value="{{ $search }}" placeholder="{{ __('Código o cliente') }}" autocomplete="off">
                    </label>

                    <div class="pf-segmented" id="transfers-segments" role="group" aria-label="{{ __('Estado') }}" data-live-region>
                        @foreach ($statusSegments as $key => $label)
                            <a href="{{ request()->fullUrlWithQuery(['status' => $key === \App\Models\WeaponTransfer::STATUS_PENDING ? null : $key, 'page' => null]) }}" class="{{ $status === $key ? 'is-active' : '' }}">{{ $label }} <span>{{ $statusCounts[$key] ?? 0 }}</span></a>
                        @endforeach
                    </div>

                    @if ($hasFilters)
                        <a href="{{ route('transfers.index', array_filter(['return' => $returnQuery])) }}" class="pf-link">{{ __('Limpiar') }}</a>
                    @endif

                    <span class="pf-toolbar__spacer"></span>
                    <span class="pf-toolbar__meta">{{ trans_choice('{1} 1 transferencia|[0,*] :count transferencias', $transfers->total(), ['count' => $transfers->total()]) }}</span>
                    <button type="button" class="pf-btn" x-data x-on:click.prevent="$dispatch('open-modal', 'transfer-history')">{{ __('Historial') }}</button>
                    @if ($canManageTransfers)
                        <button type="button" class="pf-btn pf-btn--primary" x-data x-on:click.prevent="$dispatch('open-modal', 'bulk-transfer')">{{ __('Enviar') }}</button>
                    @endif
                </form>

                <div id="transfers-live" data-live-region>
                    @include('transfers.partials.list')
                </div>
            </section>
        </div>
    </div>

    @include('transfers.partials.modals')
    @include('transfers.partials.help')

    <script type="application/json" id="transfers-config">@json($transferConfig)</script>
</x-app-layout>
