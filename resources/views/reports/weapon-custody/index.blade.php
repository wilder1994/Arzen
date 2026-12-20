<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Custodia y taller') }}</h2>
                <span class="pf-head__sub">{{ __('Armas en armerillo, pendientes de mantenimiento o en armero. No son novedades operativas.') }}</span>
            </div>

            <div class="pf-keystats">
                @foreach ($roleLabels as $role => $label)
                    <span class="pf-keystats__item">
                        <span class="pf-keystats__value">{{ $counts[$role] ?? 0 }}</span>
                        <span class="pf-keystats__label">{{ $label }}</span>
                    </span>
                @endforeach
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd rv">
                <div class="pf-toolbar">
                    <span class="pf-toolbar__spacer"></span>
                    <a href="{{ route('reports.index') }}" class="pf-link">{{ __('Volver a reportes') }}</a>
                </div>

                <div class="pf-table">
                    <div class="pf-row pf-row--head cus-row">
                        <span>{{ __('Estado') }}</span>
                        <span>{{ __('Puesto') }}</span>
                        <span>{{ __('Serie') }}</span>
                        <span>{{ __('Cliente') }}</span>
                        <span>{{ __('Responsable') }}</span>
                        <span></span>
                    </div>

                    @forelse ($rows as $row)
                        <div class="pf-row cus-row">
                            <span><span class="pf-tag">{{ $row['custody_label'] }}</span></span>
                            <span class="pf-cell-trunc">{{ $row['post_name'] }}</span>
                            <span><strong>{{ $row['weapon']->serial_number ?? '—' }}</strong></span>
                            <span class="pf-cell-trunc">{{ $row['client_name'] }}</span>
                            <span class="pf-cell-trunc">{{ $row['responsible_name'] }}</span>
                            <span class="pf-cell-r">
                                <a href="{{ route('weapons.show', $row['weapon']) }}" class="pf-link">{{ __('Ver arma') }}</a>
                            </span>
                        </div>
                    @empty
                        <div class="pf-row cus-row">
                            <span class="pf-cell-muted">{{ __('No hay armas en puestos de custodia o taller en su alcance.') }}</span>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    @include('reports.partials.custody-help')
</x-app-layout>
