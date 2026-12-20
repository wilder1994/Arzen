@php
    $client = $client ?? null;
    $field = fn (string $name, $default = null) => old($name, $client?->{$name} ?? $default);
    $structureTypes = \App\Models\StructureType::query()->active()->ordered()->get();
    if ($client?->structureType && $structureTypes->doesntContain('id', $client->structure_type_id)) {
        $structureTypes->push($client->structureType);
    }
@endphp

<section class="uf-section">
    <div class="uf-section__head">
        <h3 class="uf-section__title">{{ __('Datos básicos') }}</h3>
    </div>
    <div class="uf-section__body">
        <div class="uf-field">
            <label for="client-party_type" class="uf-label">{{ __('Tipo de cliente') }}</label>
            <select id="client-party_type" name="party_type" class="pf-select" required>
                @foreach (\App\Models\Client::partyTypeLabels() as $value => $label)
                    <option value="{{ $value }}" @selected($field('party_type', \App\Models\Client::PARTY_LEGAL) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('party_type')" />
        </div>
        <div class="uf-field">
            <label for="client-name" class="uf-label">{{ __('Nombre comercial') }}</label>
            <input id="client-name" name="name" type="text" value="{{ $field('name') }}" class="pf-input" required>
            <x-input-error :messages="$errors->get('name')" />
        </div>
        <div class="uf-field">
            <span class="uf-label uf-label--row">
                <label for="client-legal_name">{{ __('Razón social') }}</label>
                <x-help-tip :text="__('Nombre legal tal como aparece en el RUT. Si se deja vacío se usa el nombre comercial.')" />
            </span>
            <input id="client-legal_name" name="legal_name" type="text" value="{{ $field('legal_name') }}" class="pf-input">
            <x-input-error :messages="$errors->get('legal_name')" />
        </div>
        <div class="uf-field">
            <label for="client-document_type" class="uf-label">{{ __('Tipo documento') }}</label>
            <select id="client-document_type" name="document_type" class="pf-select" required>
                @foreach (\App\Models\Client::documentTypeLabels() as $value => $label)
                    <option value="{{ $value }}" @selected($field('document_type', 'NIT') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('document_type')" />
        </div>
        <div class="uf-field">
            <label for="client-nit" class="uf-label">{{ __('Número documento') }}</label>
            <input id="client-nit" name="nit" type="text" value="{{ $field('nit') }}" class="pf-input" required>
            <x-input-error :messages="$errors->get('nit')" />
        </div>
        <div class="uf-field">
            <label for="client-email" class="uf-label">{{ __('Correo') }}</label>
            <input id="client-email" name="email" type="email" value="{{ $field('email') }}" class="pf-input">
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <div class="uf-field">
            <label for="client-phone" class="uf-label">{{ __('Teléfono') }}</label>
            <input id="client-phone" name="phone" type="text" value="{{ $field('phone') }}" class="pf-input">
            <x-input-error :messages="$errors->get('phone')" />
        </div>
        <div class="uf-field">
            <label for="client-contact_name" class="uf-label">{{ __('Contacto') }}</label>
            <input id="client-contact_name" name="contact_name" type="text" value="{{ $field('contact_name') }}" class="pf-input">
            <x-input-error :messages="$errors->get('contact_name')" />
        </div>
        <div class="uf-field">
            <label for="client-legal_representative" class="uf-label">{{ __('Representante legal') }}</label>
            <input id="client-legal_representative" name="legal_representative" type="text" value="{{ $field('legal_representative') }}" class="pf-input">
            <x-input-error :messages="$errors->get('legal_representative')" />
        </div>
        <div class="uf-field">
            <span class="uf-label uf-label--row">
                <label for="client-structure_type">{{ __('Tipo de estructura') }}</label>
                <x-help-tip :text="__('Opcional. Se administra en Ajustes → Tipos de estructura.')" />
            </span>
            <select id="client-structure_type" name="structure_type_id" class="pf-select">
                <option value="">{{ __('Sin tipo') }}</option>
                @foreach ($structureTypes as $type)
                    <option value="{{ $type->id }}" @selected((string) $field('structure_type_id') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('structure_type_id')" />
        </div>
        <div class="uf-field">
            <label for="client-representative_email" class="uf-label">{{ __('Correo del representante') }}</label>
            <input id="client-representative_email" name="representative_email" type="email" value="{{ $field('representative_email') }}" class="pf-input">
            <x-input-error :messages="$errors->get('representative_email')" />
        </div>
    </div>
</section>

<section class="uf-section">
    <div class="uf-section__head">
        <h3 class="uf-section__title">{{ __('Ubicación') }}</h3>
        <x-help-tip :text="__('Sede del cliente. Las instalaciones se agregan después desde la ficha.')" />
    </div>
    <div class="clients-location">
        <x-location-fields :model="$client" />
    </div>
</section>
