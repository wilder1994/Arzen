@php
    $maxWeapons = max((int) $responsibles->max('active_weapons_count'), 1);
    $totalWeapons = (int) $responsibles->sum('active_weapons_count');
    $shadeCount = 5;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Asignaciones') }}</h2>
                <span class="pf-head__sub">{{ __('Carteras por responsable') }}</span>
            </div>

            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $responsibles->count() }}</span>
                    <span class="pf-keystats__label">{{ __('responsables') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $responsibles->sum('clients_count') }}</span>
                    <span class="pf-keystats__label">{{ __('clientes asignados') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $totalWeapons }}</span>
                    <span class="pf-keystats__label">{{ __('armas activas') }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            @if (session('status'))
                <div class="mb-3 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-700">
                    {{ session('status') }}
                </div>
            @endif

            <section class="pf">
                <div class="pf-toolbar pf-toolbar--between">
                    <label class="pf-search">
                        <svg width="11" height="11" viewBox="0 0 11 11" aria-hidden="true">
                            <circle cx="4.7" cy="4.7" r="3.2" fill="none" stroke="currentColor"/>
                            <path d="m7.2 7.2 2.6 2.6" stroke="currentColor"/>
                        </svg>
                        <input id="portfolio-user-search" type="search" placeholder="{{ __('Buscar responsable...') }}" autocomplete="off">
                    </label>

                    @if ($totalWeapons > 0)
                        <div class="pf-split">
                            <span class="pf-eyebrow">{{ __('Reparto de armas') }}</span>
                            <span class="pf-split__bar" aria-hidden="true">
                                @foreach ($responsibles->where('active_weapons_count', '>', 0)->values() as $index => $responsible)
                                    <i class="pf-shade-{{ $index % $shadeCount }}" style="flex: {{ (int) $responsible->active_weapons_count }};"></i>
                                @endforeach
                            </span>
                            <span class="pf-split__legend">
                                @foreach ($responsibles->where('active_weapons_count', '>', 0)->values() as $index => $responsible)
                                    <span>
                                        <i class="pf-dot pf-shade-{{ $index % $shadeCount }}"></i>
                                        {{ \Illuminate\Support\Str::of($responsible->name)->before(' ') }}
                                    </span>
                                @endforeach
                            </span>
                        </div>
                    @endif
                </div>

                <div class="pf-table">
                    <div class="pf-row pf-row--users pf-row--head">
                        <span>{{ __('Usuario') }}</span>
                        <span>{{ __('Correo electrónico') }}</span>
                        <span>{{ __('Rol') }}</span>
                        <span class="pf-cell-r">{{ __('Clientes') }}</span>
                        <span>{{ __('Armas activas') }}</span>
                        <span></span>
                    </div>

                    @forelse ($responsibles as $responsible)
                        <div class="pf-row pf-row--users" data-user-row data-name="{{ \Illuminate\Support\Str::lower($responsible->name) }}">
                            <span class="pf-cell-user">
                                <x-portfolio-avatar :name="$responsible->name" />
                                <strong class="pf-cell-trunc">{{ $responsible->name }}</strong>
                            </span>
                            <span class="pf-cell-trunc pf-cell-muted">{{ $responsible->email }}</span>
                            <span>
                                <span class="pf-tag">{{ $responsible->isAdmin() ? __('Administrador') : __('Responsable') }}</span>
                            </span>
                            <span class="pf-cell-r pf-num">{{ $responsible->clients_count }}</span>
                            <span class="pf-load">
                                <span class="pf-load__n pf-num">{{ $responsible->active_weapons_count }}</span>
                                <span class="pf-load__bar" aria-hidden="true">
                                    <i style="width: {{ round(((int) $responsible->active_weapons_count / $maxWeapons) * 100) }}%;"></i>
                                </span>
                            </span>
                            <a href="{{ route('portfolios.edit', $responsible) }}" class="pf-cell-action">
                                {{ __('Gestionar') }} &rarr;
                            </a>
                        </div>
                    @empty
                        <div class="pf-empty">{{ __('No hay usuarios registrados.') }}</div>
                    @endforelse

                    <div class="pf-empty" id="portfolio-user-empty" hidden>{{ __('Sin resultados.') }}</div>
                </div>
            </section>
        </div>
    </div>

    @include('portfolios.partials.help-index')
</x-app-layout>

<script>
    (() => {
        const input = document.getElementById('portfolio-user-search');
        const rows = Array.from(document.querySelectorAll('[data-user-row]'));
        const empty = document.getElementById('portfolio-user-empty');

        if (!input || !rows.length || !empty) {
            return;
        }

        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            let visible = 0;

            rows.forEach((row) => {
                const show = row.dataset.name.includes(term);
                row.classList.toggle('is-hidden', !show);
                visible += show ? 1 : 0;
            });

            empty.hidden = visible !== 0;
        });
    })();
</script>
