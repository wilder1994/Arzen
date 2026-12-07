<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Revista armas') }}</h2>
                <span class="pf-head__sub">{{ __('Cumplimiento de revistas por usuario de campo') }}</span>
            </div>

            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $totals['complete'] }}<span class="pf-cell-muted"> / {{ $totals['due'] }}</span></span>
                    <span class="pf-keystats__label">{{ __('cumplieron') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $totals['partial'] }}</span>
                    <span class="pf-keystats__label">{{ __('parciales') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $totals['none'] }}</span>
                    <span class="pf-keystats__label">{{ __('sin fotos') }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd rv">
                @include('revista-armas.partials.tabs', ['active' => 'cumplimiento'])

                <form method="GET" action="{{ route('revista-armas.cumplimiento.index') }}" class="pf-toolbar">
                    <label class="grid gap-1">
                        <span class="pf-eyebrow">{{ __('Periodo') }}</span>
                        <select name="periodo" class="pf-select" onchange="this.form.submit()">
                            @foreach ($periodOptions as $value => $label)
                                <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <span class="pf-toolbar__spacer"></span>
                    <span class="cmp-legend" aria-hidden="true">
                        <i class="cmp-dot cmp-dot--ok"></i>{{ __('Fotos aceptadas') }}
                        <i class="cmp-dot cmp-dot--review"></i>{{ __('En revisión') }}
                        <i class="cmp-dot cmp-dot--missing"></i>{{ __('Sin fotos') }}
                    </span>
                    <a href="{{ route('revista-armas.cumplimiento.export', ['periodo' => $period]) }}" class="pf-btn pf-btn--primary">{{ __('Descargar Excel') }}</a>
                </form>

                <p class="rv-upload-note" style="margin-bottom: 0.5rem;">
                    {{ __('Un usuario de campo cumple cuando todas sus armas tienen las fotos aceptadas dentro del periodo. El Excel trae el resumen por usuario, el detalle por arma y la validación por puesto (cumplido, parcial o no cumplido).') }}
                </p>

                <div class="pf-table">
                    <div class="pf-row pf-row--head cmp-row">
                        <span>{{ __('Usuario de campo') }}</span>
                        <span>{{ __('Programación') }}</span>
                        <span>{{ __('Cumplimiento de armas') }}</span>
                        <span class="pf-cell-r">{{ __('Armas') }}</span>
                        <span>{{ __('PDF') }}</span>
                        <span>{{ __('Estado') }}</span>
                    </div>

                    @forelse ($users as $row)
                        @php
                            $total = max($row['total'], 1);
                            $statusTone = match ($row['status']) {
                                'complete' => 'ok',
                                'partial' => 'warn',
                                'none' => 'danger',
                                default => 'neutral',
                            };
                        @endphp
                        <div class="pf-row cmp-row" style="{{ $row['due'] ? '' : 'opacity:.6' }}">
                            <span class="rv-cell-stack">
                                <span><strong>{{ $row['user']->name }}</strong></span>
                                <span class="pf-cell-muted">{{ $row['owner'] ?? '—' }}</span>
                            </span>
                            <span class="pf-cell-trunc pf-cell-muted" title="{{ $row['schedule'] }}">{{ $row['schedule'] }}</span>
                            <span class="cmp-bar" role="img" aria-label="{{ __(':ok de :total armas con fotos aceptadas', ['ok' => $row['accepted'], 'total' => $row['total']]) }}">
                                <i class="cmp-bar__seg cmp-bar__seg--ok" style="width: {{ $row['accepted'] / $total * 100 }}%"></i>
                                <i class="cmp-bar__seg cmp-bar__seg--review" style="width: {{ $row['review'] / $total * 100 }}%"></i>
                                <i class="cmp-bar__seg cmp-bar__seg--missing" style="width: {{ $row['total'] > 0 ? $row['missing'] / $total * 100 : 0 }}%"></i>
                            </span>
                            <span class="pf-cell-r pf-num">{{ $row['accepted'] }}/{{ $row['total'] }}</span>
                            <span>{{ $row['delivered'] ? __('Sí') : '—' }}</span>
                            <span><span class="wd-tag wd-tag--{{ $statusTone }}">{{ $statusLabels[$row['status']] }}</span></span>
                        </div>
                    @empty
                        <div class="pf-row cmp-row"><span class="pf-cell-muted">{{ __('No hay usuarios de campo en su alcance.') }}</span></div>
                    @endforelse
                </div>

                <h3 class="cmp-subtitle">{{ __('Puestos') }}</h3>
                <div class="pf-table">
                    <div class="pf-row pf-row--head cmp-post-row">
                        <span>{{ __('Cliente') }}</span>
                        <span>{{ __('Puesto') }}</span>
                        <span class="pf-cell-r">{{ __('Armas') }}</span>
                        <span class="pf-cell-r">{{ __('Cumplidas') }}</span>
                        <span>{{ __('Estado') }}</span>
                    </div>
                    @forelse ($posts as $post)
                        @php
                            $postTone = match ($post['status']) {
                                'complete' => 'ok',
                                'partial' => 'warn',
                                'none' => 'danger',
                                default => 'neutral',
                            };
                        @endphp
                        <div class="pf-row cmp-post-row">
                            <span class="pf-cell-trunc">{{ $post['client'] }}</span>
                            <span class="pf-cell-trunc">{{ $post['post'] }}</span>
                            <span class="pf-cell-r pf-num">{{ $post['weapons'] }}</span>
                            <span class="pf-cell-r pf-num">{{ $post['accepted'] }}</span>
                            <span><span class="wd-tag wd-tag--{{ $postTone }}">{{ $statusLabels[$post['status']] }}</span></span>
                        </div>
                    @empty
                        <div class="pf-row cmp-post-row"><span class="pf-cell-muted">{{ __('Sin puestos con armas de campo.') }}</span></div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
