<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Reportes') }}</h2>
                <span class="pf-head__sub">{{ __('Estado, historial y novedades operativas en un solo lugar.') }}</span>
            </div>

            <div class="pf-keystats">
                @foreach ($stats as $stat)
                    <span class="pf-keystats__item">
                        <span class="pf-keystats__value">{{ $stat['value'] }}</span>
                        <span class="pf-keystats__label">{{ $stat['label'] }}</span>
                    </span>
                @endforeach
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                <div class="hub-grid">
                    @foreach ($cards as $card)
                        <a href="{{ $card['route'] }}" class="hub-card {{ $card['accent'] ? 'hub-card--accent' : '' }}">
                            <span class="hub-card__eyebrow">{{ $card['eyebrow'] }}</span>
                            <span class="hub-card__title">{{ $card['title'] }}</span>
                            <span class="hub-card__subtitle">{{ $card['subtitle'] }}</span>
                            <span class="hub-card__metric pf-num">{{ $card['metric'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    </div>

    @include('reports.partials.help')
</x-app-layout>
