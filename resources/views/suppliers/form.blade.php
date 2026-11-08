<x-app-layout>
    <x-slot name="header">
        <div class="sj-section-header">
            <div class="sj-section-header__main">
                <h2 class="sj-section-header__title">{{ $supplier->exists ? __('Editar proveedor') : __('Nuevo proveedor') }}</h2>
                <p class="sj-section-header__subtitle">{{ __('Tipo, datos de contacto, ubicación y responsables que pueden usarlo.') }}</p>
            </div>
            <div class="sj-section-header__actions">
                <a href="{{ $supplier->exists ? route('suppliers.show', $supplier) : route('suppliers.index') }}" class="sj-ui-btn sj-ui-btn--ghost">{{ __('Volver') }}</a>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}">
                @csrf
                @if ($supplier->exists)
                    @method('PUT')
                @endif
                <section class="sj-ui-card">
                    <div class="sj-ui-card__body p-6 space-y-6">
                        <div>
                            <h3 class="sj-form-section__title">{{ __('Datos') }}</h3>
                            <div class="sj-form-grid sj-form-grid--two">
                                <div class="sj-ui-field">
                                    <label for="supplier-type" class="sj-ui-field__label">{{ __('Tipo') }}</label>
                                    <select id="supplier-type" name="type" class="sj-ui-field__control" required>
                                        <option value="armero" @selected(old('type', $supplier->type) === 'armero')>{{ __('Armero') }}</option>
                                        <option value="other" @selected(old('type', $supplier->type) === 'other')>{{ __('Otro') }}</option>
                                    </select>
                                </div>
                                <div class="sj-ui-field">
                                    <label for="supplier-name" class="sj-ui-field__label">{{ __('Nombre') }}</label>
                                    <input id="supplier-name" name="name" class="sj-ui-field__control" required maxlength="255" value="{{ old('name', $supplier->name) }}">
                                </div>
                                <div class="sj-ui-field">
                                    <label for="supplier-nit" class="sj-ui-field__label">{{ __('NIT') }}</label>
                                    <input id="supplier-nit" name="nit" class="sj-ui-field__control" maxlength="40" value="{{ old('nit', $supplier->nit) }}">
                                </div>
                                <div class="sj-ui-field">
                                    <label for="supplier-contact" class="sj-ui-field__label">{{ __('Contacto') }}</label>
                                    <input id="supplier-contact" name="contact_name" class="sj-ui-field__control" maxlength="255" value="{{ old('contact_name', $supplier->contact_name) }}">
                                </div>
                                <div class="sj-ui-field">
                                    <label for="supplier-phone" class="sj-ui-field__label">{{ __('Teléfono') }}</label>
                                    <input id="supplier-phone" name="phone" class="sj-ui-field__control" maxlength="40" value="{{ old('phone', $supplier->phone) }}">
                                </div>
                                <div class="sj-ui-field">
                                    <label for="supplier-email" class="sj-ui-field__label">{{ __('Correo') }}</label>
                                    <input id="supplier-email" name="email" type="email" class="sj-ui-field__control" maxlength="255" value="{{ old('email', $supplier->email) }}">
                                </div>
                            </div>
                        </div>

                        <div>
                            <h3 class="sj-form-section__title">{{ __('Ubicación') }}</h3>
                            <x-location-fields :model="$supplier" :required="false" />
                        </div>

                        <div>
                            <h3 class="sj-form-section__title">{{ __('Responsables que pueden usarlo') }}</h3>
                            <div class="sj-form-grid sj-form-grid--two">
                                @forelse ($responsables as $responsable)
                                    <label class="inline-flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="responsable_ids[]" value="{{ $responsable->id }}" class="sj-ui-check rounded" @checked(in_array($responsable->id, old('responsable_ids', $supplier->exists ? $supplier->responsables->pluck('id')->all() : [])))>
                                        {{ $responsable->name }}
                                    </label>
                                @empty
                                    <p class="sj-company__hint">{{ __('No hay responsables de plataforma.') }}</p>
                                @endforelse
                            </div>
                        </div>

                        <x-input-error :messages="$errors->all()" />
                        <div class="sj-form-actions">
                            <a href="{{ $supplier->exists ? route('suppliers.show', $supplier) : route('suppliers.index') }}" class="sj-ui-btn sj-ui-btn--ghost">{{ __('Cancelar') }}</a>
                            <button type="submit" class="sj-ui-btn sj-ui-btn--primary">{{ __('Guardar') }}</button>
                        </div>
                    </div>
                </section>
            </form>
        </div>
    </div>
</x-app-layout>
