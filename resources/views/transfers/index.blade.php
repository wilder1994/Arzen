<x-app-layout>
    <x-slot name="header">
        <div class="sj-section-header">
            <div class="sj-section-header__main">
                <h2 class="sj-section-header__title">{{ __('Transferencias') }}</h2>
            </div>

            <div class="sj-section-header__actions">
                <a href="{{ $backUrl }}" class="sj-ui-btn sj-ui-btn--ghost">
                    {{ $backLabel }}
                </a>
                <button type="button" class="sj-ui-btn sj-ui-btn--ghost"
                    x-data
                    x-on:click.prevent="$dispatch('open-modal', 'transfer-history')">
                    {{ __('Historial') }}
                </button>
                @if ($canManageTransfers)
                    <button type="button" class="sj-ui-btn sj-ui-btn--primary"
                        x-data
                        x-on:click.prevent="$dispatch('open-modal', 'bulk-transfer')">
                        {{ __('Enviar') }}
                    </button>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="sj-page-shell sj-page-shell--wide space-y-6">
            @if (session('status'))
                <div class="rounded bg-green-50 p-3 text-sm text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('transfer_flash_error'))
                <div class="rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
                    {{ session('transfer_flash_error') }}
                </div>
            @endif

            @if (session('reopen_accept_transfer') && $errors->any())
                <div id="sj-accept-transfer-alert"
                    class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-900"
                    role="alert">
                    <p class="font-medium text-red-950">{{ __('No se pudo completar la aceptación') }}</p>
                    <ul class="mt-2 list-disc space-y-1 ps-5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($canManageTransfers)
                            <button type="button" id="sj-reopen-accept-modal"
                                class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm">
                                {{ __('Volver a seleccionar') }}
                            </button>
                        @endif
                        <button type="button" id="sj-dismiss-accept-alert"
                            class="sj-ui-btn sj-ui-btn--ghost sj-ui-btn--danger sj-ui-btn--sm">
                            {{ __('Cerrar aviso') }}
                        </button>
                    </div>
                </div>
            @endif

            <div class="sj-ui-card overflow-hidden">
                <div class="sj-ui-card__body p-6">
                    <form method="GET" action="{{ route('transfers.index') }}" class="sj-ui-filter-bar">
                        @if ($returnQuery !== '')
                            <input type="hidden" name="return" value="{{ $returnQuery }}">
                        @endif
                        <div class="sj-ui-filter-bar__fields">
                            <div class="sj-ui-field min-w-0 flex-1">
                                <label for="transfers-filter-q" class="sj-ui-field__label">{{ __('Buscar') }}</label>
                                <input id="transfers-filter-q" type="text" name="q" value="{{ $search }}" class="sj-ui-field__control" placeholder="{{ __('Código o cliente') }}">
                            </div>
                            <div class="sj-ui-field w-44 shrink-0">
                                <label for="transfers-filter-status" class="sj-ui-field__label">{{ __('Estado') }}</label>
                                <select id="transfers-filter-status" name="status" class="sj-ui-field__control">
                                    <option value="pending" @selected($status === 'pending')>{{ __('Pendiente') }}</option>
                                    <option value="accepted" @selected($status === 'accepted')>{{ __('Aceptada') }}</option>
                                    <option value="rejected" @selected($status === 'rejected')>{{ __('Rechazada') }}</option>
                                    <option value="cancelled" @selected($status === 'cancelled')>{{ __('Cancelada') }}</option>
                                </select>
                            </div>
                            <div class="sj-ui-filter-bar__actions">
                                <a href="{{ route('transfers.index') }}" class="sj-ui-btn sj-ui-btn--ghost">{{ __('Limpiar') }}</a>
                                <button type="submit" class="sj-ui-btn sj-ui-btn--primary">{{ __('Filtrar') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @php
                $statusLabels = [
                    'pending' => __('Pendientes'),
                    'accepted' => __('Aceptadas'),
                    'rejected' => __('Rechazadas'),
                    'cancelled' => __('Canceladas'),
                ];
                $statusLabel = $statusLabels[$status] ?? __('Pendientes');
            @endphp

            <div class="sj-ui-card overflow-hidden">
                <div class="sj-ui-card__body p-6">
                    <h3 class="sj-type-section text-slate-900">
                        {{ $status === 'pending' ? __('Pendientes por aceptar') : __('Transferencias') . ' — ' . $statusLabel }}
                    </h3>
                    <div class="sj-table-wrap overflow-x-auto mt-3">
                    <table class="sj-table sj-table--align-left min-w-full text-sm">
                        <thead>
                            @php
                                $authUser = auth()->user();
                            @endphp
                            <tr>
                                <th>{{ __('Arma') }} ({{ __('Serie') }})</th>
                                <th>{{ __('Munición') }}</th>
                                <th>{{ __('Proveedores') }}</th>
                                <th>{{ __('Cliente origen') }}</th>
                                <th>{{ __('Remitente') }}</th>
                                <th>{{ __('Destinatario') }}</th>
                                <th>{{ __('Cliente destino') }}</th>
                                <th>{{ __('Acciones') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transfers as $transfer)
                                @php
                                    $isRowReceiver = $transfer->to_user_id === $authUser->id;
                                    $isRowSender = $transfer->requested_by === $authUser->id;
                                    $isMaintenanceRow = $transfer->isForMaintenance();
                                    $canAcceptMaintenance = $isMaintenanceRow && app(\App\Services\WeaponCustodyService::class)->canAcceptMaintenanceTransfer($authUser, $transfer);
                                    $canAcceptRow = $canManageTransfers && $status === \App\Models\WeaponTransfer::STATUS_PENDING && (
                                        $canAcceptMaintenance || ((! $isMaintenanceRow) && ($authUser->isAdmin() || $isRowReceiver))
                                    );
                                    $canCancelRow = $status === \App\Models\WeaponTransfer::STATUS_PENDING && ($authUser->isAdmin() || $isRowSender || $isRowReceiver);
                                    $serie = $transfer->weapon?->serial_number ?? $transfer->weapon?->internal_code ?? ($transfer->weapon_id ? $transfer->weapon_id : __('Munición de caja'));
                                @endphp
                                <tr>
                                    <td class="px-3 py-2">
                                        @if ($transfer->weapon)
                                            <a href="{{ route('weapons.show', $transfer->weapon) }}" class="text-indigo-600 hover:text-indigo-900">
                                                {{ $serie }}
                                            </a>
                                            @if ($isMaintenanceRow)
                                                <div class="text-xs text-amber-800">{{ __('Para mantenimiento') }}</div>
                                            @endif
                                        @else
                                            {{ __('Munición de caja') }}
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        @if ($transfer->ammo_count !== null)
                                            {{ $transfer->ammo_count }}
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">
                                        @if ($transfer->provider_count !== null)
                                            {{ $transfer->provider_count }}
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">{{ $transfer->fromClient?->name ?? __('Sin destino') }}</td>
                                    <td class="px-3 py-2">{{ $transfer->requestedBy?->name ?? $transfer->fromUser?->name ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $transfer->toUser?->name ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        @if ($transfer->newClient)
                                            {{ $transfer->newClient->name }}
                                        @elseif ($transfer->status === \App\Models\WeaponTransfer::STATUS_PENDING)
                                            <span class="text-gray-500">{{ __('Pendiente de asignar') }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        @if ($canAcceptRow && $isMaintenanceRow)
                                            <form method="POST" action="{{ route('transfers.accept', $transfer) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm">
                                                    {{ __('Aceptar mantenimiento') }}
                                                </button>
                                            </form>
                                        @elseif ($canAcceptRow)
                                            <button type="button"
                                                class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm"
                                                data-transfer-id="{{ $transfer->id }}"
                                                data-transfer-action="{{ route('transfers.accept', $transfer) }}"
                                                data-transfer-code="{{ $serie }}"
                                                data-allowed-client-ids="{{ $transfer->toUser?->clients->pluck('id')->join(',') }}"
                                                x-data
                                                x-on:click.prevent="$dispatch('open-modal', 'accept-transfer')">
                                                {{ __('Aceptar') }}
                                            </button>
                                        @endif
                                        @if ($canAcceptRow)
                                            <form method="POST" action="{{ route('transfers.reject', $transfer) }}" class="inline" data-confirm="{{ __('¿Rechazar esta transferencia? La munición y los cargadores reservados vuelven al origen.') }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="sj-ui-btn sj-ui-btn--ghost sj-ui-btn--sm border-2">
                                                    {{ __('Rechazar') }}
                                                </button>
                                            </form>
                                        @endif
                                        @if ($canCancelRow)
                                            <button type="button"
                                                class="sj-ui-btn sj-ui-btn--ghost sj-ui-btn--sm border-2"
                                                data-cancel-action="{{ route('transfers.cancel', $transfer) }}"
                                                data-transfer-code="{{ $serie }}">
                                                {{ __('Cancelar') }}
                                            </button>
                                        @endif
                                        @if (! $canAcceptRow && ! $canCancelRow)
                                            <span class="text-gray-500">{{ __('Sin acciones') }}</span>
                                        @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-3 py-6 text-center text-gray-500">
                                        {{ __('No hay transferencias para este filtro.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-modal name="cancel-transfer" maxWidth="md" focusable>
        <div class="p-6 text-gray-900">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="sj-type-section text-gray-900">{{ __('Cancelar transferencia') }}</h3>
                    <p class="mt-2 text-sm text-gray-600 leading-relaxed">
                        {{ __('¿Cancelar esta transferencia pendiente?') }}
                    </p>
                    <p id="cancel-transfer-weapon" class="mt-3 text-sm font-medium text-gray-800"></p>
                </div>
                <button type="button" class="shrink-0 rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                    x-on:click="$dispatch('close-modal', 'cancel-transfer')"
                    aria-label="{{ __('Cerrar') }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <form id="cancel-transfer-form" method="POST" class="mt-6 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:justify-end sm:gap-3">
                @csrf
                @method('PATCH')
                <button type="button"
                    class="sj-ui-btn sj-ui-btn--ghost order-2 w-full sm:order-1 sm:w-auto"
                    x-on:click="$dispatch('close-modal', 'cancel-transfer')">
                    {{ __('Cerrar') }}
                </button>
                <button type="submit"
                    class="sj-ui-btn sj-ui-btn--ghost order-1 w-full ring-1 ring-amber-900/30 sm:order-2 sm:w-auto">
                    {{ __('Confirmar cancelación') }}
                </button>
            </form>
        </div>
    </x-modal>

    @php
        $histStatusLabels = [
            'pending' => __('Pendiente'),
            'accepted' => __('Aceptada'),
            'rejected' => __('Rechazada'),
            'cancelled' => __('Cancelada'),
        ];
    @endphp

    <x-modal name="transfer-history" maxWidth="7xl">
        <div class="max-h-[85vh] overflow-y-auto p-6 text-gray-900">
            <div class="flex items-center justify-between">
                <h3 class="sj-type-section">{{ __('Historial de transferencias') }}</h3>
                <button type="button" class="text-sm text-gray-500 hover:text-gray-700"
                    x-on:click="$dispatch('close-modal', 'transfer-history')">
                    {{ __('Cerrar') }}
                </button>
            </div>
            <p class="mt-1 text-xs text-gray-500">{{ __('Últimas transferencias en las que participa, todos los estados.') }}</p>

            @if ($historyTransfers->isEmpty())
                <p class="py-10 text-center text-gray-500">{{ __('Sin registros de historial.') }}</p>
            @else
                <div class="mt-4 overflow-x-auto sj-table-wrap">
                    <table class="sj-table sj-table--align-left min-w-full text-sm">
                        <thead>
                            <tr>
                                <th>{{ __('Fecha') }}</th>
                                <th>{{ __('Estado') }}</th>
                                <th>{{ __('Serie') }}</th>
                                <th>{{ __('Munición (marca · calibre · lote)') }}</th>
                                <th>{{ __('Cargadores') }}</th>
                                <th>{{ __('Origen (cliente / armerillo)') }}</th>
                                <th>{{ __('Responsable anterior') }}</th>
                                <th>{{ __('Solicitó') }}</th>
                                <th>{{ __('Destinatario') }}</th>
                                <th>{{ __('Destino (cliente / puesto)') }}</th>
                                <th>{{ __('Respondió') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($historyTransfers as $h)
                                <tr>
                                    <td class="whitespace-nowrap px-2 py-2">{{ $h->requested_at?->format('Y-m-d H:i') }}</td>
                                    <td class="px-2 py-2">{{ $histStatusLabels[$h->status] ?? $h->status }}</td>
                                    <td class="px-2 py-2">
                                        @if ($h->weapon)
                                            <a href="{{ route('weapons.show', $h->weapon) }}" class="text-indigo-600 hover:text-indigo-900">{{ $h->weapon->serial_number ?? $h->weapon->internal_code }}</a>
                                        @else
                                            {{ __('Munición de caja') }}
                                        @endif
                                    </td>
                                    <td class="px-2 py-2">
                                        @forelse ($h->ammunitions as $ammoRow)
                                            <div class="whitespace-nowrap">
                                                <strong>{{ $ammoRow->quantity }}</strong>
                                                {{ $ammoRow->brand?->name ?? '—' }} · {{ $ammoRow->caliber?->name ?? '—' }}@if ($ammoRow->lot !== '') · {{ $ammoRow->lot }}@endif
                                            </div>
                                        @empty
                                            {{ $h->ammo_count ?? '—' }}
                                        @endforelse
                                    </td>
                                    <td class="px-2 py-2">{{ $h->provider_count ?? '—' }}</td>
                                    <td class="px-2 py-2">
                                        <div>{{ $h->fromClient?->name ?? '—' }}</div>
                                        @php
                                            $originNames = $h->ammunitions->map(fn ($r) => $r->originPost?->name)
                                                ->push($h->providerOriginPost?->name)
                                                ->filter()->unique()->values();
                                        @endphp
                                        @if ($originNames->isNotEmpty())
                                            <div class="text-xs text-gray-500">{{ $originNames->implode(', ') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-2 py-2">{{ $h->fromUser?->name ?? '—' }}</td>
                                    <td class="px-2 py-2">{{ $h->requestedBy?->name ?? '—' }}</td>
                                    <td class="px-2 py-2">{{ $h->toUser?->name ?? '—' }}</td>
                                    <td class="px-2 py-2">
                                        @if ($h->newClient)
                                            <div>{{ $h->newClient->name }}</div>
                                            @if ($h->destinationPost || $h->destinationWorker)
                                                <div class="text-xs text-gray-500">{{ $h->destinationPost?->name ?? $h->destinationWorker?->name }}</div>
                                            @endif
                                        @elseif ($h->status === \App\Models\WeaponTransfer::STATUS_PENDING)
                                            <span class="text-gray-500">{{ __('Pendiente de asignar') }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-2">
                                        @if ($h->answeredBy)
                                            <div>{{ $h->answeredBy->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $h->answered_at?->format('Y-m-d H:i') }}</div>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </x-modal>

    @if ($canManageTransfers)
    <x-modal name="bulk-transfer" maxWidth="2xl">
        <div class="p-6 text-gray-900">
            <div class="flex items-center justify-between">
                <h3 class="sj-type-section">{{ __('Transferir armas') }}</h3>
                <button type="button" class="text-sm text-gray-500 hover:text-gray-700"
                    x-on:click="$dispatch('close-modal', 'bulk-transfer')">
                    {{ __('Cerrar') }}
                </button>
            </div>

            <form method="POST" action="{{ route('transfers.bulk') }}" id="bulk-transfer-form" class="mt-4 space-y-5">
                @csrf
                <input type="hidden" name="return" value="{{ $returnQuery }}">
                <input type="hidden" name="ammo_explicit" id="ammo-explicit" value="0">
                <input type="hidden" name="providers_explicit" id="providers-explicit" value="0">
                <div id="transfer-payload"></div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="text-sm text-gray-700">
                        {{ __('Seleccione las armas que desea transferir.') }}
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-xs text-gray-500">
                            {{ __('Seleccionadas:') }} <span id="selected-count">0</span>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-gray-600">
                            <input id="select-all" type="checkbox" class="rounded border-gray-300">
                            {{ __('Seleccionar todas') }}
                        </label>
                    </div>
                </div>

                <div>
                    <input id="weapons-filter" type="search" class="sj-ui-field__control w-full"
                        placeholder="{{ __('Filtrar armas...') }}">
                </div>

                <div class="sj-table-wrap max-h-72 overflow-auto">
                    <table class="sj-table sj-table--align-left sj-table--sticky-head min-w-full text-sm">
                        <thead>
                            <tr>
                                <th>{{ __('Seleccionar') }}</th>
                                <th>{{ __('Código interno') }}</th>
                                <th>{{ __('Cliente') }}</th>
                                <th>{{ __('Responsable') }}</th>
                                <th>{{ __('Serie') }}</th>
                                <th>{{ __('Tipo') }}</th>
                            </tr>
                        </thead>
                        <tbody id="weapons-list">
                            @forelse ($weapons as $weapon)
                                <tr data-search="{{ strtolower(($weapon->internal_code ?? '') . ' ' . ($weapon->serial_number ?? '') . ' ' . ($weapon->weapon_type ?? '') . ' ' . ($weapon->activeClientAssignment?->client?->name ?? '') . ' ' . ($weapon->activeClientAssignment?->responsible?->name ?? '')) }}"
                                    data-responsible-id="{{ $weapon->activeClientAssignment?->responsible_user_id }}">
                                    <td class="px-3 py-2">
                                        <input type="checkbox" name="weapon_ids[]" value="{{ $weapon->id }}" @checked(in_array((string) $weapon->id, old('weapon_ids', []), true)) class="weapon-checkbox rounded border-gray-300">
                                    </td>
                                    <td class="px-3 py-2">{{ $weapon->internal_code }}</td>
                                    <td class="px-3 py-2">{{ $weapon->activeClientAssignment?->client?->name ?? __('Sin destino') }}</td>
                                    <td class="px-3 py-2">
                                        {{ $weapon->activeClientAssignment?->responsible?->name ?? '-' }}
                                        <span class="ml-1 text-xs text-red-500 hidden" data-disabled-hint>
                                            {{ __('Ya pertenece al destinatario') }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2">{{ $weapon->serial_number }}</td>
                                    <td class="px-3 py-2">{{ $weapon->weapon_type }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-3 py-6 text-center text-gray-500">
                                        {{ __('No hay armas disponibles para transferir.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <x-input-error :messages="$errors->get('weapon_ids')" class="mt-2" />

                <div class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-1">
                            <label class="block text-sm font-medium text-gray-700">{{ __('Destinatario') }}</label>
                            <select name="to_user_id" id="bulk-to-user" class="sj-ui-field__control mt-1 block w-full" required>
                                <option value="">{{ __('Seleccione') }}</option>
                                @foreach ($transferRecipients as $recipient)
                                    <option value="{{ $recipient->id }}"
                                        @selected(old('to_user_id') == $recipient->id)>
                                        {{ $recipient->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ __('El cliente y el puesto (o trabajador) de destino los asigna quien acepta la transferencia.') }}
                            </p>
                            <x-input-error :messages="$errors->get('to_user_id')" class="mt-2" />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">{{ __('Fecha y hora') }}</label>
                            <div class="mt-1 rounded-md border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                                {{ now()->format('Y-m-d H:i') }}
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3 rounded-md p-3" style="border: 0.5px solid var(--sj-ui-surface-border)">
                        <p class="sj-ui-field__label">{{ __('Munición y proveedores') }}</p>
                        <p class="text-xs text-gray-600">{{ __('Si no activa las opciones, el arma se envía sola. Quien acepta asigna el destino.') }}</p>
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="flex items-center gap-2 text-sm text-gray-800">
                                <input type="checkbox" name="send_ammo" id="transfer-send-ammo" value="1" class="rounded border-gray-300" @checked(old('send_ammo'))>
                                {{ __('Incluir munición') }}
                            </label>
                            <label class="flex items-center gap-2 text-sm text-gray-800">
                                <input type="checkbox" name="send_provider" id="transfer-send-provider" value="1" class="rounded border-gray-300" @checked(old('send_provider'))>
                                {{ __('Incluir proveedores') }}
                            </label>
                            <button type="button" id="transfer-review-open" class="sj-ui-btn sj-ui-btn--ghost sj-ui-btn--sm" disabled>
                                {{ __('Revisar munición') }}
                            </button>
                        </div>
                        <p id="transfer-ammo-summary" class="text-xs text-gray-600"></p>
                        <x-input-error :messages="$errors->get('ammo_lines')" class="mt-1" />
                        <x-input-error :messages="$errors->get('providers')" class="mt-1" />
                        <x-input-error :messages="$errors->get('stock_lines')" class="mt-1" />
                    </div>

                    @if ($transferCatalog['stocks'] !== [])
                        <div class="space-y-2 rounded-md p-3" style="border: 0.5px solid var(--sj-ui-surface-border)">
                            <p class="sj-ui-field__label">{{ __('Munición en caja') }}</p>
                            <div id="transfer-stock-list" class="max-h-40 space-y-2 overflow-auto">
                                @foreach ($transferCatalog['stocks'] as $stock)
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" class="stock-checkbox rounded border-gray-300" data-stock-id="{{ $stock['id'] }}">
                                        <span class="min-w-0 flex-1 truncate">{{ $stock['brand'] }} {{ $stock['caliber'] }} {{ $stock['lot'] }} · {{ $stock['post'] }}</span>
                                        <input type="number" class="stock-qty sj-ui-field__control w-20" data-stock-id="{{ $stock['id'] }}" min="1" max="{{ $stock['quantity'] }}" value="{{ $stock['quantity'] }}" data-full="{{ $stock['quantity'] }}" data-brand="{{ $stock['brand'] }}" data-caliber="{{ $stock['caliber'] }}" data-post="{{ $stock['post'] }}" disabled>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (($transferCatalog['provider_stocks'] ?? []) !== [])
                        <div class="space-y-2 rounded-md p-3" style="border: 0.5px solid var(--sj-ui-surface-border)">
                            <p class="sj-ui-field__label">{{ __('Proveedores en caja') }}</p>
                            <div id="transfer-provider-stock-list" class="max-h-40 space-y-2 overflow-auto">
                                @foreach ($transferCatalog['provider_stocks'] as $stock)
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" class="provider-stock-checkbox rounded border-gray-300" data-post-id="{{ $stock['post_id'] }}">
                                        <span class="min-w-0 flex-1 truncate">{{ $stock['post'] }}</span>
                                        <input type="number" class="provider-stock-qty sj-ui-field__control w-20" data-post-id="{{ $stock['post_id'] }}" min="1" max="{{ $stock['quantity'] }}" value="{{ $stock['quantity'] }}" data-full="{{ $stock['quantity'] }}" data-post="{{ $stock['post'] }}" disabled>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('provider_stocks')" class="mt-1" />
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700">{{ __('Observaciones') }}</label>
                        <textarea name="note" rows="2" spellcheck="true" class="sj-ui-field__control mt-1 block w-full">{{ old('note') }}</textarea>
                        <x-input-error :messages="$errors->get('note')" class="mt-2" />
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" class="text-sm text-gray-600 hover:text-gray-900"
                        x-on:click="$dispatch('close-modal', 'bulk-transfer')">
                        {{ __('Cancelar') }}
                    </button>
                    <button type="submit" class="sj-ui-btn sj-ui-btn--primary">
                        {{ __('Transferir') }}
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

    <x-modal name="accept-transfer" maxWidth="2xl">
        <div class="p-6 text-gray-900">
            <div class="flex items-center justify-between">
                <h3 class="sj-type-section">{{ __('Asignar destino operativo') }}</h3>
                <button type="button" class="text-sm text-gray-500 hover:text-gray-700"
                    x-on:click="$dispatch('close-modal', 'accept-transfer')">
                    {{ __('Cerrar') }}
                </button>
            </div>
            <p id="accept-transfer-code" class="mt-1 text-sm text-gray-600"></p>

            <form method="POST" id="accept-transfer-form" class="mt-4 space-y-5">
                @csrf
                @method('PATCH')
                <input type="hidden" name="return" value="{{ $returnQuery }}">

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="text-sm text-gray-600">{{ __('Cliente') }}</label>
                        <select name="client_id" id="accept-client" class="sj-ui-field__control mt-1 block w-full" required>
                            <option value="">{{ __('Seleccione') }}</option>
                            @foreach ($acceptClients as $client)
                                <option value="{{ $client->id }}">{{ $client->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('client_id')" class="mt-2" />
                    </div>

                    <div>
                        <label class="text-sm text-gray-600">{{ __('Puesto (opcional)') }}</label>
                        <select name="post_id" id="accept-post" class="sj-ui-field__control mt-1 block w-full">
                            <option value="">{{ __('Seleccione') }}</option>
                            @foreach ($acceptPosts as $post)
                                <option value="{{ $post->id }}" data-client-id="{{ $post->client_id }}" data-custody-role="{{ $post->custody_role }}">{{ $post->name }}@if ($post->custody_role === \App\Support\PostCustodyRole::ARMERILLO) ({{ __('Caja') }})@endif</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('post_id')" class="mt-2" />
                    </div>

                    <div>
                        <label class="text-sm text-gray-600">{{ __('Trabajador (opcional)') }}</label>
                        <select name="worker_id" id="accept-worker" class="sj-ui-field__control mt-1 block w-full">
                            <option value="">{{ __('Seleccione') }}</option>
                            @foreach ($acceptWorkers as $worker)
                                <option value="{{ $worker->id }}" data-client-id="{{ $worker->client_id }}">{{ $worker->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('worker_id')" class="mt-2" />
                    </div>

                    <div class="md:col-span-3">
                        <p id="accept-ammo-hint" class="text-xs text-gray-500">
                            {{ __('Puede elegir solo puesto, solo trabajador, o ambos. Si el puesto es un armerillo, la munición entra en esa caja. Si no, queda con el arma.') }}
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" class="text-sm text-gray-600 hover:text-gray-900"
                        x-on:click="$dispatch('close-modal', 'accept-transfer')">
                        {{ __('Cancelar') }}
                    </button>
                    <button type="submit" class="sj-ui-btn sj-ui-btn--primary">
                        {{ __('Aceptar transferencia') }}
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

    <x-modal name="transfer-ammo-review" maxWidth="2xl">
        <div class="p-6 text-gray-900">
            <div class="flex items-center justify-between">
                <h3 class="sj-type-section">{{ __('Revisar munición') }}</h3>
                <button type="button" class="text-sm text-gray-500 hover:text-gray-700" x-on:click="$dispatch('close-modal', 'transfer-ammo-review')">{{ __('Cerrar') }}</button>
            </div>
            <div id="transfer-review-body" class="mt-4 max-h-80 space-y-3 overflow-auto"></div>
            <p id="transfer-review-remainder" class="mt-3 text-sm text-gray-700"></p>
            <div class="mt-4 flex justify-end">
                <button type="button" class="sj-ui-btn sj-ui-btn--primary" x-on:click="$dispatch('close-modal', 'transfer-ammo-review')">{{ __('Listo') }}</button>
            </div>
        </div>
    </x-modal>

    <x-modal name="transfer-confirm" maxWidth="md" focusable>
        <div class="p-6 text-gray-900">
            <h3 class="sj-type-section">{{ __('Confirmar envío') }}</h3>
            <p id="transfer-confirm-text" class="mt-3 text-sm text-gray-700"></p>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" id="transfer-confirm-cancel" class="sj-ui-btn sj-ui-btn--ghost">{{ __('Volver') }}</button>
                <button type="button" id="transfer-confirm-ok" class="sj-ui-btn sj-ui-btn--primary">{{ __('Enviar') }}</button>
            </div>
        </div>
    </x-modal>
    @endif

<script>
    (() => {
        const form = document.getElementById('cancel-transfer-form');
        const weaponEl = document.getElementById('cancel-transfer-weapon');
        const weaponLabel = @json(__('Arma'));
        document.querySelectorAll('[data-cancel-action]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (! form) {
                    return;
                }
                form.action = btn.dataset.cancelAction || '';
                if (weaponEl) {
                    const code = btn.dataset.transferCode || '';
                    weaponEl.textContent = code ? `${weaponLabel}: ${code}` : '';
                }
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'cancel-transfer' }));
            });
        });
    })();
</script>

@if ($canManageTransfers)
<script>
    (() => {
        const reopenAcceptTransfer = @json(session('reopen_accept_transfer'));
        const oldAcceptTransfer = {
            client_id: @json(old('client_id')),
            post_id: @json(old('post_id')),
            worker_id: @json(old('worker_id')),
        };

        @if ($errors->has('weapon_ids') || $errors->has('to_user_id') || $errors->has('note') || $errors->has('ammo_lines') || $errors->has('providers') || $errors->has('stock_lines') || $errors->has('provider_stocks'))
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'bulk-transfer' }));
        @endif

        const selectAll = document.getElementById('select-all');
        const list = document.getElementById('weapons-list');
        const count = document.getElementById('selected-count');
        const filter = document.getElementById('weapons-filter');
        const recipientSelect = document.getElementById('bulk-to-user');

        if (list && count) {
        const updateCount = () => {
            const selected = list.querySelectorAll('.weapon-checkbox:checked').length;
            count.textContent = selected;
        };

        if (selectAll) {
            selectAll.addEventListener('change', () => {
                list.querySelectorAll('.weapon-checkbox').forEach((checkbox) => {
                    if (checkbox.disabled) {
                        return;
                    }
                    checkbox.checked = selectAll.checked;
                });
                validateSelectedAgainstRecipient();
            });
        }

        if (filter) {
            filter.addEventListener('input', () => {
                const term = filter.value.trim().toLowerCase();
                list.querySelectorAll('tr').forEach((row) => {
                    const haystack = row.dataset.search || '';
                    row.style.display = haystack.includes(term) ? '' : 'none';
                });
            });
        }

        const validateSelectedAgainstRecipient = () => {
            if (!recipientSelect) return;
            const recipientId = recipientSelect.value;
            list.querySelectorAll('tr').forEach((row) => {
                const responsibleId = row.dataset.responsibleId || '';
                const checkbox = row.querySelector('.weapon-checkbox');
                const hint = row.querySelector('[data-disabled-hint]');
                const isSelected = checkbox && checkbox.checked;
                const conflict = recipientId && responsibleId === recipientId && isSelected;

                if (conflict && checkbox) {
                    checkbox.checked = false;
                }

                if (hint) {
                    hint.classList.toggle('hidden', !conflict);
                }
            });
            updateCount();
        };

        if (recipientSelect) {
            recipientSelect.addEventListener('change', validateSelectedAgainstRecipient);
        }

        list.addEventListener('change', (event) => {
            if (event.target.classList.contains('weapon-checkbox')) {
                validateSelectedAgainstRecipient();
            }
        });

        updateCount();
        }

        const catalog = @json($transferCatalog);
        const sendAmmo = document.getElementById('transfer-send-ammo');
        const sendProv = document.getElementById('transfer-send-provider');
        const reviewOpen = document.getElementById('transfer-review-open');
        const reviewBody = document.getElementById('transfer-review-body');
        const reviewRemainder = document.getElementById('transfer-review-remainder');
        const summary = document.getElementById('transfer-ammo-summary');
        const bulkForm = document.getElementById('bulk-transfer-form');
        const payload = document.getElementById('transfer-payload');
        const confirmText = document.getElementById('transfer-confirm-text');
        const confirmOk = document.getElementById('transfer-confirm-ok');
        const confirmCancel = document.getElementById('transfer-confirm-cancel');
        const ammoExplicit = document.getElementById('ammo-explicit');
        const providersExplicit = document.getElementById('providers-explicit');
        const stockList = document.getElementById('transfer-stock-list');
        const providerStockList = document.getElementById('transfer-provider-stock-list');
        let reviewReady = false;

        const selectedIds = () => [...list.querySelectorAll('.weapon-checkbox:checked')].map((box) => Number(box.value));

        const weaponCatalog = (id) => catalog.weapons.find((row) => Number(row.id) === Number(id));

        const syncReviewButton = () => {
            if (!reviewOpen) return;
            reviewOpen.disabled = !((sendAmmo && sendAmmo.checked) || (sendProv && sendProv.checked));
        };

        const lineQty = (lineId, fallback) => {
            const input = reviewBody?.querySelector(`[data-line-id="${lineId}"]`);
            if (!input) return fallback;
            return Math.max(0, Number(input.value) || 0);
        };

        const providerQty = (weaponId, fallback) => {
            const input = reviewBody?.querySelector(`[data-provider-weapon="${weaponId}"]`);
            if (!input) return fallback;
            return Math.max(0, Number(input.value) || 0);
        };

        const remainderText = () => {
            const bits = [];
            if (sendAmmo?.checked) {
                selectedIds().forEach((id) => {
                    const weapon = weaponCatalog(id);
                    if (!weapon) return;
                    weapon.lines.forEach((line) => {
                        const sent = lineQty(line.id, line.quantity);
                        const left = line.quantity - sent;
                        if (left > 0) bits.push(`${left} ${line.brand} ${line.caliber}`.trim() + (line.post ? ` (${line.post})` : ''));
                    });
                });
            }
            if (sendProv?.checked) {
                selectedIds().forEach((id) => {
                    const weapon = weaponCatalog(id);
                    if (!weapon || weapon.providers < 1) return;
                    const sent = providerQty(id, weapon.providers);
                    const left = weapon.providers - sent;
                    if (left > 0) bits.push(`${left} proveedores`);
                });
            }
            stockList?.querySelectorAll('.stock-checkbox:checked').forEach((box) => {
                const qty = stockList.querySelector(`.stock-qty[data-stock-id="${box.dataset.stockId}"]`);
                if (!qty) return;
                const left = Number(qty.dataset.full) - Number(qty.value || 0);
                if (left > 0) bits.push(`${left} ${qty.dataset.brand || ''} ${qty.dataset.caliber || ''} (${qty.dataset.post || ''})`.trim());
            });
            providerStockList?.querySelectorAll('.provider-stock-checkbox:checked').forEach((box) => {
                const qty = providerStockList.querySelector(`.provider-stock-qty[data-post-id="${box.dataset.postId}"]`);
                if (!qty) return;
                const left = Number(qty.dataset.full) - Number(qty.value || 0);
                if (left > 0) bits.push(`${left} proveedores (${qty.dataset.post || ''})`);
            });
            if (bits.length === 0) return '';
            return `Quedan en la caja de origen: ${bits.join(', ')}.`;
        };

        const refreshSummary = () => {
            if (!summary) return;
            const totals = {};
            let providers = 0;
            if (sendAmmo?.checked) {
                selectedIds().forEach((id) => {
                    const weapon = weaponCatalog(id);
                    weapon?.lines.forEach((line) => {
                        const sent = lineQty(line.id, line.quantity);
                        const key = `${line.brand} ${line.caliber}`.trim();
                        totals[key] = (totals[key] || 0) + sent;
                    });
                });
            }
            if (sendProv?.checked) {
                selectedIds().forEach((id) => {
                    const weapon = weaponCatalog(id);
                    if (weapon) providers += providerQty(id, weapon.providers);
                });
            }
            stockList?.querySelectorAll('.stock-checkbox:checked').forEach((box) => {
                const qty = stockList.querySelector(`.stock-qty[data-stock-id="${box.dataset.stockId}"]`);
                if (!qty) return;
                const key = `${qty.dataset.brand || ''} ${qty.dataset.caliber || ''}`.trim();
                if (key) totals[key] = (totals[key] || 0) + Number(qty.value || 0);
            });
            providerStockList?.querySelectorAll('.provider-stock-checkbox:checked').forEach((box) => {
                const qty = providerStockList.querySelector(`.provider-stock-qty[data-post-id="${box.dataset.postId}"]`);
                if (!qty) return;
                providers += Number(qty.value || 0);
            });
            const ammoText = Object.entries(totals).map(([name, qty]) => `${qty} ${name}`).join(', ');
            const parts = [];
            if (ammoText) parts.push(ammoText);
            if (providers) parts.push(`${providers} proveedores`);
            const rest = remainderText();
            summary.textContent = [parts.join(' · '), rest].filter(Boolean).join(' ');
            if (reviewRemainder) reviewRemainder.textContent = rest;
        };

        const buildReview = () => {
            if (!reviewBody) return;
            const keptLines = {};
            const keptProviders = {};
            reviewBody.querySelectorAll('[data-line-id]').forEach((input) => {
                keptLines[input.dataset.lineId] = input.value;
            });
            reviewBody.querySelectorAll('[data-provider-weapon]').forEach((input) => {
                keptProviders[input.dataset.providerWeapon] = input.value;
            });
            reviewBody.innerHTML = '';
            selectedIds().forEach((id) => {
                const weapon = weaponCatalog(id);
                if (!weapon) return;
                const block = document.createElement('div');
                block.className = 'space-y-2 rounded-md p-2';
                block.style.border = '0.5px solid var(--sj-ui-surface-border)';
                const title = document.createElement('p');
                title.className = 'text-sm font-medium';
                title.textContent = weapon.serial;
                block.appendChild(title);
                if (sendAmmo?.checked) {
                    weapon.lines.forEach((line) => {
                        const row = document.createElement('label');
                        row.className = 'flex items-center gap-2 text-sm';
                        const sent = keptLines[String(line.id)] !== undefined ? Number(keptLines[String(line.id)]) : line.quantity;
                        row.innerHTML = `<span class="min-w-0 flex-1 truncate">${line.brand} ${line.caliber} ${line.lot} · ${line.post}</span>`;
                        const input = document.createElement('input');
                        input.type = 'number';
                        input.min = '0';
                        input.max = String(line.quantity);
                        input.value = String(Math.min(sent, line.quantity));
                        input.dataset.lineId = String(line.id);
                        input.dataset.full = String(line.quantity);
                        input.className = 'sj-ui-field__control w-20';
                        input.addEventListener('input', refreshSummary);
                        row.appendChild(input);
                        block.appendChild(row);
                    });
                }
                if (sendProv?.checked && weapon.providers > 0) {
                    const row = document.createElement('label');
                    row.className = 'flex items-center gap-2 text-sm';
                    row.innerHTML = '<span class="min-w-0 flex-1">Proveedores</span>';
                    const input = document.createElement('input');
                    input.type = 'number';
                    input.min = '0';
                    input.max = String(weapon.providers);
                    input.value = String(keptProviders[id] !== undefined ? Number(keptProviders[id]) : weapon.providers);
                    input.dataset.providerWeapon = String(id);
                    input.className = 'sj-ui-field__control w-20';
                    input.addEventListener('input', refreshSummary);
                    row.appendChild(input);
                    block.appendChild(row);
                }
                reviewBody.appendChild(block);
            });
            reviewReady = true;
            refreshSummary();
        };

        stockList?.addEventListener('change', (event) => {
            const box = event.target;
            if (!box.classList?.contains('stock-checkbox')) return;
            const qty = stockList.querySelector(`.stock-qty[data-stock-id="${box.dataset.stockId}"]`);
            if (qty) qty.disabled = !box.checked;
            refreshSummary();
        });
        providerStockList?.addEventListener('change', (event) => {
            const box = event.target;
            if (!box.classList?.contains('provider-stock-checkbox')) return;
            const qty = providerStockList.querySelector(`.provider-stock-qty[data-post-id="${box.dataset.postId}"]`);
            if (qty) qty.disabled = !box.checked;
            refreshSummary();
        });

        reviewOpen?.addEventListener('click', () => {
            buildReview();
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'transfer-ammo-review' }));
        });
        sendAmmo?.addEventListener('change', () => { syncReviewButton(); refreshSummary(); });
        sendProv?.addEventListener('change', () => { syncReviewButton(); refreshSummary(); });
        list?.addEventListener('change', refreshSummary);
        syncReviewButton();

        const writePayload = () => {
            if (!payload) return;
            payload.innerHTML = '';
            const add = (name, value) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                payload.appendChild(input);
            };
            if (sendAmmo?.checked) {
                if (ammoExplicit) ammoExplicit.value = '1';
                let index = 0;
                selectedIds().forEach((id) => {
                    const weapon = weaponCatalog(id);
                    weapon?.lines.forEach((line) => {
                        const quantity = lineQty(line.id, line.quantity);
                        if (quantity < 1) return;
                        add(`ammo_lines[${index}][line_id]`, String(line.id));
                        add(`ammo_lines[${index}][quantity]`, String(quantity));
                        index += 1;
                    });
                });
            }
            if (sendProv?.checked) {
                if (providersExplicit) providersExplicit.value = '1';
                selectedIds().forEach((id) => {
                    const weapon = weaponCatalog(id);
                    if (!weapon) return;
                    add(`providers[${id}]`, String(providerQty(id, weapon.providers)));
                });
            }
            let stockIndex = 0;
            stockList?.querySelectorAll('.stock-checkbox:checked').forEach((box) => {
                const qty = stockList.querySelector(`.stock-qty[data-stock-id="${box.dataset.stockId}"]`);
                const quantity = Number(qty?.value || 0);
                if (quantity < 1) return;
                add(`stock_lines[${stockIndex}][stock_id]`, box.dataset.stockId);
                add(`stock_lines[${stockIndex}][quantity]`, String(quantity));
                stockIndex += 1;
            });
            let providerStockIndex = 0;
            providerStockList?.querySelectorAll('.provider-stock-checkbox:checked').forEach((box) => {
                const qty = providerStockList.querySelector(`.provider-stock-qty[data-post-id="${box.dataset.postId}"]`);
                const quantity = Number(qty?.value || 0);
                if (quantity < 1) return;
                add(`provider_stocks[${providerStockIndex}][post_id]`, box.dataset.postId);
                add(`provider_stocks[${providerStockIndex}][quantity]`, String(quantity));
                providerStockIndex += 1;
            });
        };

        bulkForm?.addEventListener('submit', (event) => {
            if (bulkForm.dataset.confirmed === '1') return;
            event.preventDefault();
            refreshSummary();
            const rest = remainderText();
            const sent = summary?.textContent?.replace(rest, '').trim() || 'el arma sola';
            if (confirmText) {
                confirmText.textContent = rest
                    ? `Vas a enviar ${sent}. ${rest}`
                    : `Vas a enviar ${sent}. Quien acepta asigna el destino.`;
            }
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'transfer-confirm' }));
        });
        confirmCancel?.addEventListener('click', () => {
            window.dispatchEvent(new CustomEvent('close-modal', { detail: 'transfer-confirm' }));
        });
        confirmOk?.addEventListener('click', () => {
            writePayload();
            if (bulkForm) {
                bulkForm.dataset.confirmed = '1';
                bulkForm.requestSubmit ? bulkForm.requestSubmit() : bulkForm.submit();
            }
        });

        const acceptForm = document.getElementById('accept-transfer-form');
        const acceptCode = document.getElementById('accept-transfer-code');
        const acceptClient = document.getElementById('accept-client');
        const acceptPost = document.getElementById('accept-post');
        const acceptWorker = document.getElementById('accept-worker');

        const filterAcceptClientOptionsForRecipient = (allowedCsv) => {
            if (!acceptClient) {
                return;
            }
            const allowed = allowedCsv
                ? String(allowedCsv).split(',').map((id) => id.trim()).filter(Boolean)
                : [];
            acceptClient.querySelectorAll('option').forEach((option) => {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }
                if (allowed.length === 0) {
                    option.hidden = true;
                    return;
                }
                option.hidden = !allowed.includes(option.value);
            });
        };

        document.querySelectorAll('[data-transfer-action]').forEach((button) => {
            button.addEventListener('click', () => {
                if (acceptForm) {
                    acceptForm.action = button.dataset.transferAction || '';
                }
                if (acceptCode) {
                    const code = button.dataset.transferCode || '';
                    acceptCode.textContent = code ? `{{ __('Arma') }}: ${code}` : '';
                }
                filterAcceptClientOptionsForRecipient(button.dataset.allowedClientIds || '');
                if (acceptClient) {
                    acceptClient.value = '';
                }
                if (acceptPost) {
                    acceptPost.value = '';
                }
                if (acceptWorker) {
                    acceptWorker.value = '';
                }
                filterDependentOptions(acceptPost, '');
                filterDependentOptions(acceptWorker, '');
            });
        });

        const filterDependentOptions = (selectEl, clientId) => {
            if (!selectEl) {
                return;
            }
            const cid = clientId ? String(clientId) : '';
            selectEl.querySelectorAll('option').forEach((option) => {
                if (!option.value) {
                    option.hidden = false;

                    return;
                }
                if (!cid) {
                    option.hidden = true;

                    return;
                }
                const optionClient = option.dataset.clientId ? String(option.dataset.clientId) : '';
                option.hidden = optionClient !== cid;
            });
        };

        if (acceptClient) {
            acceptClient.addEventListener('change', () => {
                const clientId = acceptClient.value;
                if (!clientId) {
                    if (acceptPost) {
                        acceptPost.value = '';
                    }
                    if (acceptWorker) {
                        acceptWorker.value = '';
                    }
                }
                filterDependentOptions(acceptPost, clientId);
                filterDependentOptions(acceptWorker, clientId);
            });
        }

        const applyReopenAcceptTransfer = () => {
            if (!reopenAcceptTransfer || !acceptForm) {
                return;
            }
            acceptForm.action = reopenAcceptTransfer.action || '';
            if (acceptCode) {
                const code = reopenAcceptTransfer.weapon_code || '';
                acceptCode.textContent = code ? `{{ __('Arma') }}: ${code}` : '';
            }
            filterAcceptClientOptionsForRecipient(reopenAcceptTransfer.allowed_client_ids || '');
            if (acceptClient) {
                acceptClient.value = oldAcceptTransfer.client_id ? String(oldAcceptTransfer.client_id) : '';
            }
            if (acceptPost) {
                acceptPost.value = oldAcceptTransfer.post_id ? String(oldAcceptTransfer.post_id) : '';
            }
            if (acceptWorker) {
                acceptWorker.value = oldAcceptTransfer.worker_id ? String(oldAcceptTransfer.worker_id) : '';
            }
            const clientId = acceptClient && acceptClient.value ? acceptClient.value : '';
            filterDependentOptions(acceptPost, clientId);
            filterDependentOptions(acceptWorker, clientId);
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'accept-transfer' }));
        };

        const reopenBtn = document.getElementById('sj-reopen-accept-modal');
        if (reopenBtn) {
            reopenBtn.addEventListener('click', () => {
                applyReopenAcceptTransfer();
                document.getElementById('sj-accept-transfer-alert')?.remove();
            });
        }

        filterDependentOptions(acceptPost, acceptClient && acceptClient.value ? acceptClient.value : '');
        filterDependentOptions(acceptWorker, acceptClient && acceptClient.value ? acceptClient.value : '');
    })();
</script>
@endif

@if (session('reopen_accept_transfer') && $errors->any())
<script>
    (() => {
        document.getElementById('sj-dismiss-accept-alert')?.addEventListener('click', () => {
            document.getElementById('sj-accept-transfer-alert')?.remove();
        });
    })();
</script>
@endif
</x-app-layout>
