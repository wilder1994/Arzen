@php
    $weapon = $transfer->weapon;
    $serie = $weapon?->serial_number ?? $weapon?->internal_code ?? ($transfer->weapon_id ?: __('Munición de caja'));
    $sender = $transfer->requestedBy ?? $transfer->fromUser;
    $receiver = $transfer->toUser;
    $me = auth()->id();
    $isPending = $transfer->status === \App\Models\WeaponTransfer::STATUS_PENDING;
    $needsArmerillo = $isPending && $transfer->requiresArmerilloDestination();
    $initials = fn (?string $name): string => $name ? mb_strtoupper(collect(preg_split('/\s+/', trim($name)))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('')) : '—';
@endphp

<div class="pf-row tr-row--transfers">
    <div class="tr-stack tr-c-weapon">
        @if ($weapon)
            <a href="{{ route('weapons.show', $weapon) }}">{{ $serie }}</a>
            <small>
                {{ collect([$weapon->weapon_type, $transfer->requested_at?->format('d/m/Y H:i')])->filter()->implode(' · ') }}
            </small>
        @else
            <strong>{{ __('Munición de caja') }}</strong>
            <small>{{ $transfer->requested_at?->format('d/m/Y H:i') }}</small>
        @endif
    </div>

    <div class="tr-tags tr-c-load">
        @if ($ability['maintenance'])
            <span class="pf-tag">{{ __('Mantenimiento') }}</span>
        @endif
        @if ($transfer->ammo_count !== null)
            <span class="pf-tag">{{ $transfer->ammo_count }} {{ __('mun.') }}</span>
        @endif
        @if ($transfer->provider_count !== null)
            <span class="pf-tag">{{ $transfer->provider_count }} {{ __('prov.') }}</span>
        @endif
        @if ($needsArmerillo)
            <span class="pf-tag" title="{{ __('Solo puede guardarse en un armerillo del destinatario') }}">{{ __('Requiere armerillo') }}</span>
        @endif
        @if (! $ability['maintenance'] && $transfer->ammo_count === null && $transfer->provider_count === null)
            <span class="pf-cell-muted tr-dash">—</span>
        @endif
    </div>

    <div class="pf-cell-trunc tr-c-origin" data-label="{{ __('Origen') }}">{{ $transfer->fromClient?->name ?? __('Sin destino') }}</div>

    <div class="tr-people tr-c-people">
        <span class="tr-person">
            <span class="pf-avatar">{{ $initials($sender?->name) }}</span>
            <span>{{ $sender?->name ?? '—' }}@if ($sender && $sender->id === $me) <em class="pf-cell-muted">({{ __('tú') }})</em>@endif</span>
        </span>
        <span class="tr-arrow" aria-hidden="true">→</span>
        <span class="tr-person">
            <span class="pf-avatar">{{ $initials($receiver?->name) }}</span>
            <span>{{ $receiver?->name ?? '—' }}@if ($receiver && $receiver->id === $me) <em class="pf-cell-muted">({{ __('tú') }})</em>@endif</span>
        </span>
    </div>

    <div class="pf-cell-trunc tr-c-dest" data-label="{{ __('Destino') }}">
        @if ($transfer->newClient)
            {{ $transfer->newClient->name }}
        @elseif ($isPending)
            <span class="pf-cell-muted">{{ __('Por asignar') }}</span>
        @else
            <span class="pf-cell-muted">—</span>
        @endif
    </div>

    <div class="tr-c-state">
        <span class="pf-state"><span class="pf-dot {{ $transfer->statusDotClass() }}"></span>{{ $transfer->statusLabel() }}</span>
    </div>

    <div class="tr-c-actions">
        <div class="tr-actions">
            @if ($ability['accept'] && $ability['maintenance'])
                <form method="POST" action="{{ route('transfers.accept', $transfer) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="pf-btn pf-btn--primary pf-btn--sm">{{ __('Aceptar mantenimiento') }}</button>
                </form>
            @elseif ($ability['accept'])
                <button type="button"
                    class="pf-btn pf-btn--primary pf-btn--sm"
                    data-transfer-action="{{ route('transfers.accept', $transfer) }}"
                    data-transfer-code="{{ $serie }}"
                    data-requires-armerillo="{{ $needsArmerillo ? '1' : '0' }}"
                    data-transfer-from="{{ $sender?->name }}"
                    data-transfer-to="{{ $receiver?->name }}"
                    data-transfer-load="{{ collect([
                        $transfer->ammo_count !== null ? $transfer->ammo_count.' '.__('mun.') : null,
                        $transfer->provider_count !== null ? $transfer->provider_count.' '.__('prov.') : null,
                    ])->filter()->implode(' · ') }}"
                    data-allowed-client-ids="{{ $receiver?->clients->pluck('id')->join(',') }}">
                    {{ __('Aceptar') }}
                </button>
            @endif
            @if ($ability['accept'])
                <form method="POST" action="{{ route('transfers.reject', $transfer) }}" data-confirm="{{ __('¿Rechazar esta transferencia? La munición y los cargadores reservados vuelven al origen.') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="pf-btn pf-btn--sm">{{ __('Rechazar') }}</button>
                </form>
            @endif
            @if ($ability['cancel'])
                <button type="button"
                    class="pf-btn pf-btn--sm"
                    data-cancel-action="{{ route('transfers.cancel', $transfer) }}"
                    data-transfer-code="{{ $serie }}">
                    {{ __('Cancelar') }}
                </button>
            @endif
            @if (! $ability['accept'] && ! $ability['cancel'])
                <span class="pf-cell-muted">{{ $isPending ? __('Sin acciones') : '' }}</span>
            @endif
        </div>
    </div>
</div>
