@php
    $post = $post ?? null;
    $currentInstallation = (int) old('installation_id', $selectedInstallationId ?? $post?->installation_id);
@endphp

<section class="uf-section">
    <div class="uf-section__head">
        <h3 class="uf-section__title">{{ __('Datos del puesto') }}</h3>
    </div>
    <div class="uf-section__body">
        <div class="uf-field">
            <label for="post-installation" class="uf-label">{{ __('Cliente e instalación') }}</label>
            <select id="post-installation" name="installation_id" class="pf-select" required>
                <option value="">{{ __('Seleccione') }}</option>
                @foreach ($installationsByClient as $clientName => $installations)
                    <optgroup label="{{ $clientName }}">
                        @foreach ($installations as $installation)
                            <option value="{{ $installation->id }}" @selected($currentInstallation === $installation->id)>
                                {{ $clientName }} › {{ $installation->name }}{{ $installation->is_client_site ? ' ('.__('principal').')' : '' }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('installation_id')" />
        </div>

        <div class="uf-field">
            <label for="post-name" class="uf-label">{{ __('Nombre del puesto') }}</label>
            <input id="post-name" name="name" type="text" maxlength="255" value="{{ old('name', $post?->name) }}" class="pf-input" required>
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="uf-field posts-notes">
            <label for="post-notes" class="uf-label">{{ __('Notas') }}</label>
            <textarea id="post-notes" name="notes" rows="2" class="pf-input">{{ old('notes', $post?->notes) }}</textarea>
            <x-input-error :messages="$errors->get('notes')" />
        </div>
    </div>
</section>

@if ($post)
    <section class="uf-section">
        <div class="uf-section__head">
            <h3 class="uf-section__title">{{ __('Nota del cambio') }}</h3>
        </div>
        <div class="uf-section__body">
            <div class="uf-field posts-notes">
                <textarea id="change_note" name="change_note" rows="2" class="pf-input" required aria-label="{{ __('Nota del cambio') }}">{{ old('change_note') }}</textarea>
                <x-input-error :messages="$errors->get('change_note')" />
            </div>
        </div>
    </section>
@endif
