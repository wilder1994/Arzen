<div class="pf-table hidden md:block">
    <div class="pf-row pf-row--head in-row">
        <span>{{ __('Instalación') }}</span>
        <span>{{ __('Cliente') }}</span>
        <span>{{ __('Principal') }}</span>
        <span>{{ __('Ubicación') }}</span>
        <span>{{ __('Puestos') }}</span>
        <span></span>
    </div>
    @forelse ($installations as $installation)
        @php
            $hasPin = \App\Support\MapCoordinates::isFilled($installation->latitude, $installation->longitude);
        @endphp
        <div @class(['pf-row', 'in-row', 'sj-archived-row' => $installation->isArchived()])>
            <span class="in-row__lead">
                <strong>{{ $installation->name }}</strong>
                @if ($installation->isArchived())
                    <span class="pf-tag">{{ __('Archivada') }}</span>
                @endif
            </span>
            <span class="pf-cell-trunc pf-cell-muted">{{ $installation->client?->name }}</span>
            <span class="pf-cell-muted">{{ $installation->is_client_site ? __('Sí') : __('No') }}</span>
            <span>
                @if ($hasPin)
                    <button
                        type="button"
                        class="sj-map-pin"
                        aria-label="{{ __('Ver ubicación') }}"
                        data-map-title="{{ $installation->name }}"
                        data-map-lat="{{ $installation->latitude }}"
                        data-map-lng="{{ $installation->longitude }}"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                        </svg>
                    </button>
                @else
                    <span class="pf-cell-muted">{{ __('Ubicación pendiente') }}</span>
                @endif
            </span>
            <span>{{ $installation->active_posts_count }}</span>
            <span class="rv-actions">
                @can('update', $installation->client)
                    <a href="{{ route('installations.edit', $installation) }}" class="pf-link">{{ __('Editar') }}</a>
                    @unless ($installation->is_client_site && $installation->client?->is_own_company)
                        @if ($installation->isArchived())
                            <form method="POST" action="{{ route('installations.restore', $installation) }}" data-confirm="{{ __('¿Reactivar esta instalación?') }}">
                                @csrf
                                @method('PATCH')
                                <button class="pf-link">{{ __('Reactivar') }}</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('installations.archive', $installation) }}" data-confirm="{{ __('¿Archivar esta instalación? Solo se puede si no tiene puestos activos.') }}" data-confirm-tone="danger">
                                @csrf
                                @method('PATCH')
                                <button class="pf-link" style="color: var(--pf-lock)">{{ __('Archivar') }}</button>
                            </form>
                        @endif
                    @endunless
                @endcan
            </span>
        </div>
    @empty
        <div class="pf-empty">{{ __('Sin instalaciones.') }}</div>
    @endforelse
</div>

@if ($installations->count() > 0)
    <div class="installations-cards md:hidden">
        @foreach ($installations as $installation)
            <article @class(['installations-card', 'sj-archived-row' => $installation->isArchived()])>
                <div>
                    <strong>{{ $installation->name }}</strong>
                    <p class="pf-cell-muted">{{ $installation->client?->name }}</p>
                </div>
                <div class="rv-actions">
                    @can('update', $installation->client)
                        <a href="{{ route('installations.edit', $installation) }}" class="pf-link">{{ __('Editar') }}</a>
                    @endcan
                </div>
            </article>
        @endforeach
    </div>
@else
    <div class="pf-empty md:hidden">{{ __('Sin instalaciones.') }}</div>
@endif
<div class="mt-3">{{ $installations->links() }}</div>
