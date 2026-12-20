<div class="pf-table hidden md:block">
    <div class="pf-row pf-row--head po-row">
        <span>{{ __('Puesto') }}</span>
        <span>{{ __('Cliente') }}</span>
        <span>{{ __('Instalación') }}</span>
        <span>{{ __('Estado') }}</span>
        <span></span>
    </div>
    @forelse ($posts as $post)
        <div @class(['pf-row', 'po-row', 'sj-archived-row' => $post->isArchived()])>
            <span class="po-row__lead">
                <strong>{{ $post->name }}</strong>
            </span>
            <span class="pf-cell-trunc pf-cell-muted">{{ $post->client?->name ?: '—' }}</span>
            <span class="pf-cell-trunc pf-cell-muted">
                {{ $post->installation?->name ?? '—' }}
                @if ($post->address)
                    <small class="pf-cell-muted">{{ $post->address }}</small>
                @endif
            </span>
            <span>
                <span class="pf-tag">{{ $post->isArchived() ? __('Archivado') : __('Activo') }}</span>
            </span>
            <span class="rv-actions">
                @can('view', $post)
                    <button
                        type="button"
                        class="pf-link"
                        @click="openHistory(@js($post->name), '{{ route('posts.histories', $post) }}')"
                    >
                        {{ __('Historial') }}
                    </button>
                @endcan
                @can('update', $post)
                    <a href="{{ route('posts.edit', $post) }}" class="pf-link">{{ __('Editar') }}</a>
                @endcan
                @can('delete', $post)
                    <form action="{{ route('posts.destroy', $post) }}" method="POST" data-confirm="{{ __('Si archiva este puesto, las armas y los trabajadores quedan sin asignación, pendientes de una nueva asignación.') }}" data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="pf-link" style="color: var(--pf-lock)">{{ __('Archivar') }}</button>
                    </form>
                @endcan
                @can('restore', $post)
                    <form action="{{ route('posts.restore', $post) }}" method="POST" data-confirm="{{ __('¿Reactivar este puesto?') }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="pf-link">{{ __('Reactivar') }}</button>
                    </form>
                @endcan
            </span>
        </div>
    @empty
        <div class="pf-empty">{{ __('No hay puestos registrados.') }}</div>
    @endforelse
</div>

@if ($posts->count() > 0)
    <div class="posts-cards md:hidden">
        @foreach ($posts as $post)
            <article @class(['posts-card', 'sj-archived-row' => $post->isArchived()])>
                <div>
                    <strong>{{ $post->name }}</strong>
                    <p class="pf-cell-muted">{{ $post->client?->name ?: '—' }}@if ($post->installation) · {{ $post->installation->name }}@endif</p>
                </div>
                <div class="rv-actions">
                    @can('update', $post)
                        <a href="{{ route('posts.edit', $post) }}" class="pf-link">{{ __('Editar') }}</a>
                    @endcan
                </div>
            </article>
        @endforeach
    </div>
@else
    <div class="pf-empty md:hidden">{{ __('No hay puestos registrados.') }}</div>
@endif
