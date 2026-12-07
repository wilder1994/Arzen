@foreach ($transfers as $h)
    @php
        $originNames = $h->ammunitions->map(fn ($row) => $row->originPost?->name)
            ->push($h->providerOriginPost?->name)
            ->filter()->unique()->values();
        $destinationName = $h->destinationPost?->name ?? $h->destinationWorker?->name;
    @endphp
    <div class="pf-row tr-row--history">
        <span class="tr-when">{{ $h->requested_at?->format('d/m/Y H:i') }}</span>

        <span class="pf-state"><span class="pf-dot {{ $h->statusDotClass() }}"></span>{{ $h->statusLabel() }}</span>

        <div class="tr-stack">
            @if ($h->weapon)
                <a href="{{ route('weapons.show', $h->weapon) }}">{{ $h->weapon->serial_number ?? $h->weapon->internal_code }}</a>
                @if ($h->isForMaintenance())
                    <small>{{ __('Para mantenimiento') }}</small>
                @endif
            @else
                <strong>{{ __('Munición de caja') }}</strong>
            @endif
        </div>

        <div class="tr-stack">
            @forelse ($h->ammunitions as $ammoRow)
                <span><strong>{{ $ammoRow->quantity }}</strong> {{ $ammoRow->brand?->name ?? '—' }} · {{ $ammoRow->caliber?->name ?? '—' }}@if ($ammoRow->lot !== '') · {{ $ammoRow->lot }}@endif</span>
            @empty
                <span>{{ $h->ammo_count ?? '—' }}</span>
            @endforelse
            @if ($h->provider_count !== null)
                <small>{{ $h->provider_count }} {{ __('cargadores') }}</small>
            @endif
        </div>

        <div class="tr-stack">
            <span>{{ $h->requestedBy?->name ?? '—' }} → {{ $h->toUser?->name ?? '—' }}</span>
            @if ($h->fromUser && $h->fromUser->id !== $h->requestedBy?->id)
                <small>{{ __('Responsable anterior') }}: {{ $h->fromUser->name }}</small>
            @endif
        </div>

        <div class="tr-stack">
            <span>{{ $h->fromClient?->name ?? '—' }}</span>
            @if ($originNames->isNotEmpty())
                <small>{{ $originNames->implode(', ') }}</small>
            @endif
        </div>

        <div class="tr-stack">
            @if ($h->newClient)
                <span>{{ $h->newClient->name }}</span>
                @if ($destinationName)
                    <small>{{ $destinationName }}</small>
                @endif
            @elseif ($h->status === \App\Models\WeaponTransfer::STATUS_PENDING)
                <span class="pf-cell-muted">{{ __('Por asignar') }}</span>
            @else
                <span class="pf-cell-muted">—</span>
            @endif
            @if ($h->answeredBy)
                <small>{{ __('Respondió') }}: {{ $h->answeredBy->name }}@if ($h->answered_at) · {{ $h->answered_at->format('d/m/Y H:i') }}@endif</small>
            @endif
        </div>
    </div>
@endforeach
