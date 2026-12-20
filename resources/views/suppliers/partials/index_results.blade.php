<div class="pf-table hidden md:block">
    <div class="pf-row pf-row--head sp-row">
        <span>{{ __('Proveedor') }}</span>
        <span>{{ __('Tipo') }}</span>
        <span>{{ __('NIT') }}</span>
        <span>{{ __('Contacto') }}</span>
        <span>{{ __('Estado') }}</span>
        <span></span>
    </div>
    @forelse ($suppliers as $supplier)
        <div @class(['pf-row', 'sp-row', 'sj-archived-row' => $supplier->isArchived()])>
            <span class="sp-row__lead">
                <strong>{{ $supplier->name }}</strong>
                @if ($supplier->isArchived())
                    <span class="pf-tag">{{ __('Archivado') }}</span>
                @endif
            </span>
            <span class="pf-cell-muted">{{ $supplier->typeLabel() }}</span>
            <span class="pf-cell-muted">{{ $supplier->nit ?: '—' }}</span>
            <span class="pf-cell-trunc pf-cell-muted">{{ $supplier->contact_name ?: '—' }}</span>
            <span class="pf-cell-muted">{{ $supplier->isArchived() ? __('Archivado') : __('Activo') }}</span>
            <span class="rv-actions">
                <a href="{{ route('suppliers.show', $supplier) }}" class="pf-link">{{ __('Ver') }}</a>
            </span>
        </div>
    @empty
        <div class="pf-empty">{{ $search !== '' ? __('No hay proveedores con esa búsqueda.') : __('Aún no hay proveedores.') }}</div>
    @endforelse
</div>

@if ($suppliers->count() > 0)
    <div class="suppliers-cards md:hidden">
        @foreach ($suppliers as $supplier)
            <article @class(['suppliers-card', 'sj-archived-row' => $supplier->isArchived()])>
                <div>
                    <strong>{{ $supplier->name }}</strong>
                    <p class="pf-cell-muted">{{ $supplier->typeLabel() }}@if ($supplier->nit) · {{ $supplier->nit }}@endif</p>
                </div>
                <a href="{{ route('suppliers.show', $supplier) }}" class="pf-link">{{ __('Ver') }}</a>
            </article>
        @endforeach
    </div>
@else
    <div class="pf-empty md:hidden">{{ $search !== '' ? __('No hay proveedores con esa búsqueda.') : __('Aún no hay proveedores.') }}</div>
@endif
