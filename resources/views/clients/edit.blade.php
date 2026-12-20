<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('clients.index') }}" class="pf-head__back">&larr; {{ __('Clientes') }}</a>
                <h2>{{ __('Editar cliente') }}</h2>
                <span class="pf-head__sub">{{ $client->name }}@if ($client->is_own_company) · {{ __('Mi empresa') }}@endif</span>
            </div>
        </div>
    </x-slot>

    <div class="clients-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <div class="pf wd uf">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif
                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
                @endif

                @if ($client->is_own_company)
                    <div class="wd-flash wd-flash--warn" role="status">
                        <p>
                            {{ __('Este cliente es su propia empresa. Sus datos y su ubicación se editan en Mi empresa.') }}
                            <a href="{{ route('company.edit', $returnInstallation ? ['return_installation' => $returnInstallation->id] : []) }}" class="wd-flash__link">{{ __('Ir a Mi empresa') }}</a>
                        </p>
                    </div>
                @else
                    <form method="POST" action="{{ route('clients.update', $client) }}">
                        @csrf
                        @method('PUT')
                        @include('clients.partials.form', ['client' => $client])

                        @if ($returnInstallation)
                            <input type="hidden" name="return_installation" value="{{ $returnInstallation->id }}">
                            <section class="uf-section">
                                <div class="uf-section__body">
                                    <div class="uf-field uf-field--wide">
                                        <label for="client-change-note" class="uf-label">{{ __('Nota del cambio') }}</label>
                                        <textarea id="client-change-note" name="change_note" rows="2" maxlength="2000" class="pf-input" placeholder="{{ __('Opcional. Queda en el historial de la instalación.') }}">{{ old('change_note') }}</textarea>
                                    </div>
                                </div>
                            </section>
                        @endif

                        <div class="uf-actions">
                            <a href="{{ $returnInstallation ? route('installations.edit', $returnInstallation) : route('clients.index') }}" class="pf-btn">{{ __('Cancelar') }}</a>
                            <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar cambios') }}</button>
                        </div>
                    </form>
                @endif

                @include('clients.partials.installations', ['client' => $client])
            </div>
        </div>
    </div>

    @include('clients.partials.help')
</x-app-layout>
