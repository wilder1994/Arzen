<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Inventario por responsable') }}</h2>
                <span class="pf-head__sub">{{ __('Lo que tiene a su cargo cada responsable: cartera, armas, cargadores y munición.') }}</span>
            </div>

            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $rows->count() }}</span>
                    <span class="pf-keystats__label">{{ __('responsables') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $totals['weapons'] }}</span>
                    <span class="pf-keystats__label">{{ __('armas') }}</span>
                </span>
                @if ($unassigned)
                    <span class="pf-keystats__item">
                        <span class="pf-keystats__value">{{ $unassigned['weapons'] }}</span>
                        <span class="pf-keystats__label">{{ __('sin destino') }}</span>
                    </span>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                <form method="GET" action="{{ route('reports.inventory') }}" class="pf-toolbar">
                    <label class="pf-search">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Nombre o correo del responsable…') }}" aria-label="{{ __('Buscar responsable') }}">
                    </label>
                    @if ($search !== '')
                        <a href="{{ route('reports.inventory') }}" class="pf-link">{{ __('Limpiar') }}</a>
                    @endif
                    <span class="pf-toolbar__spacer"></span>
                    <a href="{{ route('reports.index') }}" class="pf-link">{{ __('Volver a reportes') }}</a>
                </form>

                @php
                    $number = fn (int $value): string => number_format($value, 0, ',', '.');
                @endphp

                <div class="pf-table inv-table">
                    <div class="pf-row pf-row--head inv-row">
                        <span>{{ __('Responsable') }}</span>
                        <span class="pf-cell-r">{{ __('Clientes') }}</span>
                        <span class="pf-cell-r">{{ __('Instalaciones') }}</span>
                        <span class="pf-cell-r">{{ __('Trabajadores') }}</span>
                        <span class="pf-cell-r">{{ __('Puestos') }}</span>
                        <span class="pf-cell-r">{{ __('Armas') }}</span>
                        <span class="pf-cell-r">{{ __('Cargadores') }}</span>
                        <span class="pf-cell-r">{{ __('Munición') }}</span>
                    </div>

                    @forelse ($rows as $row)
                        @include('reports.partials.inventory-row', ['row' => $row, 'number' => $number])
                    @empty
                        <div class="pf-row inv-row"><span class="pf-cell-muted">{{ __('Sin responsables para mostrar.') }}</span></div>
                    @endforelse

                    @if ($unassigned)
                        @include('reports.partials.inventory-row', ['row' => $unassigned, 'number' => $number, 'muted' => true])
                    @endif

                    <div class="pf-row inv-row inv-row--total">
                        <span><strong>{{ __('Total') }}</strong></span>
                        <span class="pf-cell-r pf-num"><strong>{{ $number($totals['clients']) }}</strong></span>
                        <span class="pf-cell-r pf-num"><strong>{{ $number($totals['installations']) }}</strong></span>
                        <span class="pf-cell-r pf-num"><strong>{{ $number($totals['workers']) }}</strong></span>
                        <span class="pf-cell-r pf-num"><strong>{{ $number($totals['posts']) }}</strong>
                            <small class="pf-cell-muted">{{ $number($totals['armerillos']) }} {{ __('armerillos') }}</small></span>
                        <span class="pf-cell-r pf-num"><strong>{{ $number($totals['weapons']) }}</strong>
                            <small class="pf-cell-muted">{{ $number($totals['weapons_custody']) }} {{ __('en custodia') }}</small></span>
                        <span class="pf-cell-r pf-num"><strong>{{ $number($totals['providers_post'] + $totals['providers_weapons']) }}</strong>
                            <small class="pf-cell-muted">{{ $number($totals['providers_post']) }} {{ __('armerillo') }} · {{ $number($totals['providers_weapons']) }} {{ __('armas') }}</small></span>
                        <span class="pf-cell-r pf-num"><strong>{{ $number($totals['ammo_post'] + $totals['ammo_weapons']) }}</strong>
                            <small class="pf-cell-muted">{{ $number($totals['ammo_post']) }} {{ __('armerillo') }} · {{ $number($totals['ammo_weapons']) }} {{ __('armas') }}</small></span>
                    </div>
                </div>

                <details class="inv-legend">
                    <summary>{{ __('Cómo se cuenta cada columna') }}</summary>
                    <ul>
                        <li>{{ __('Clientes, instalaciones, trabajadores y puestos: los de los clientes de la cartera del responsable, sin archivados. «Armerillos» es el subtotal de puestos de custodia.') }}</li>
                        <li>{{ __('Armas: asignaciones activas a su nombre; «en custodia» son las que están en un armerillo, taller o armero.') }}</li>
                        <li>{{ __('Cargadores y munición «armerillo»: el stock de los armerillos de los que es dueño. «Armas»: lo cargado en sus armas. Nunca se solapan: asignar a un arma descuenta del stock.') }}</li>
                        <li>{{ __('La fila «Sin responsable / sin destino» reúne lo que no tiene responsable: armas sin destino activo, clientes sin cartera y armerillos sin dueño.') }}</li>
                    </ul>
                </details>
            </section>
        </div>
    </div>

    @include('reports.partials.inventory-help')
</x-app-layout>
