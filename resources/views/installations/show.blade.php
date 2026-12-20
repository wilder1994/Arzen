<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('installations.index') }}" class="pf-head__back">&larr; {{ __('Instalaciones') }}</a>
                <h2>{{ $installation->name }}</h2>
                <span class="pf-head__sub">{{ $client->name }}</span>
            </div>
        </div>
    </x-slot>

    <div class="pf installations-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            @if (session('status'))
                <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
            @endif
            @if ($errors->has('archive') || $errors->has('destination_post_id'))
                <div class="wd-flash wd-flash--warn" role="alert">
                    <p>{{ __('No se pudo archivar el armerillo') }}</p>
                    <p>{{ $errors->first('archive') ?: $errors->first('destination_post_id') }}</p>
                </div>
            @elseif ($errors->any())
                <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
            @endif

            @include('installations.partials.board')
        </div>
    </div>

    @include('installations.partials.help')
</x-app-layout>
