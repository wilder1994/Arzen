@php
    $installations = $client->installations()->withCount(['posts' => fn ($query) => $query->active()])->orderByDesc('is_client_site')->orderBy('name')->get();
@endphp

<section class="uf-section">
    <div class="uf-section__head">
        <h3 class="uf-section__title">{{ __('Instalaciones') }}</h3>
        <span class="uf-section__actions">
            <x-help-tip :text="__('Sedes del cliente. Cada instalación agrupa sus puestos, y los puestos toman su ubicación.')" />
            @can('update', $client)
                <a href="{{ route('clients.installations.create', $client) }}" class="pf-btn pf-btn--primary">{{ __('Nueva instalación') }}</a>
            @endcan
        </span>
    </div>

    <div class="pf-table clients-installations">
        <div class="pf-row pf-row--head cl-inst-row">
            <span>{{ __('Instalación') }}</span>
            <span>{{ __('Dirección') }}</span>
            <span>{{ __('Municipio') }}</span>
            <span>{{ __('Puestos') }}</span>
            <span>{{ __('Mapa') }}</span>
            <span></span>
        </div>
        @forelse ($installations as $installation)
            <div @class(['pf-row', 'cl-inst-row', 'sj-archived-row' => $installation->isArchived()])>
                <span class="cl-row__lead">
                    <strong>{{ $installation->name }}</strong>
                    @if ($installation->isArchived())
                        <span class="pf-tag">{{ __('Archivada') }}</span>
                    @endif
                </span>
                <span class="pf-cell-trunc pf-cell-muted">{{ $installation->address ?: '—' }}</span>
                <span class="pf-cell-muted">{{ $installation->city ?: '—' }}</span>
                <span>{{ $installation->posts_count }}</span>
                <span>{{ filled($installation->latitude) ? __('Sí') : __('No') }}</span>
                <span class="rv-actions">
                    @can('update', $client)
                        <a href="{{ route('posts.create', ['installation_id' => $installation->id]) }}" class="pf-link">{{ __('Agregar puesto') }}</a>
                        <a href="{{ route('installations.edit', $installation) }}" class="pf-link">{{ __('Editar') }}</a>
                        @unless ($client->is_own_company && $installation->is_client_site)
                            <form method="POST" action="{{ route($installation->isArchived() ? 'installations.restore' : 'installations.archive', $installation) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="pf-link" @if (! $installation->isArchived()) style="color: var(--pf-lock)" @endif>
                                    {{ $installation->isArchived() ? __('Restaurar') : __('Archivar') }}
                                </button>
                            </form>
                        @endunless
                    @endcan
                </span>
            </div>
        @empty
            <div class="pf-empty">{{ __('Sin instalaciones.') }}</div>
        @endforelse
    </div>
</section>
