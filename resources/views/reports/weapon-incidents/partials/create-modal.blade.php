@php
    $returnPathValue = $returnPath ?? request()->getRequestUri();
    $selectedWeapon = $selectedWeapon ?? null;
    $selectedType = $selectedType ?? null;
@endphp

<x-modal name="weapon-incident-create" maxWidth="4xl" variant="pf">
    <form method="POST" action="{{ route('weapon-incidents.store') }}" enctype="multipart/form-data" id="weapon-incident-create-form" data-incident-form>
        @csrf
        <input type="hidden" name="return" value="{{ $returnPathValue }}">
        <input type="hidden" name="redirect_to" value="{{ request()->getRequestUri() }}">

        <div class="pf-modal__header">
            <h3 class="pf-modal__title">{{ __('Nueva novedad') }}</h3>
            <button type="button" class="pf-modal__close" x-on:click="$dispatch('close-modal', 'weapon-incident-create')" aria-label="{{ __('Cerrar') }}">&times;</button>
        </div>

        <div class="pf-modal__body">
            <p class="pf-modal__note">{{ __('Capture una novedad operativa y enlácela con un arma. El soporte documental puede ser opcional según el tipo.') }}</p>

            <div class="ni-form">
                <div class="ni-form__col">
                    <div class="ni-field ni-picker" data-weapon-picker data-search-url="{{ route('reports.weapon-incidents.weapons.search') }}">
                        <label class="ni-field__label" for="incident_weapon_search">{{ __('Arma') }}</label>
                        <input type="hidden" name="weapon_id" value="{{ old('weapon_id', $selectedWeapon['id'] ?? '') }}" data-weapon-picker-value required>
                        <input
                            id="incident_weapon_search"
                            type="text"
                            value="{{ $selectedWeapon['summary'] ?? '' }}"
                            class="pf-input"
                            placeholder="{{ __('Buscar por cliente, marca o serie…') }}"
                            autocomplete="off"
                            spellcheck="false"
                            data-weapon-picker-input
                        >
                        <div class="ni-picker__selected {{ $selectedWeapon ? '' : 'hidden' }}" data-weapon-picker-selected>
                            <span class="ni-stack">
                                <strong data-weapon-picker-selected-summary>{{ $selectedWeapon['summary'] ?? '' }}</strong>
                                <small data-weapon-picker-selected-meta>{{ $selectedWeapon ? (($selectedWeapon['client'] ?? '') . ' / ' . __('vence') . ' ' . ($selectedWeapon['permit_expires_label'] ?? '')) : '' }}</small>
                            </span>
                            <button type="button" class="pf-btn pf-btn--sm" data-weapon-picker-clear>{{ __('Cambiar') }}</button>
                        </div>
                        <div class="ni-picker__menu hidden" data-weapon-picker-menu>
                            <div class="pf-row pf-row--head ni-picker__row">
                                <span>{{ __('Cliente') }}</span>
                                <span>{{ __('Marca') }}</span>
                                <span>{{ __('Serie') }}</span>
                                <span>{{ __('Vence') }}</span>
                            </div>
                            <div class="ni-picker__results" data-weapon-picker-results></div>
                        </div>
                        @error('weapon_id')
                            <p class="ni-field__error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ni-field">
                        <label class="ni-field__label" for="incident_type_id">{{ __('Tipo') }}</label>
                        <select id="incident_type_id" name="incident_type_id" class="pf-select" data-incident-type-select required>
                            <option value="">{{ __('Seleccione') }}</option>
                            @foreach ($types as $type)
                                <option value="{{ $type->id }}" @selected((int) old('incident_type_id', $selectedType?->id) === (int) $type->id)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                        @error('incident_type_id')
                            <p class="ni-field__error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ni-field">
                        <label class="ni-field__label" for="incident_modality_id">{{ __('Modalidad') }}</label>
                        <select
                            id="incident_modality_id"
                            name="incident_modality_id"
                            class="pf-select"
                            data-incident-modality-select
                            data-modality-map='@json($modalityMap)'
                            data-selected-modality="{{ old('incident_modality_id') }}"
                        >
                            <option value="">{{ __('No aplica') }}</option>
                        </select>
                        @error('incident_modality_id')
                            <p class="ni-field__error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ni-field">
                        <label class="ni-field__label" for="incident_status">{{ __('Estado') }}</label>
                        <select id="incident_status" name="status" class="pf-select">
                            <option value="">{{ __('Según tipo') }}</option>
                            @foreach (App\Models\WeaponIncident::initialStatusOptions() as $value => $label)
                                <option value="{{ $value }}" @selected(old('status') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="ni-field__error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ni-field">
                        <label class="ni-field__label" for="incident_event_at">{{ __('Fecha y hora') }}</label>
                        <input id="incident_event_at" name="event_at" type="datetime-local" value="{{ old('event_at', now()->format('Y-m-d\TH:i')) }}" class="pf-input" required>
                        @error('event_at')
                            <p class="ni-field__error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="ni-form__col">
                    <div class="ni-field">
                        <label class="ni-field__label" for="incident_observation">{{ __('Observación') }}</label>
                        <input id="incident_observation" name="observation" type="text" value="{{ old('observation') }}" class="pf-input" maxlength="255" required>
                        @error('observation')
                            <p class="ni-field__error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ni-field">
                        <label class="ni-field__label" for="incident_note">{{ __('Nota') }}</label>
                        <textarea id="incident_note" name="note" rows="5" maxlength="5000" class="pf-input pf-textarea">{{ old('note') }}</textarea>
                        @error('note')
                            <p class="ni-field__error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ni-field">
                        <label class="ni-field__label" for="incident_attachments">{{ __('Soportes') }}</label>
                        <input id="incident_attachments" name="attachments[]" type="file" multiple class="pf-input" accept=".pdf,.doc,.docx,image/jpeg,image/png,image/webp">
                        <div class="wd-flash wd-flash--warn" role="note" data-attachment-rule hidden>
                            <p></p>
                        </div>
                        @error('attachments')
                            <p class="ni-field__error">{{ $message }}</p>
                        @enderror
                        @error('attachments.*')
                            <p class="ni-field__error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="pf-modal__footer">
            <span class="pf-modal__note">{{ __('PDF, Word o imagen. Puede adjuntar varios archivos.') }}</span>
            <span class="pf-modal__actions">
                <button type="button" class="pf-btn" x-on:click="$dispatch('close-modal', 'weapon-incident-create')">{{ __('Cancelar') }}</button>
                <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar reporte') }}</button>
            </span>
        </div>
    </form>
</x-modal>
