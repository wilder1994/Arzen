@php($active = $active ?? 'armas')
<nav class="pf-segmented rv-tabs" aria-label="{{ __('Secciones de Revista armas') }}">
    <a href="{{ route('revista-armas.index') }}" class="{{ $active === 'armas' ? 'is-active' : '' }}" @if ($active === 'armas') aria-current="page" @endif>{{ __('Armas') }}</a>
    <a href="{{ route('revista-armas.entregas.index') }}" class="{{ $active === 'entregas' ? 'is-active' : '' }}" @if ($active === 'entregas') aria-current="page" @endif>{{ __('Revistas recibidas') }}</a>
    <a href="{{ route('revista-armas.cumplimiento.index') }}" class="{{ $active === 'cumplimiento' ? 'is-active' : '' }}" @if ($active === 'cumplimiento') aria-current="page" @endif>{{ __('Cumplimiento') }}</a>
    <a href="{{ route('revista-armas.informes.index') }}" class="{{ $active === 'informes' ? 'is-active' : '' }}" @if ($active === 'informes') aria-current="page" @endif>{{ __('Informes') }}</a>
</nav>
