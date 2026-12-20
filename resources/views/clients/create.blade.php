<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('clients.index') }}" class="pf-head__back">&larr; {{ __('Clientes') }}</a>
                <h2>{{ __('Nuevo cliente') }}</h2>
                <span class="pf-head__sub">{{ __('Al guardar queda el cliente. Las instalaciones se agregan después, si hace falta.') }}</span>
            </div>
        </div>
    </x-slot>

    <div class="clients-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <div class="pf wd uf">
                <form method="POST" action="{{ route('clients.store') }}">
                    @csrf
                    @include('clients.partials.form')

                    <div class="uf-actions">
                        <a href="{{ route('clients.index') }}" class="pf-btn">{{ __('Cancelar') }}</a>
                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('clients.partials.help')
</x-app-layout>
