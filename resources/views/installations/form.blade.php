<x-app-layout header-compact>
    @php
        $isNew = ! $installation->exists;
        $sameAsClient = filter_var(old('same_as_client', false), FILTER_VALIDATE_BOOLEAN);
    @endphp

    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ $isNew ? route('installations.index') : route('installations.edit', $installation) }}" class="pf-head__back">&larr; {{ $isNew ? __('Instalaciones') : __('Instalación') }}</a>
                <h2>{{ $isNew ? __('Nueva instalación') : __('Editar instalación') }}</h2>
                <span class="pf-head__sub">{{ $client->name }}</span>
            </div>
        </div>
    </x-slot>

    <div class="installations-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <div class="pf wd uf">
                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
                @endif

                <form method="POST" action="{{ $isNew ? route('clients.installations.store', $client) : route('installations.update', $installation) }}" x-data="{ sameAsClient: @js($sameAsClient) }">
                    @csrf
                    @unless ($isNew)
                        @method('PUT')
                    @endunless

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Datos de la instalación') }}</h3>
                        </div>
                        <div class="uf-section__body">
                            <div class="uf-field">
                                <label for="installation-name" class="uf-label">{{ __('Nombre') }}</label>
                                <input id="installation-name" name="name" type="text" maxlength="120" value="{{ old('name', $installation->name) }}" class="pf-input" required>
                                <x-input-error :messages="$errors->get('name')" />
                            </div>
                            <div class="uf-field">
                                <span class="uf-label uf-label--row">
                                    <label for="installation-code">{{ __('Código') }}</label>
                                    <x-help-tip :text="__('Opcional. Código interno o del cliente para identificar la sede.')" />
                                </span>
                                <input id="installation-code" name="code" type="text" maxlength="40" value="{{ old('code', $installation->code) }}" class="pf-input">
                                <x-input-error :messages="$errors->get('code')" />
                            </div>
                        </div>
                    </section>

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Ubicación') }}</h3>
                        </div>
                        <div class="uf-section__body">
                            <label class="installations-check">
                                <input type="hidden" name="same_as_client" value="0">
                                <input type="checkbox" name="same_as_client" value="1" class="sj-ui-check" x-model="sameAsClient">
                                {{ __('Es la misma ubicación del cliente') }}
                            </label>
                            <div class="installations-location" x-show="!sameAsClient" x-cloak>
                                <x-location-fields :model="$installation->exists ? $installation : null" :required="false" />
                            </div>
                            <p x-show="sameAsClient" class="pf-cell-muted">
                                {{ collect([$client->address, $client->city, $client->department])->filter()->implode(' · ') ?: __('El cliente aún no tiene ubicación registrada.') }}
                            </p>
                        </div>
                    </section>

                    @unless ($isNew)
                        <section class="uf-section">
                            <div class="uf-section__body">
                                <div class="uf-field uf-field--wide">
                                    <label for="installation-change-note" class="uf-label">{{ __('Nota del cambio') }}</label>
                                    <textarea id="installation-change-note" name="change_note" rows="2" maxlength="2000" class="pf-input" placeholder="{{ __('Opcional. Queda en el historial de la instalación.') }}">{{ old('change_note') }}</textarea>
                                    <x-input-error :messages="$errors->get('change_note')" />
                                </div>
                            </div>
                        </section>
                    @endunless

                    <div class="uf-actions">
                        <a href="{{ $isNew ? route('installations.index') : route('installations.edit', $installation) }}" class="pf-btn">{{ __('Cancelar') }}</a>
                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('installations.partials.help')
</x-app-layout>
