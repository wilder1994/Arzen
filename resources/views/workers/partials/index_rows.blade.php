<div class="pf-table hidden md:block">
    <div class="pf-row pf-row--head wk-row">
        <span>{{ __('Nombre') }}</span>
        <span>{{ __('Cédula') }}</span>
        <span>{{ __('Cargo') }}</span>
        <span>{{ __('Puesto') }}</span>
        <span>{{ __('Cliente') }}</span>
        <span>{{ __('Responsable') }}</span>
        <span></span>
    </div>
    @forelse ($workers as $worker)
        <div @class(['pf-row', 'wk-row', 'sj-archived-row' => $worker->isArchived()])>
            <span class="wk-row__lead">
                <strong>{{ $worker->name }}</strong>
                @if ($worker->isArchived())
                    <span class="pf-tag">{{ __('Archivado') }}</span>
                @endif
            </span>
            <span class="pf-cell-muted">{{ $worker->document ?: '—' }}</span>
            <span class="pf-cell-muted">{{ $worker->position?->name ?? '—' }}</span>
            <span class="pf-cell-trunc pf-cell-muted">{{ $worker->post?->name ?? '—' }}</span>
            <span class="pf-cell-trunc pf-cell-muted">{{ $worker->client?->name ?: '—' }}</span>
            <span class="pf-cell-trunc pf-cell-muted">{{ $worker->responsible?->name ?: '—' }}</span>
            <span class="rv-actions">
                @can('view', $worker)
                    <button
                        type="button"
                        class="pf-link"
                        @click="openHistory(@js($worker->name), '{{ route('workers.histories', $worker) }}')"
                    >
                        {{ __('Historial') }}
                    </button>
                @endcan
                @can('update', $worker)
                    <a href="{{ route('workers.edit', $worker) }}" class="pf-link">{{ __('Editar') }}</a>
                @endcan
                @can('delete', $worker)
                    <form action="{{ route('workers.destroy', $worker) }}" method="POST" data-confirm="{{ __('¿Archivar este trabajador? Las armas asignadas aquí quedarán sin ubicación interna activa.') }}" data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="pf-link" style="color: var(--pf-lock)">{{ __('Archivar') }}</button>
                    </form>
                @endcan
                @can('restore', $worker)
                    <form action="{{ route('workers.restore', $worker) }}" method="POST" data-confirm="{{ __('¿Reactivar este trabajador?') }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="pf-link">{{ __('Reactivar') }}</button>
                    </form>
                @endcan
            </span>
        </div>
    @empty
        <div class="pf-empty">{{ __('No hay trabajadores registrados.') }}</div>
    @endforelse
</div>

@if ($workers->count() > 0)
    <div class="workers-cards md:hidden">
        @foreach ($workers as $worker)
            <article @class(['workers-card', 'sj-archived-row' => $worker->isArchived()])>
                <div>
                    <strong>{{ $worker->name }}</strong>
                    <p class="pf-cell-muted">{{ $worker->document ?: '—' }}@if ($worker->client) · {{ $worker->client->name }}@endif</p>
                </div>
                <div class="rv-actions">
                    @can('update', $worker)
                        <a href="{{ route('workers.edit', $worker) }}" class="pf-link">{{ __('Editar') }}</a>
                    @endcan
                </div>
            </article>
        @endforeach
    </div>
@else
    <div class="pf-empty md:hidden">{{ __('No hay trabajadores registrados.') }}</div>
@endif
