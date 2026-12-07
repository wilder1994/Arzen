@props([
    'title',
    'sub' => null,
    'intro' => null,
    'sections' => [],
    'marks' => false,
])

@php
    $panelId = 'wd-help-'.\Illuminate\Support\Str::random(6);
@endphp

<div
    class="wd-help pf"
    x-data="{ open: false }"
    @if ($marks) x-effect="document.documentElement.classList.toggle('wd-help-on', open)" @endif
    x-on:keydown.escape.window="open = false"
>
    <button
        type="button"
        class="wd-help__tab"
        x-on:click="open = ! open"
        x-bind:aria-expanded="open.toString()"
        aria-controls="{{ $panelId }}"
    >
        <svg width="7" height="10" viewBox="0 0 7 10" aria-hidden="true">
            <path x-bind:d="open ? 'm1.5 1 4 4-4 4' : 'm5.5 1-4 4 4 4'" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <span class="wd-help__tab-text">{{ __('Ayuda') }}</span>
    </button>

    <aside id="{{ $panelId }}" class="wd-help__panel" x-show="open" x-cloak x-transition.opacity.duration.150ms role="dialog" aria-label="{{ $title }}">
        <header class="wd-help__head">
            <div>
                <p class="wd-help__title">{{ $title }}</p>
                @if ($sub)
                    <p class="wd-help__sub">{{ $sub }}</p>
                @endif
            </div>
            <button type="button" class="wd-btn wd-btn--sm" x-on:click="open = false">{{ __('Cerrar') }}</button>
        </header>

        <div class="wd-help__body">
            @if ($intro)
                <div class="wd-help__intro">
                    <p class="wd-band__label">{{ __('En una mirada') }}</p>
                    <p>{{ $intro }}</p>
                </div>
            @endif

            @foreach ($sections as $section)
                <section class="wd-help__section">
                    <div class="wd-help__section-head">
                        <span class="wd-help__n {{ ctype_digit((string) $section['n']) ? 'wd-help__n--mark' : '' }}">{{ $section['n'] }}</span>
                        <span class="wd-help__section-title">{{ $section['title'] }}</span>
                        @if (! empty($section['where']))
                            <span class="pf-tag">{{ $section['where'] }}</span>
                        @endif
                    </div>
                    <ul>
                        @foreach ($section['steps'] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ul>
                    @if (! empty($section['tip']))
                        <p class="wd-help__tip">{{ $section['tip'] }}</p>
                    @endif
                </section>
            @endforeach
        </div>
    </aside>
</div>