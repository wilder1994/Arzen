@php
    $custodyLabel = $weapon->custodyStatusLabel();
    $isForMaintenance = $weapon->isForMaintenance();
    $isEnMantenimiento = $weapon->isEnMantenimiento();
    $canManageCustody = $weapon->activeClientAssignment
        && ! $pendingTransferForWeapon
        && ! $isForMaintenance
        && ($custodyCanOperate ?? false)
        && (auth()->user()?->can('manageCustody', $weapon) ?? false);
    $postName = $weapon->activePostAssignment?->post?->name;
@endphp

<div class="wd-stack">
    @if ($isForMaintenance)
        <div class="wd-strip wd-strip--warn">
            <div class="wd-strip__label">{{ __('Para mantenimiento') }}</div>
            <div class="wd-strip__value">
                {{ $custodyLabel ?: __('Armerillo') }}
                @if ($postName)
                    <span class="wd-strip__sub">— {{ $postName }}</span>
                @endif
            </div>
            <p class="wd-strip__note">{{ __('Fuera de operación; no se puede reasignar a puesto ni trabajador.') }}</p>
        </div>
    @elseif ($isEnMantenimiento)
        <div class="wd-strip wd-strip--violet">
            <div class="wd-strip__label">{{ __('En mantenimiento') }}</div>
            <div class="wd-strip__value">
                {{ $custodyLabel }}
                @if ($postName)
                    <span class="wd-strip__sub">— {{ $postName }}</span>
                @endif
            </div>
        </div>
    @else
        <div class="wd-strip">
            <div class="wd-strip__label">{{ __('Estado de custodia / taller') }}</div>
            <div class="wd-strip__value">
                @if ($custodyLabel)
                    {{ $custodyLabel }}
                    @if ($postName)
                        <span class="wd-strip__sub">— {{ $postName }}</span>
                    @endif
                @else
                    {{ __('Operación en campo o sin puesto de custodia especial') }}
                @endif
            </div>
        </div>
    @endif

    @if ($errors->has('custody'))
        <div class="wd-flash wd-flash--danger wd-flash--inline" role="alert">
            {{ $errors->first('custody') }}
        </div>
    @endif

    @if ($custodyResponsibleMessage ?? null)
        <p class="wd-note wd-note--warn">{{ $custodyResponsibleMessage }}</p>
    @endif

    @if ($isForMaintenance)
        <p class="wd-note wd-note--warn">{{ __('Sin reasignación mientras esté para mantenimiento.') }}</p>
    @elseif (! $canManageCustody)
        @if ($pendingTransferForWeapon)
            <p class="wd-note wd-note--warn">
                {{ $pendingTransferForWeapon->isForMaintenance()
                    ? __('Resuelva la solicitud para mantenimiento pendiente para usar custodia.')
                    : __('Resuelva la transferencia pendiente para usar custodia.') }}
            </p>
        @elseif (! $weapon->activeClientAssignment)
            <p class="wd-note wd-note--warn">{{ __('Asigne destino operativo para usar custodia.') }}</p>
        @elseif (! ($custodyResponsibleMessage ?? null))
            <p class="wd-note wd-note--warn">{{ __('No se puede usar custodia con la configuración actual del destino.') }}</p>
        @endif
    @else
        <div class="wd-cforms">
            <form method="POST" action="{{ route('weapons.custody.armerillo', $weapon) }}" class="wd-cform wd-cform--ok">
                @csrf
                <div class="wd-cform__title">{{ __('Enviar a mi armerillo') }}</div>
                <div class="wd-cform__field">
                    <span class="wd-label">{{ __('Armerillo') }} *</span>
                    <div
                        class="relative"
                        data-assignment-combobox
                        data-empty-message="{{ __('No se encontraron armerillos.') }}"
                        data-combobox-remote-url="{{ route('armerillos.search') }}"
                        data-combobox-remote-central-label="{{ __('Miempresa') }}"
                    >
                        <select name="post_id" required class="hidden" data-combobox-select data-empty-label="{{ __('Seleccione armerillo...') }}">
                            <option value="">{{ __('Seleccione armerillo...') }}</option>
                        </select>
                        <input
                            type="text"
                            data-combobox-search
                            class="sj-ui-field__control block w-full pr-10"
                            placeholder="{{ __('Buscar armerillo...') }}"
                            autocomplete="off"
                            spellcheck="false"
                            role="combobox"
                            aria-expanded="false"
                        >
                        <button type="button" data-combobox-toggle class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500" aria-label="{{ __('Mostrar armerillos') }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div data-combobox-panel class="absolute left-0 right-0 z-20 mt-1 hidden max-h-60 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl" role="listbox"></div>
                    </div>
                </div>
                <div class="wd-cform__foot">
                    <p class="wd-note">{{ __('Ubica el arma en el armerillo elegido. Búsqueda por nombre, instalación o cliente.') }}</p>
                    <button type="submit" class="wd-btn wd-btn--primary">{{ __('Armerillo') }}</button>
                </div>
            </form>

            <form method="POST" action="{{ route('weapons.custody.para_mantenimiento', $weapon) }}" class="wd-cform wd-cform--warn">
                @csrf
                <div class="wd-cform__title">{{ __('Para mantenimiento') }}</div>
                <div class="wd-cform__field">
                    <span class="wd-label">{{ __('Armerillo (opcional)') }}</span>
                    <div
                        class="relative"
                        data-assignment-combobox
                        data-empty-message="{{ __('No se encontraron armerillos.') }}"
                        data-combobox-remote-url="{{ route('armerillos.search') }}"
                        data-combobox-remote-central-label="{{ __('Miempresa') }}"
                        data-combobox-clear-on-mismatch="false"
                    >
                        <select name="post_id" class="hidden" data-combobox-select data-empty-label="{{ __('Automático / seleccione...') }}">
                            <option value="">{{ __('Automático / seleccione...') }}</option>
                        </select>
                        <input
                            type="text"
                            data-combobox-search
                            class="sj-ui-field__control block w-full pr-10"
                            placeholder="{{ __('Buscar armerillo...') }}"
                            autocomplete="off"
                            spellcheck="false"
                            role="combobox"
                            aria-expanded="false"
                        >
                        <button type="button" data-combobox-toggle class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500" aria-label="{{ __('Mostrar armerillos') }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div data-combobox-panel class="absolute left-0 right-0 z-20 mt-1 hidden max-h-60 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl" role="listbox"></div>
                    </div>
                </div>
                <div class="wd-cform__foot">
                    <p class="wd-note">{{ __('Opcional: elija armerillo (incluye Armerillo general de Miempresa).') }}</p>
                    <button type="submit" class="wd-btn wd-btn--warn">{{ __('Para mantenimiento') }}</button>
                </div>
            </form>

            <form method="POST" action="{{ route('weapons.custody.armero', $weapon) }}" class="wd-cform wd-cform--violet">
                @csrf
                <div class="wd-cform__title">{{ __('Enviar a armero (en mantenimiento)') }}</div>
                <div class="wd-cform__field">
                    <span class="wd-label">{{ __('Armero') }} *</span>
                    <div
                        class="relative"
                        data-assignment-combobox
                        data-empty-message="{{ __('No se encontraron armeros.') }}"
                    >
                        <select name="supplier_id" required class="hidden" data-combobox-select>
                            <option value="">{{ __('Seleccione armero...') }}</option>
                            @foreach ($armeros as $supplier)
                                <option
                                    value="{{ $supplier->id }}"
                                    data-label="{{ $supplier->name }}"
                                    data-search-text="{{ $supplier->name }}"
                                >{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        <input
                            type="text"
                            data-combobox-search
                            class="sj-ui-field__control block w-full pr-10"
                            placeholder="{{ __('Buscar armero...') }}"
                            autocomplete="off"
                            spellcheck="false"
                            role="combobox"
                            aria-expanded="false"
                            @disabled($armeros->isEmpty())
                        >
                        <button
                            type="button"
                            data-combobox-toggle
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 disabled:cursor-not-allowed disabled:opacity-50"
                            aria-label="{{ __('Mostrar armeros') }}"
                            @disabled($armeros->isEmpty())
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div data-combobox-panel class="absolute left-0 right-0 z-20 mt-1 hidden max-h-60 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl" role="listbox"></div>
                    </div>
                </div>
                <div class="wd-cform__field">
                    <label class="wd-label" for="custody-armero-description">{{ __('Descripción de lo que se envía') }} *</label>
                    <textarea id="custody-armero-description" name="description" required maxlength="1000" rows="1" class="sj-ui-field__control wd-textarea" placeholder="{{ __('Descripción de lo que se envía') }}"></textarea>
                </div>
                <div class="wd-cform__foot">
                    <p class="wd-note">{{ __('Envía el arma al taller del armero activo asignado al responsable; viaja con su munición y proveedores.') }}</p>
                    <button type="submit" class="wd-btn wd-btn--primary" @disabled($armeros->isEmpty())>{{ __('Enviar a armero') }}</button>
                </div>
            </form>
        </div>
    @endif
</div>
