<div class="pf-table hidden md:block">
    <div class="pf-row pf-row--head im-row">
        <span>{{ __('Archivo') }}</span>
        <span>{{ __('Tipo') }}</span>
        <span>{{ __('Fecha') }}</span>
        <span>{{ __('Total') }}</span>
        <span>{{ __('Crear') }}</span>
        <span>{{ __('Actualizar') }}</span>
        <span>{{ __('Errores') }}</span>
        <span></span>
    </div>
    @forelse ($batches as $batch)
        <div class="pf-row im-row">
            <span class="im-row__lead">
                <strong>{{ $batch->source_name }}</strong>
            </span>
            <span class="pf-cell-muted">{{ $batch->typeLabel() }}</span>
            <span class="pf-cell-muted">{{ $batch->created_at?->format('d/m/Y H:i') }}</span>
            <span class="pf-cell-muted">{{ $batch->total_rows }}</span>
            <span class="pf-cell-muted">{{ $batch->create_count }}</span>
            <span class="pf-cell-muted">{{ $batch->update_count }}</span>
            <span class="pf-cell-muted">{{ $batch->error_count }}</span>
            <span class="rv-actions">
                <a href="{{ route('weapon-imports.show', $batch) }}" class="pf-link">{{ __('Ver') }}</a>
            </span>
        </div>
    @empty
        <div class="pf-empty">{{ $search !== '' ? __('No hay lotes con esa búsqueda.') : __('Aún no hay lotes ejecutados.') }}</div>
    @endforelse
</div>

@if ($batches->count() > 0)
    <div class="imports-cards md:hidden">
        @foreach ($batches as $batch)
            <article class="imports-card">
                <div>
                    <strong>{{ $batch->source_name }}</strong>
                    <p class="pf-cell-muted">{{ $batch->typeLabel() }} · {{ $batch->created_at?->format('d/m/Y H:i') }}</p>
                </div>
                <a href="{{ route('weapon-imports.show', $batch) }}" class="pf-link">{{ __('Ver') }}</a>
            </article>
        @endforeach
    </div>
@else
    <div class="pf-empty md:hidden">{{ $search !== '' ? __('No hay lotes con esa búsqueda.') : __('Aún no hay lotes ejecutados.') }}</div>
@endif
