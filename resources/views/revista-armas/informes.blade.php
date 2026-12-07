<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Revista armas') }}</h2>
                <span class="pf-head__sub">{{ __('Informes con membrete generados desde el listado de armas') }}</span>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd rv">
                @include('revista-armas.partials.tabs', ['active' => 'informes'])

                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif

                <div class="pf-table">
                    <div class="pf-row pf-row--head rv-row rv-row--informes">
                        <span>{{ __('Generado') }}</span>
                        <span>{{ __('Periodo') }}</span>
                        <span>{{ __('Usuario de campo') }}</span>
                        <span>{{ __('Aceptó') }}</span>
                        <span class="pf-cell-r">{{ __('Armas') }}</span>
                        <span></span>
                    </div>

                    @forelse ($reports as $report)
                        <div class="pf-row rv-row rv-row--informes">
                            <span class="pf-num">{{ $report->created_at->format('d/m/Y H:i') }}</span>
                            <span>{{ ucfirst($periodLabel($report)) }}</span>
                            <span class="pf-cell-trunc">{{ $report->fieldUser?->name ?? '—' }}</span>
                            <span class="pf-cell-trunc pf-cell-muted">{{ $report->generator?->name ?? '—' }}</span>
                            <span class="pf-cell-r pf-num">{{ $report->weapons_count }}</span>
                            <span class="rv-actions">
                                <a class="pf-link" href="{{ route('revista-armas.informes.download', [$report, 'pdf']) }}">PDF</a>
                                <a class="pf-link" href="{{ route('revista-armas.informes.download', [$report, 'word']) }}">Word</a>
                                @if (auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('revista-armas.informes.destroy', $report) }}" class="inline" data-confirm="{{ __('¿Eliminar este informe? Se borran sus archivos PDF y Word. Las fotos oficiales y la impronta ya aceptadas no se revierten.') }}" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="pf-link" style="color: var(--pf-danger, #b91c1c)">{{ __('Eliminar') }}</button>
                                    </form>
                                @endif
                            </span>
                        </div>
                    @empty
                        <div class="pf-empty">{{ __('Aún no hay informes. Se generan desde Armas, marcando armas con fotos aceptadas.') }}</div>
                    @endforelse
                </div>

                <div class="mt-3">{{ $reports->links() }}</div>
            </section>
        </div>
    </div>
    @include('revista-armas.partials.help')
</x-app-layout>
