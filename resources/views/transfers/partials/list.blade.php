@php
    $pendingList = $status === \App\Models\WeaponTransfer::STATUS_PENDING;
    $isAwaitingMe = fn ($transfer): bool => $transfer->to_user_id === auth()->id() && ($abilities[$transfer->id]['accept'] ?? false);
    $awaitingMe = $pendingList ? $transfers->filter($isAwaitingMe) : collect();
    $inProgress = $pendingList ? $transfers->reject($isAwaitingMe) : collect();
@endphp

<div class="pf-table">
    <div class="pf-row pf-row--head tr-row--transfers">
        <span>{{ __('Arma') }}</span>
        <span>{{ __('Carga') }}</span>
        <span>{{ __('Cliente origen') }}</span>
        <span>{{ __('Remitente → destinatario') }}</span>
        <span>{{ __('Cliente destino') }}</span>
        <span>{{ __('Estado') }}</span>
        <span class="pf-cell-r">{{ __('Acciones') }}</span>
    </div>

    @if ($transfers->isEmpty())
        <p class="pf-empty">{{ __('No hay transferencias para este filtro.') }}</p>
    @elseif ($pendingList)
        @if ($awaitingMe->isNotEmpty())
            <div class="tr-group">
                <strong>{{ __('Esperan tu respuesta') }}</strong>
                <span>{{ __('Debes aceptarlas o rechazarlas') }}</span>
            </div>
            @foreach ($awaitingMe as $transfer)
                @include('transfers.partials.row', ['transfer' => $transfer, 'ability' => $abilities[$transfer->id]])
            @endforeach
        @endif
        @if ($inProgress->isNotEmpty())
            <div class="tr-group">
                <strong>{{ __('En curso') }}</strong>
                <span>{{ __('Esperan la respuesta del destinatario; el remitente puede cancelarlas') }}</span>
            </div>
            @foreach ($inProgress as $transfer)
                @include('transfers.partials.row', ['transfer' => $transfer, 'ability' => $abilities[$transfer->id]])
            @endforeach
        @endif
    @else
        @foreach ($transfers as $transfer)
            @include('transfers.partials.row', ['transfer' => $transfer, 'ability' => $abilities[$transfer->id]])
        @endforeach
    @endif
</div>

@if ($transfers->hasPages())
    <div class="tr-pager">{{ $transfers->links() }}</div>
@endif
