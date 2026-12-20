@if ($clients->count() > 0)
    <div class="pf-table hidden md:block">
        <div class="pf-row pf-row--head cl-row">
            <span>{{ __('Cliente') }}</span>
            <span>{{ __('NIT') }}</span>
            <span>{{ __('Contacto') }}</span>
            <span>{{ __('Ubicación') }}</span>
            <span>{{ __('Instalaciones') }}</span>
            <span></span>
        </div>

        @foreach ($clients as $client)
            @php
                $hasPin = \App\Support\MapCoordinates::isFilled($client->latitude, $client->longitude);
            @endphp
            <div @class(['pf-row', 'cl-row', 'sj-archived-row' => $client->isArchived()])>
                <span class="cl-row__lead">
                    <strong>{{ $client->name }}</strong>
                    @if ($client->isArchived())
                        <span class="pf-tag">{{ __('Archivado') }}</span>
                    @endif
                </span>
                <span class="pf-cell-muted">{{ $client->nit ?: '—' }}</span>
                <span class="pf-cell-trunc pf-cell-muted">{{ $client->contact_name ?: __('Sin contacto') }}</span>
                <span>
                    @if ($hasPin)
                        <button
                            type="button"
                            class="sj-map-pin"
                            aria-label="{{ __('Ver ubicación') }}"
                            data-map-title="{{ $client->name }}"
                            data-map-lat="{{ $client->latitude }}"
                            data-map-lng="{{ $client->longitude }}"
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
                <span class="pf-cell-trunc">{{ $client->installationListLabel() }}</span>
                <span class="rv-actions">
                    <button type="button" class="pf-link" data-open-ficha="client-ficha-{{ $client->id }}" data-ficha-title="{{ $client->name }}">{{ __('Ver') }}</button>
                    @can('update', $client)
                        <a href="{{ route('clients.edit', $client) }}" class="pf-link">{{ __('Editar') }}</a>
                    @endcan
                    @can('delete', $client)
                        @if ($client->isArchived())
                            <form action="{{ route('clients.restore', $client) }}" method="POST" data-confirm="{{ __('¿Reactivar este cliente?') }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="pf-link">{{ __('Reactivar') }}</button>
                            </form>
                        @else
                            <form action="{{ route('clients.destroy', $client) }}" method="POST" data-confirm="{{ __('¿Archivar este cliente? La fila queda en el listado y se puede reactivar.') }}" data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="pf-link" style="color: var(--pf-lock)">{{ __('Archivar') }}</button>
                            </form>
                        @endif
                    @endcan
                    <template id="client-ficha-{{ $client->id }}">
                        @include('clients.partials.ficha', ['client' => $client])
                    </template>
                </span>
            </div>
        @endforeach
    </div>

    <div class="clients-cards md:hidden">
        @foreach ($clients as $client)
            <article @class(['clients-card', 'sj-archived-row' => $client->isArchived()])>
                <div>
                    <strong>{{ $client->name }}</strong>
                    <p class="pf-cell-muted">{{ $client->installationListLabel() }}</p>
                </div>
                <div class="rv-actions">
                    <button type="button" class="pf-link" data-open-ficha="client-ficha-{{ $client->id }}" data-ficha-title="{{ $client->name }}">{{ __('Ver') }}</button>
                    @can('update', $client)
                        <a href="{{ route('clients.edit', $client) }}" class="pf-link">{{ __('Editar') }}</a>
                    @endcan
                    @can('delete', $client)
                        @if ($client->isArchived())
                            <form action="{{ route('clients.restore', $client) }}" method="POST" data-confirm="{{ __('¿Reactivar este cliente?') }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="pf-link">{{ __('Reactivar') }}</button>
                            </form>
                        @else
                            <form action="{{ route('clients.destroy', $client) }}" method="POST" data-confirm="{{ __('¿Archivar este cliente? La fila queda en el listado y se puede reactivar.') }}" data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="pf-link" style="color: var(--pf-lock)">{{ __('Archivar') }}</button>
                            </form>
                        @endif
                    @endcan
                </div>
            </article>
        @endforeach
    </div>

    <div class="mt-3">
        {{ $clients->links() }}
    </div>
@else
    <div class="pf-empty">
        <p>{{ $search !== '' ? __('No se encontraron clientes.') : __('No hay clientes registrados.') }}</p>
        <p class="pf-cell-muted">
            {{ $search !== '' ? __('Ajusta el término de búsqueda para ver resultados por razón social, NIT, contacto, correo o ciudad.') : __('Cuando registres clientes, aquí verás su información principal organizada para edición y seguimiento.') }}
        </p>
        @if ($search === '' && auth()->user()?->can('create', App\Models\Client::class))
            <a href="{{ route('clients.create') }}" class="pf-btn pf-btn--primary">{{ __('Crear primer cliente') }}</a>
        @endif
    </div>
@endif
