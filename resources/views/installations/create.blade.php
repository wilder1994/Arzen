<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ route('installations.index') }}" class="pf-head__back">&larr; {{ __('Instalaciones') }}</a>
                <h2>{{ __('Nueva instalación') }}</h2>
                <span class="pf-head__sub">{{ __('Elija el cliente y registre la sede.') }}</span>
            </div>
        </div>
    </x-slot>

    <div class="installations-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <div class="pf wd uf">
                <form
                    method="POST"
                    action="{{ route('installations.store') }}"
                    x-data="{
                        clientId: @js((int) old('client_id', $client?->id ?? 0)),
                        query: @js(old('client_query', $client?->name ?? '')),
                        open: false,
                        sameAsClient: @js(filter_var(old('same_as_client', false), FILTER_VALIDATE_BOOLEAN)),
                        clients: @js($clients->map(fn ($item) => [
                            'id' => $item->id,
                            'name' => $item->name,
                            'place' => collect([$item->address, $item->city, $item->department])->filter()->implode(' · '),
                        ])->values()),
                        get matches() {
                            const q = this.query.trim().toLowerCase();
                            const rows = q === '' ? this.clients : this.clients.filter((client) => client.name.toLowerCase().includes(q));
                            return rows.slice(0, 8);
                        },
                        get selected() {
                            return this.clients.find((client) => client.id === Number(this.clientId)) || null;
                        },
                        pick(client) {
                            this.clientId = client.id;
                            this.query = client.name;
                            this.open = false;
                        }
                    }"
                >
                    @csrf
                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Datos de la instalación') }}</h3>
                        </div>
                        <div class="uf-section__body">
                            <div class="uf-field">
                                <label for="installation-client" class="uf-label">{{ __('Cliente') }}</label>
                                <input type="hidden" name="client_id" :value="clientId || ''">
                                <div
                                    class="installations-picker"
                                    @click.outside="open = false"
                                    @focusout="if (!$el.contains($event.relatedTarget)) open = false"
                                    @keydown.escape="open = false"
                                >
                                    <input
                                        id="installation-client"
                                        name="client_query"
                                        type="search"
                                        class="pf-input"
                                        placeholder="{{ __('Buscar cliente') }}"
                                        x-model="query"
                                        @focus="open = true"
                                        @click="open = true"
                                        @input="open = true; clientId = 0"
                                        autocomplete="off"
                                        required
                                    >
                                    <div class="installations-picker__list" x-show="open && matches.length" x-cloak>
                                        <template x-for="client in matches" :key="client.id">
                                            <button type="button" class="installations-picker__option" @mousedown.prevent @click="pick(client)" x-text="client.name"></button>
                                        </template>
                                    </div>
                                </div>
                                <x-input-error :messages="$errors->get('client_id')" />
                            </div>
                            <div class="uf-field" x-show="clientId" x-cloak>
                                <label for="installation-name" class="uf-label">{{ __('Nombre de la instalación') }}</label>
                                <input id="installation-name" name="name" type="text" maxlength="120" value="{{ old('name') }}" class="pf-input" :required="clientId > 0">
                                <x-input-error :messages="$errors->get('name')" />
                            </div>
                        </div>
                    </section>

                    <section class="uf-section" x-show="clientId" x-cloak>
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Ubicación') }}</h3>
                        </div>
                        <div class="uf-section__body">
                            <label class="installations-check">
                                <input type="hidden" name="same_as_client" value="0">
                                <input type="checkbox" name="same_as_client" value="1" class="sj-ui-check" x-model="sameAsClient">
                                {{ __('Usa la misma ubicación del cliente') }}
                            </label>
                            <p x-show="sameAsClient" class="pf-cell-muted" x-text="selected && selected.place ? selected.place : @js(__('El cliente aún no tiene ubicación registrada.'))"></p>
                            <div class="installations-location" x-show="!sameAsClient">
                                <x-location-fields :required="false" />
                            </div>
                        </div>
                    </section>

                    <div class="uf-actions">
                        <a href="{{ route('installations.index') }}" class="pf-btn">{{ __('Cancelar') }}</a>
                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('installations.partials.help')
</x-app-layout>
