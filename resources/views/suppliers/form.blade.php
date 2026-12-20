<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <a href="{{ $supplier->exists ? route('suppliers.show', $supplier) : route('suppliers.index') }}" class="pf-head__back">&larr; {{ $supplier->exists ? __('Proveedor') : __('Proveedores') }}</a>
                <h2>{{ $supplier->exists ? __('Editar proveedor') : __('Nuevo proveedor') }}</h2>
                <span class="pf-head__sub">{{ __('Tipo, contacto, ubicación y responsables.') }}</span>
            </div>
        </div>
    </x-slot>

    <div class="suppliers-page py-2">
        <div class="sj-page-shell sj-page-shell--wide">
            <div class="pf wd uf">
                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first() }}</p></div>
                @endif

                <form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}">
                    @csrf
                    @if ($supplier->exists)
                        @method('PUT')
                    @endif

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Datos') }}</h3>
                        </div>
                        <div class="uf-section__body">
                            <div class="uf-field">
                                <label for="supplier-type" class="uf-label">{{ __('Tipo') }}</label>
                                <select id="supplier-type" name="type" class="pf-select" required>
                                    <option value="armero" @selected(old('type', $supplier->type) === 'armero')>{{ __('Armero') }}</option>
                                    <option value="other" @selected(old('type', $supplier->type) === 'other')>{{ __('Otro') }}</option>
                                </select>
                            </div>
                            <div class="uf-field">
                                <label for="supplier-name" class="uf-label">{{ __('Nombre') }}</label>
                                <input id="supplier-name" name="name" class="pf-input" required maxlength="255" value="{{ old('name', $supplier->name) }}">
                            </div>
                            <div class="uf-field">
                                <label for="supplier-nit" class="uf-label">{{ __('NIT') }}</label>
                                <input id="supplier-nit" name="nit" class="pf-input" maxlength="40" value="{{ old('nit', $supplier->nit) }}">
                            </div>
                            <div class="uf-field">
                                <label for="supplier-contact" class="uf-label">{{ __('Contacto') }}</label>
                                <input id="supplier-contact" name="contact_name" class="pf-input" maxlength="255" value="{{ old('contact_name', $supplier->contact_name) }}">
                            </div>
                            <div class="uf-field">
                                <label for="supplier-phone" class="uf-label">{{ __('Teléfono') }}</label>
                                <input id="supplier-phone" name="phone" class="pf-input" maxlength="40" value="{{ old('phone', $supplier->phone) }}">
                            </div>
                            <div class="uf-field">
                                <label for="supplier-email" class="uf-label">{{ __('Correo') }}</label>
                                <input id="supplier-email" name="email" type="email" class="pf-input" maxlength="255" value="{{ old('email', $supplier->email) }}">
                            </div>
                        </div>
                    </section>

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Ubicación') }}</h3>
                        </div>
                        <div class="uf-section__body">
                            <div class="suppliers-location">
                                <x-location-fields :model="$supplier" :required="false" />
                            </div>
                        </div>
                    </section>

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Responsables que pueden usarlo') }}</h3>
                        </div>
                        <div class="uf-section__body">
                            @forelse ($responsables as $responsable)
                                <label class="suppliers-check">
                                    <input type="checkbox" name="responsable_ids[]" value="{{ $responsable->id }}" class="sj-ui-check" @checked(in_array($responsable->id, old('responsable_ids', $supplier->exists ? $supplier->responsables->pluck('id')->all() : [])))>
                                    {{ $responsable->name }}
                                </label>
                            @empty
                                <p class="pf-cell-muted">{{ __('No hay responsables de plataforma.') }}</p>
                            @endforelse
                        </div>
                    </section>

                    <div class="uf-actions">
                        <a href="{{ $supplier->exists ? route('suppliers.show', $supplier) : route('suppliers.index') }}" class="pf-btn">{{ __('Cancelar') }}</a>
                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('suppliers.partials.help')
</x-app-layout>
