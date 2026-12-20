<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Datos de la empresa') }}</h2>
                <span class="pf-head__sub">{{ __('Cartas de revalidación, formatos y logo del sistema.') }}</span>
            </div>
        </div>
    </x-slot>

    @push('styles')
        <style>
            .company-page { padding-top: 0.5rem; padding-bottom: 0.75rem; }
            .company-page .wd-flash { margin-bottom: 0.5rem; }
            .company-page .uf-section__head { background: var(--pf-fill-strong); }
            .company-page .uf-section__title { font-weight: 500; }
            .company-page .uf-label--row { display: flex; }
            .company-page .company-location { padding: 0.625rem 0.75rem; }
            .company-page .sj-location { gap: 0.35rem; }
            .company-page .sj-location__grid {
                gap: 0.5rem 0.75rem;
                grid-template-columns: repeat(auto-fill, minmax(13rem, 1fr));
            }
            .company-page .sj-location__map-button {
                background: var(--pf-surface);
                border: 1px solid var(--pf-line-strong);
                border-radius: 4px;
                color: var(--pf-accent);
                height: var(--pf-ctl-h);
                width: var(--pf-ctl-h);
            }
            .company-page .sj-location__map-button svg { height: 0.9rem; width: 0.9rem; }
            .company-page .sj-location__meta,
            .company-page .sj-location__notice { font-size: 0.65625rem; }
            .company-page .sj-company__media { gap: 0.5rem 0.75rem; }
            .company-page .sj-file-drop__zone {
                background: var(--pf-surface);
                border-color: var(--pf-line-strong);
                border-radius: 4px;
                height: 7.25rem;
            }
            .company-page .sj-file-drop__cue,
            .company-page .sj-file-drop__meta { color: var(--pf-text-3); font-size: 0.65625rem; }
            .company-page .sj-company__check { font-size: 0.71875rem; }
            .company-page textarea.pf-input,
            .company-page textarea.sj-ui-field__control {
                height: auto;
                line-height: 1.35;
                min-height: 3.25rem;
                padding: 0.35rem 0.5rem;
            }
            .company-page input[type="datetime-local"].pf-input { min-width: 0; }
            .sj-form-compact .company-page form label.uf-label,
            .sj-form-compact .company-page form label.sj-ui-field__label { margin-bottom: 0; }
            .sj-form-compact .company-page form .uf-field { gap: 0.2rem; }
            .company-page .sj-help-tip { display: none; }
        </style>
    @endpush

    <div class="company-page py-2">
        <div class="sj-page-shell">
            <div class="pf wd uf">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok">{{ session('status') }}</div>
                @endif

                @if ($missingLetterFields !== [])
                    <div class="wd-flash wd-flash--warn">
                        {{ __('Para generar cartas de revalidación faltan: :fields.', ['fields' => implode(', ', $missingLetterFields)]) }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="wd-flash wd-flash--danger">
                        <ul class="list-disc pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (auth()->user()?->isSupport())
                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Licencia (solo soporte)') }}</h3>
                        </div>
                        <form method="POST" action="{{ route('license.update') }}">
                            @csrf
                            @method('PUT')
                            <div class="uf-section__body">
                                <div class="uf-field">
                                    <label for="license-status" class="uf-label">{{ __('Estado') }}</label>
                                    <select id="license-status" name="status" class="pf-select" required>
                                        @foreach (\App\Models\License::statuses() as $status)
                                            <option value="{{ $status }}" @selected(old('status', $license->status) === $status)>
                                                {{ (new \App\Models\License(['status' => $status]))->statusLabel() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="uf-field">
                                    <label for="license-trial-ends" class="uf-label">{{ __('Fin de prueba') }}</label>
                                    <input id="license-trial-ends" type="datetime-local" name="trial_ends_at" class="pf-input" value="{{ old('trial_ends_at', optional($license->trial_ends_at)->format('Y-m-d\TH:i')) }}">
                                </div>
                                <div class="uf-field">
                                    <label for="license-expires" class="uf-label">{{ __('Vence') }}</label>
                                    <input id="license-expires" type="datetime-local" name="expires_at" class="pf-input" value="{{ old('expires_at', optional($license->expires_at)->format('Y-m-d\TH:i')) }}">
                                </div>
                                <div class="uf-field">
                                    <label for="license-company-label" class="uf-label">{{ __('Etiqueta del cliente') }}</label>
                                    <input id="license-company-label" type="text" name="company_label" class="pf-input" value="{{ old('company_label', $license->company_label) }}" maxlength="120">
                                </div>
                                <label class="uf-check uf-field--wide">
                                    <input type="checkbox" name="white_label_enabled" value="1" class="sj-ui-check rounded" @checked(old('white_label_enabled', $license->white_label_enabled))>
                                    <span>{{ __('Marca blanca habilitada (logo y membrete del cliente)') }}</span>
                                </label>
                                <div class="uf-field uf-field--wide">
                                    <label for="license-notes" class="uf-label">{{ __('Notas internas') }}</label>
                                    <textarea id="license-notes" name="notes" rows="2" class="pf-input">{{ old('notes', $license->notes) }}</textarea>
                                </div>
                            </div>
                            <div class="uf-actions">
                                <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar licencia') }}</button>
                            </div>
                        </form>
                    </section>
                @endif

                <form method="POST" action="{{ route('company.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @if ($returnInstallation)
                        <input type="hidden" name="return_installation" value="{{ $returnInstallation->id }}">
                    @endif

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Empresa') }}</h3>
                        </div>
                        <div class="uf-section__body">
                            @foreach ([
                                'legal_name' => __('Razón social'),
                                'nit' => __('NIT'),
                                'phone' => __('Teléfono'),
                                'email' => __('Correo'),
                                'website' => __('Sitio web'),
                            ] as $field => $label)
                                <div class="uf-field">
                                    <label for="company-{{ $field }}" class="uf-label">{{ $label }}</label>
                                    <input id="company-{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" value="{{ old($field, $company->{$field}) }}" class="pf-input">
                                </div>
                            @endforeach
                            <div class="uf-field">
                                <label for="company-internal_code_prefix" class="uf-label">{{ __('Prefijo de códigos internos') }}</label>
                                <input id="company-internal_code_prefix" name="internal_code_prefix" type="text" maxlength="10" value="{{ old('internal_code_prefix', $company->internal_code_prefix) }}" class="pf-input">
                            </div>
                        </div>
                    </section>

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Ubicación') }}</h3>
                        </div>
                        <div class="company-location">
                            <x-location-fields :model="$company" :required="false" letter-city />
                        </div>
                    </section>

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Representante legal') }}</h3>
                        </div>
                        <div class="uf-section__body">
                            <div class="uf-field">
                                <label for="company-legal_rep_name" class="uf-label">{{ __('Nombre completo') }}</label>
                                <input id="company-legal_rep_name" name="legal_rep_name" type="text" value="{{ old('legal_rep_name', $company->legal_rep_name) }}" class="pf-input">
                            </div>
                            <div class="uf-field">
                                <label for="company-legal_rep_document" class="uf-label">{{ __('Cédula') }}</label>
                                <input id="company-legal_rep_document" name="legal_rep_document" type="text" value="{{ old('legal_rep_document', $company->legal_rep_document) }}" class="pf-input">
                            </div>
                            <div class="uf-field">
                                <label for="company-legal_rep_document_city" class="uf-label">{{ __('Ciudad de expedición') }}</label>
                                <input id="company-legal_rep_document_city" name="legal_rep_document_city" type="text" value="{{ old('legal_rep_document_city', $company->legal_rep_document_city) }}" class="pf-input">
                            </div>
                        </div>
                    </section>

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Persona autorizada para trámites') }} <span class="uf-hint">{{ __('(opcional)') }}</span></h3>
                        </div>
                        <div class="uf-section__body">
                            <div class="uf-field">
                                <label for="company-agent_name" class="uf-label">{{ __('Nombre completo') }}</label>
                                <input id="company-agent_name" name="agent_name" type="text" value="{{ old('agent_name', $company->agent_name) }}" class="pf-input">
                            </div>
                            <div class="uf-field">
                                <label for="company-agent_document" class="uf-label">{{ __('Cédula') }}</label>
                                <input id="company-agent_document" name="agent_document" type="text" value="{{ old('agent_document', $company->agent_document) }}" class="pf-input">
                            </div>
                            <div class="uf-field">
                                <label for="company-agent_document_city" class="uf-label">{{ __('Ciudad de expedición') }}</label>
                                <input id="company-agent_document_city" name="agent_document_city" type="text" value="{{ old('agent_document_city', $company->agent_document_city) }}" class="pf-input">
                            </div>
                        </div>
                    </section>

                    <section class="uf-section">
                        <div class="uf-section__head">
                            <h3 class="uf-section__title">{{ __('Logo y membrete') }}</h3>
                        </div>
                        <div class="company-location">
                            @if (! $whiteLabelEnabled)
                                <div class="wd-flash wd-flash--warn wd-flash--inline">
                                    {{ __('La marca blanca no está incluida en esta licencia. Para usarla, comuníquese con el administrador.') }}
                                </div>
                            @else
                                <div class="sj-company__media">
                                    <div class="uf-field">
                                        <span class="uf-label">{{ __('Logo') }}</span>
                                        <x-file-drop
                                            name="logo"
                                            accept=".png,.jpg,.jpeg,.webp"
                                            :label="__('Logo')"
                                            :image-url="$company->logoUrl()"
                                            :invalid-message="__('El logo debe ser una imagen PNG, JPG o WEBP.')"
                                        >
                                            <x-slot name="meta">
                                                <span class="sj-file-drop__meta-name">{{ $company->logo_file_id ? __('Logo de la empresa') : __('Logo predeterminado de Arzen') }}</span>
                                                @if ($company->logo_file_id)
                                                    <label class="sj-company__check"><input type="checkbox" name="remove_logo" value="1" class="sj-ui-check rounded" data-file-drop-remove> {{ __('Quitar logo') }}</label>
                                                @endif
                                            </x-slot>
                                        </x-file-drop>
                                    </div>

                                    <div class="uf-field">
                                        <span class="uf-label">{{ __('Membrete (Word)') }}</span>
                                        <x-file-drop
                                            name="letterhead"
                                            accept=".docx"
                                            kind="document"
                                            :label="__('Membrete (Word)')"
                                            :invalid-message="__('El membrete debe ser un documento de Word (.docx).')"
                                        >
                                            @if ($company->letterhead_file_id)
                                                <div class="sj-company__letterhead-page">
                                                    @if ($hasLetterheadHeader)
                                                        <img src="{{ route('company.letterhead.image', ['part' => 'header', 'v' => $company->letterhead_file_id]) }}" alt="{{ __('Encabezado') }}">
                                                    @endif
                                                    <div class="sj-company__letterhead-body">{{ __('Cuerpo de la carta') }}</div>
                                                    @if ($hasLetterheadFooter)
                                                        <img src="{{ route('company.letterhead.image', ['part' => 'footer', 'v' => $company->letterhead_file_id]) }}" alt="{{ __('Pie de página') }}">
                                                    @endif
                                                </div>
                                            @else
                                                <span class="sj-file-drop__empty">{{ __('Sin membrete cargado') }}</span>
                                            @endif

                                            <x-slot name="meta">
                                                <span class="sj-file-drop__meta-name">{{ $company->letterheadFile?->original_name ?? __('Ningún archivo') }}</span>
                                                @if ($company->letterhead_file_id)
                                                    <label class="sj-company__check"><input type="checkbox" name="remove_letterhead" value="1" class="sj-ui-check rounded" data-file-drop-remove> {{ __('Quitar membrete') }}</label>
                                                @endif
                                            </x-slot>
                                        </x-file-drop>
                                    </div>
                                </div>
                            @endif

                            @if ($returnInstallation)
                                <div class="uf-field mt-2">
                                    <label for="company-change-note" class="uf-label">{{ __('Nota del cambio') }}</label>
                                    <textarea id="company-change-note" name="change_note" rows="2" maxlength="2000" class="pf-input" placeholder="{{ __('Opcional. Queda en el historial de la instalación.') }}">{{ old('change_note') }}</textarea>
                                </div>
                            @endif
                        </div>
                    </section>

                    <div class="uf-actions">
                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar cambios') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('company.partials.help')
</x-app-layout>
