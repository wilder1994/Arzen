@php
    $activeAmmoLines = $weapon->ammunitionLines ?? collect();
    $activeProviderLines = $weapon->providerLines ?? collect();
    $hasInternalAssignment = (bool) ($weapon->activePostAssignment || $weapon->activeWorkerAssignment);
    $hasActiveMaterial = $activeAmmoLines->isNotEmpty() || $activeProviderLines->isNotEmpty();
    $hasActiveAmmo = $activeAmmoLines->isNotEmpty();
    $ammoSummary = $activeAmmoLines->map(function ($line) {
        $lot = $line->lot !== '' ? ' · '.__('Lote').' '.$line->lot : '';

        return trim($line->quantity.' '.($line->brand?->name ?? '').' '.($line->caliber?->name ?? '').$lot);
    })->filter()->implode('; ');
    $providerSummary = $activeProviderLines->map(function ($line) {
        return trim($line->quantity.' '.($line->brand?->name ?? '').' '.($line->weapon_type ?? ''));
    })->filter()->implode('; ');
    $originNames = $activeAmmoLines->pluck('post.name')->merge($activeProviderLines->pluck('originPost.name'))->filter()->unique()->implode(', ');
    $ammoBrands = \App\Models\WeaponBrand::query()->where('kind', 'weapon')->active()->ordered()->get();
    $ammoCalibers = \App\Models\WeaponCaliber::query()->where('kind', 'weapon')->active()->ordered()->get();
@endphp
<div class="wd-stack" data-internal-root>
    <div class="wd-strip {{ $hasInternalAssignment ? 'wd-strip--ok' : '' }}">
        <div class="wd-strip__label">{{ __('weapons.internal_assignment_current') }}</div>

        @if ($hasInternalAssignment)
            <div class="wd-strip__value wd-strip__value--compact">
                <span>
                    <span class="wd-strip__sub">{{ __('Puesto:') }}</span>
                    {{ $weapon->activePostAssignment?->post?->name ?: '—' }}
                    @if ($weapon->activeWorkerAssignment)
                        <span class="wd-strip__sub"> · {{ __('Trabajador:') }}</span>
                        {{ $weapon->activeWorkerAssignment->worker?->name }}
                        @if ($weapon->activeWorkerAssignment->worker?->document)
                            <span class="wd-strip__sub">({{ $weapon->activeWorkerAssignment->worker->document }})</span>
                        @endif
                    @endif
                </span>
                <span>
                    <span class="wd-strip__sub">{{ __('Munición:') }}</span>
                    {{ $ammoSummary !== '' ? $ammoSummary : '—' }}
                    <span class="wd-strip__sub"> · {{ __('Proveedores:') }}</span>
                    {{ $providerSummary !== '' ? $providerSummary : '—' }}
                    @if ($originNames !== '')
                        <span class="wd-strip__sub"> · {{ __('Origen:') }} {{ $originNames }}</span>
                    @endif
                </span>
            </div>

            @if ($hasActiveMaterial)
                <div class="wd-strip__actions">
                    <button type="button" class="wd-link" data-material-open="return">{{ __('Devolver') }}</button>
                    <button type="button" class="wd-link wd-link--danger" data-material-open="writeoff">{{ __('Dar de baja') }}</button>
                    @if ($hasActiveAmmo)
                        <button type="button" class="wd-link" data-material-open="swap">{{ __('Cambiar lote') }}</button>
                    @endif
                </div>
            @else
                <p class="wd-strip__note">{{ __('Sin munición ni proveedores. Use Agregar munición o Agregar proveedores.') }}</p>
            @endif
        @else
            <div class="wd-strip__value">
                <span>{{ __('weapons.internal_assignment_none') }}</span>
            </div>
        @endif
    </div>

    @if (!$weapon->activeClientAssignment)
        <p class="wd-note wd-note--warn">{{ __('Debe asignar un cliente/responsable antes de asignar puesto o trabajador.') }}</p>
    @endif

    @if (session('replace_warning'))
        <p class="wd-note wd-note--warn">{{ session('replace_message') }}</p>
    @endif

    <div class="wd-iform">
        <form
            method="POST"
            action="{{ route('weapons.internal_assignments.store', $weapon) }}"
            class="wd-stack"
            data-has-active="{{ $hasInternalAssignment ? '1' : '0' }}"
            data-internal-assignment-form
            data-form-mode="assign"
        >
            @csrf
            <input type="hidden" name="replace" value="0">

            <div
                id="internal-assignment-form-error"
                @class([
                    'wd-flash wd-flash--danger wd-flash--inline',
                    'hidden' => ! $errors->has('assignment'),
                ])
                @if ($errors->has('assignment')) data-server-error="1" @endif
                role="alert"
            >
                {{ $errors->first('assignment') ?: $errors->first('post_id') }}
            </div>

            <p class="wd-note hidden" data-add-mode-note></p>

            <div class="wd-cols wd-cols--3">
                <div data-destination-fields>
                    <label class="wd-label" for="internal-post-search">{{ __('Puesto') }}</label>
                    <div class="relative" data-assignment-combobox data-empty-message="{{ __('No se encontraron puestos.') }}">
                        <select name="post_id" class="hidden" data-combobox-select data-internal-post-select>
                            <option value="">{{ __('Seleccione') }}</option>
                            @foreach ($posts as $post)
                                <option
                                    value="{{ $post->id }}"
                                    data-label="{{ $post->name }}"
                                    data-subtitle="{{ $post->address }}"
                                    data-search-text="{{ $post->name }} {{ $post->address }}"
                                    @selected((string) old('post_id') === (string) $post->id)
                                >{{ $post->name }}</option>
                            @endforeach
                        </select>
                        <input
                            type="text"
                            id="internal-post-search"
                            data-combobox-search
                            class="sj-ui-field__control block w-full pr-10"
                            placeholder="{{ __('Buscar puesto...') }}"
                            autocomplete="off"
                            spellcheck="false"
                            role="combobox"
                            aria-expanded="false"
                            aria-controls="internal-post-options"
                            @disabled(!$weapon->activeClientAssignment)
                        >
                        <button type="button" data-combobox-toggle class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 disabled:cursor-not-allowed disabled:opacity-50" aria-label="{{ __('Mostrar puestos') }}" @disabled(!$weapon->activeClientAssignment)>
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                        </button>
                        <div id="internal-post-options" data-combobox-panel class="absolute left-0 right-0 z-20 mt-2 hidden max-h-72 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl" role="listbox"></div>
                    </div>
                    <x-input-error :messages="$errors->get('post_id')" class="mt-2" />
                </div>

                <div data-destination-fields>
                    <label class="wd-label" for="internal-worker-search">{{ __('Trabajador') }}</label>
                    <div class="relative" data-assignment-combobox data-empty-message="{{ __('No se encontraron trabajadores.') }}">
                        <select name="worker_id" class="hidden" data-combobox-select data-internal-worker-select>
                            <option value="">{{ __('Seleccione') }}</option>
                            @foreach ($workers as $worker)
                                @php
                                    $workerRoleLabel = $worker->positionLabel();
                                    $workerSearchText = trim(implode(' ', array_filter([$worker->name, $worker->document, $workerRoleLabel])));
                                @endphp
                                <option
                                    value="{{ $worker->id }}"
                                    data-label="{{ $worker->name }}"
                                    data-subtitle="{{ $workerRoleLabel }}{{ $worker->document ? ' · '.$worker->document : '' }}"
                                    data-search-text="{{ $workerSearchText }}"
                                    @selected((string) old('worker_id') === (string) $worker->id)
                                >{{ $worker->name }} ({{ $workerRoleLabel }})</option>
                            @endforeach
                        </select>
                        <input
                            type="text"
                            id="internal-worker-search"
                            data-combobox-search
                            class="sj-ui-field__control block w-full pr-10"
                            placeholder="{{ __('Buscar trabajador...') }}"
                            autocomplete="off"
                            spellcheck="false"
                            role="combobox"
                            aria-expanded="false"
                            aria-controls="internal-worker-options"
                            @disabled(!$weapon->activeClientAssignment)
                        >
                        <button type="button" data-combobox-toggle class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 disabled:cursor-not-allowed disabled:opacity-50" aria-label="{{ __('Mostrar trabajadores') }}" @disabled(!$weapon->activeClientAssignment)>
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
                        </button>
                        <div id="internal-worker-options" data-combobox-panel class="absolute left-0 right-0 z-20 mt-2 hidden max-h-72 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl" role="listbox"></div>
                    </div>
                    <x-input-error :messages="$errors->get('worker_id')" class="mt-2" />
                </div>

                <div data-destination-fields>
                    <label class="wd-label">{{ __('Fecha de entrega') }}</label>
                    <input type="date" name="start_at" value="{{ old('start_at') }}" class="sj-ui-field__control block w-full">
                    <x-input-error :messages="$errors->get('start_at')" class="mt-2" />
                </div>

                <div data-destination-fields>
                    <label class="wd-label">{{ __('Observaciones') }}</label>
                    <input type="text" name="reason" value="{{ old('reason') }}" spellcheck="true" class="sj-ui-field__control block w-full">
                </div>

                <div data-ammo-block>
                    <span class="wd-label" data-ammo-label>{{ __('weapons.ammo_count') }}</span>
                    <button type="button" class="wd-pick" data-ammo-modal-open data-ammo-mode="assign">
                        <span class="wd-pick__action">{{ __('Seleccionar') }}</span>
                        <span class="wd-pick__summary"><i class="pf-dot" aria-hidden="true"></i><span data-ammo-summary>{{ __('Sin munición seleccionada') }}</span></span>
                    </button>
                    <div data-ammo-fields></div>
                    <x-input-error :messages="$errors->get('ammo')" class="mt-2" />
                </div>

                <div data-provider-block>
                    <span class="wd-label" data-provider-label>{{ __('Proveedores') }}</span>
                    <button type="button" class="wd-pick" data-provider-modal-open data-provider-mode="assign">
                        <span class="wd-pick__action">{{ __('Seleccionar') }}</span>
                        <span class="wd-pick__summary"><i class="pf-dot" aria-hidden="true"></i><span data-provider-summary>{{ __('Sin proveedores seleccionados') }}</span></span>
                    </button>
                    <div data-provider-fields></div>
                    <x-input-error :messages="$errors->get('providers')" class="mt-2" />
                </div>
            </div>

            <div class="wd-iform__actions">
                @if ($hasInternalAssignment)
                    <button type="button" class="wd-link" data-set-mode="add-ammo">{{ __('Agregar munición') }}</button>
                    <button type="button" class="wd-link" data-set-mode="add-providers">{{ __('Agregar proveedores') }}</button>
                    <button type="button" class="wd-link" data-set-mode="assign" data-cancel-add hidden>{{ __('Cancelar agregar') }}</button>
                    <button type="button" class="wd-link wd-link--danger" data-retire-open>{{ __('weapons.internal_assignment_retire') }}</button>
                @endif
                <button type="submit" class="wd-btn wd-btn--primary" data-primary-submit @disabled(!$weapon->activeClientAssignment)>
                    {{ $hasInternalAssignment ? __('Reemplazar') : __('Asignar') }}
                </button>
            </div>
        </form>

        <form id="add-ammo-form" method="POST" action="{{ route('weapons.internal_assignments.ammo.add', $weapon) }}" class="hidden">
            @csrf
            <div data-add-ammo-fields></div>
        </form>
        <form id="add-provider-form" method="POST" action="{{ route('weapons.internal_assignments.providers.add', $weapon) }}" class="hidden">
            @csrf
            <div data-add-provider-fields></div>
        </form>
    </div>
</div>

@if ($hasInternalAssignment && $hasActiveMaterial)
    <div id="material-return-modal" class="wd-overlay" hidden data-material-modal="return">
        <form method="POST" action="{{ route('weapons.internal_assignments.material.return', $weapon) }}" class="wd-overlay__panel wd-overlay__panel--wide" data-material-form="return">
            @csrf
            <strong>{{ __('Devolver material') }}</strong>
            <p class="wd-note">{{ __('Seleccione las filas y el armerillo de destino según sus permisos.') }}</p>
            <div class="wd-mat-table-wrap">
                <table class="wd-mat-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('Tipo') }}</th>
                            <th>{{ __('Detalle') }}</th>
                            <th>{{ __('Asignado') }}</th>
                            <th>{{ __('Cantidad') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeAmmoLines as $ammoLine)
                            <tr data-mat-row data-kind="ammo" data-id="{{ $ammoLine->id }}" data-max="{{ $ammoLine->quantity }}">
                                <td><input type="checkbox" data-mat-check checked></td>
                                <td>{{ __('Munición') }}</td>
                                <td>{{ trim(($ammoLine->brand?->name ?? '').' '.($ammoLine->caliber?->name ?? '').($ammoLine->lot !== '' ? ' · '.__('Lote').' '.$ammoLine->lot : '')) }}</td>
                                <td>{{ $ammoLine->quantity }}</td>
                                <td><input type="number" class="sj-ui-field__control" min="1" max="{{ $ammoLine->quantity }}" value="{{ $ammoLine->quantity }}" data-mat-qty></td>
                            </tr>
                        @endforeach
                        @foreach ($activeProviderLines as $providerLine)
                            <tr data-mat-row data-kind="provider" data-id="{{ $providerLine->id }}" data-max="{{ $providerLine->quantity }}">
                                <td><input type="checkbox" data-mat-check checked></td>
                                <td>{{ __('Proveedores') }}</td>
                                <td>{{ trim(($providerLine->brand?->name ?? '').' '.($providerLine->weapon_type ?? '')) }}</td>
                                <td>{{ $providerLine->quantity }}</td>
                                <td><input type="number" class="sj-ui-field__control" min="1" max="{{ $providerLine->quantity }}" value="{{ $providerLine->quantity }}" data-mat-qty></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div data-safe-picker>
                <label class="wd-label">{{ __('Armerillo de destino') }}</label>
                <input type="hidden" name="destination_post_id" value="" data-safe-id>
                <input type="search" class="sj-ui-field__control" placeholder="{{ __('Buscar armerillo...') }}" autocomplete="off" data-safe-search>
                <div class="wd-overlay__results" data-safe-results></div>
                <p class="wd-note" data-safe-selected></p>
            </div>
            <div data-material-fields></div>
            <div class="wd-iform__actions">
                <button type="button" class="wd-link" data-material-close>{{ __('Cancelar') }}</button>
                <button type="submit" class="wd-btn wd-btn--primary">{{ __('Devolver') }}</button>
            </div>
        </form>
    </div>

    <div id="material-writeoff-modal" class="wd-overlay" hidden data-material-modal="writeoff">
        <form method="POST" action="{{ route('weapons.internal_assignments.material.write_off', $weapon) }}" class="wd-overlay__panel wd-overlay__panel--wide" data-material-form="writeoff">
            @csrf
            <strong>{{ __('Dar de baja material') }}</strong>
            <p class="wd-note wd-note--warn">{{ __('Seleccione las filas a dar de baja e indique el motivo.') }}</p>
            <div class="wd-mat-table-wrap">
                <table class="wd-mat-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('Tipo') }}</th>
                            <th>{{ __('Detalle') }}</th>
                            <th>{{ __('Asignado') }}</th>
                            <th>{{ __('Cantidad') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeAmmoLines as $ammoLine)
                            <tr data-mat-row data-kind="ammo" data-id="{{ $ammoLine->id }}" data-max="{{ $ammoLine->quantity }}">
                                <td><input type="checkbox" data-mat-check checked></td>
                                <td>{{ __('Munición') }}</td>
                                <td>{{ trim(($ammoLine->brand?->name ?? '').' '.($ammoLine->caliber?->name ?? '').($ammoLine->lot !== '' ? ' · '.__('Lote').' '.$ammoLine->lot : '')) }}</td>
                                <td>{{ $ammoLine->quantity }}</td>
                                <td><input type="number" class="sj-ui-field__control" min="1" max="{{ $ammoLine->quantity }}" value="{{ $ammoLine->quantity }}" data-mat-qty></td>
                            </tr>
                        @endforeach
                        @foreach ($activeProviderLines as $providerLine)
                            <tr data-mat-row data-kind="provider" data-id="{{ $providerLine->id }}" data-max="{{ $providerLine->quantity }}">
                                <td><input type="checkbox" data-mat-check checked></td>
                                <td>{{ __('Proveedores') }}</td>
                                <td>{{ trim(($providerLine->brand?->name ?? '').' '.($providerLine->weapon_type ?? '')) }}</td>
                                <td>{{ $providerLine->quantity }}</td>
                                <td><input type="number" class="sj-ui-field__control" min="1" max="{{ $providerLine->quantity }}" value="{{ $providerLine->quantity }}" data-mat-qty></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <label class="wd-label" for="writeoff-observation">{{ __('Motivo de la baja') }}</label>
            <input type="text" id="writeoff-observation" name="observation" maxlength="500" class="sj-ui-field__control" required placeholder="{{ __('Motivo de la baja') }}" data-writeoff-observation>
            <div data-material-fields></div>
            <div class="wd-iform__actions">
                <button type="button" class="wd-link" data-material-close>{{ __('Cancelar') }}</button>
                <button type="submit" class="wd-btn wd-btn--warn">{{ __('Dar de baja') }}</button>
            </div>
        </form>
    </div>
@endif

@if ($hasInternalAssignment && $hasActiveAmmo)
    <div id="material-swap-modal" class="wd-overlay" hidden data-material-modal="swap">
        <form method="POST" action="{{ route('weapons.internal_assignments.material.swap', $weapon) }}" class="wd-overlay__panel wd-overlay__panel--wide" data-material-form="swap">
            @csrf
            <strong>{{ __('Cambiar lote de munición') }}</strong>
            <div class="wd-mat-table-wrap">
                <table class="wd-mat-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>{{ __('Detalle') }}</th>
                            <th>{{ __('Asignado') }}</th>
                            <th>{{ __('Cantidad') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeAmmoLines as $ammoLine)
                            <tr data-mat-row data-kind="ammo" data-id="{{ $ammoLine->id }}" data-max="{{ $ammoLine->quantity }}">
                                <td><input type="checkbox" data-mat-check checked></td>
                                <td>{{ trim(($ammoLine->brand?->name ?? '').' '.($ammoLine->caliber?->name ?? '').($ammoLine->lot !== '' ? ' · '.__('Lote').' '.$ammoLine->lot : '')) }}</td>
                                <td>{{ $ammoLine->quantity }}</td>
                                <td><input type="number" class="sj-ui-field__control" min="1" max="{{ $ammoLine->quantity }}" value="{{ $ammoLine->quantity }}" data-mat-qty></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="wd-mat-options">
                <span class="wd-label">{{ __('Lote actual') }}</span>
                <label class="wd-note"><input type="radio" name="old_disposition" value="return" checked data-swap-old-return> {{ __('Devolver a un armerillo') }}</label>
                <div data-swap-old-safe data-safe-picker>
                    <input type="hidden" name="old_destination_post_id" value="" data-safe-id>
                    <input type="search" class="sj-ui-field__control" placeholder="{{ __('Buscar armerillo...') }}" autocomplete="off" data-safe-search>
                    <div class="wd-overlay__results" data-safe-results></div>
                    <p class="wd-note" data-safe-selected></p>
                </div>
                <label class="wd-note"><input type="radio" name="old_disposition" value="write_off" data-swap-old-writeoff> {{ __('Dar de baja') }}</label>
                <input type="text" name="observation" maxlength="500" class="sj-ui-field__control hidden" placeholder="{{ __('Motivo de la baja') }}" data-swap-observation>
            </div>

            <div class="wd-mat-options">
                <span class="wd-label">{{ __('Material nuevo') }}</span>
                <label class="wd-note"><input type="radio" name="new_source" value="from_stock" checked data-swap-from-stock> {{ __('Descontar de un armerillo') }}</label>
                <div data-swap-stock-wrap>
                    <button type="button" class="wd-pick" data-ammo-modal-open data-ammo-mode="swap">
                        <span class="wd-pick__action">{{ __('Seleccionar stock') }}</span>
                        <span class="wd-pick__summary"><i class="pf-dot" aria-hidden="true"></i><span data-swap-stock-summary>{{ __('Sin munición seleccionada') }}</span></span>
                    </button>
                    <div data-swap-stock-fields></div>
                </div>
                <label class="wd-note"><input type="radio" name="new_source" value="receive" data-swap-receive> {{ __('Entrar a inventario y asignar') }}</label>
                <div class="wd-mat-receive hidden" data-swap-receive-wrap>
                    <div class="wd-cols wd-cols--3">
                        <div>
                            <label class="wd-label">{{ __('Marca') }}</label>
                            <select name="receive[brand_id]" class="sj-ui-field__control" data-receive-brand>
                                <option value="">{{ __('Seleccione') }}</option>
                                @foreach ($ammoBrands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="wd-label">{{ __('Calibre') }}</label>
                            <select name="receive[caliber_id]" class="sj-ui-field__control" data-receive-caliber>
                                <option value="">{{ __('Seleccione') }}</option>
                                @foreach ($ammoCalibers as $caliber)
                                    <option value="{{ $caliber->id }}">{{ $caliber->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="wd-label">{{ __('Lote') }}</label>
                            <input type="text" name="receive[lot]" class="sj-ui-field__control" maxlength="100" data-receive-lot>
                        </div>
                        <div>
                            <label class="wd-label">{{ __('Cantidad') }}</label>
                            <input type="number" name="receive[quantity]" class="sj-ui-field__control" min="1" value="1" data-receive-qty>
                        </div>
                    </div>
                    <div data-safe-picker data-receive-safe>
                        <label class="wd-label">{{ __('Armerillo de ingreso') }}</label>
                        <input type="hidden" name="receive[post_id]" value="" data-safe-id>
                        <input type="search" class="sj-ui-field__control" placeholder="{{ __('Buscar armerillo...') }}" autocomplete="off" data-safe-search>
                        <div class="wd-overlay__results" data-safe-results></div>
                        <p class="wd-note" data-safe-selected></p>
                    </div>
                </div>
            </div>

            <div data-material-fields></div>
            <div class="wd-iform__actions">
                <button type="button" class="wd-link" data-material-close>{{ __('Cancelar') }}</button>
                <button type="submit" class="wd-btn wd-btn--primary">{{ __('Cambiar lote') }}</button>
            </div>
        </form>
    </div>
@endif

@if ($hasInternalAssignment)
    <div id="retire-assignment-modal" class="wd-overlay" hidden>
        <form
            method="POST"
            action="{{ route('weapons.internal_assignments.retire', $weapon) }}"
            class="wd-overlay__panel"
            data-retire-form
        >
            @csrf
            @method('PATCH')
            <strong>{{ __('Retirar asignación') }}</strong>
            @if ($hasActiveMaterial)
                <p class="wd-note wd-note--warn">{{ __('Antes de retirar la asignación, indique qué hacer con la munición y los proveedores.') }}</p>
                <label class="wd-note">
                    <input type="radio" name="material_disposition" value="return" required checked data-retire-return>
                    {{ __('Devolver a un armerillo') }}
                </label>
                <div data-retire-safe-wrap data-safe-picker>
                    <label class="wd-label" for="retire-safe-search">{{ __('Armerillo de destino') }}</label>
                    <input type="hidden" name="destination_post_id" value="" data-safe-id data-retire-safe-id>
                    <input type="search" id="retire-safe-search" class="sj-ui-field__control" placeholder="{{ __('Buscar armerillo...') }}" autocomplete="off" data-safe-search data-retire-safe-search>
                    <div data-safe-results data-retire-safe-results class="wd-overlay__results"></div>
                    <p class="wd-note" data-safe-selected data-retire-safe-selected></p>
                </div>
                <label class="wd-note">
                    <input type="radio" name="material_disposition" value="write_off" required data-retire-writeoff>
                    {{ __('Dar de baja (pérdida o cambio)') }}
                </label>
                <input type="text" name="observation" maxlength="500" class="sj-ui-field__control hidden" placeholder="{{ __('Motivo de la baja') }}" data-retire-observation>
            @endif
            <div class="wd-iform__actions">
                <button type="button" class="wd-link" data-retire-close>{{ __('Cancelar') }}</button>
                <button type="submit" class="wd-btn wd-btn--warn">{{ __('Confirmar retiro') }}</button>
            </div>
        </form>
    </div>
@endif

@php
    $internalLocationModal = session('internal_assignment_location_modal');
@endphp
@if ($internalLocationModal)
    <x-modal name="internal-assignment-location" :show="true" maxWidth="md" variant="pf" focusable>
        <div class="pf-modal__header">
            <h3 class="pf-modal__title">{{ __('Atención') }}</h3>
            <button type="button" class="pf-modal__close" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'internal-assignment-location' }))" aria-label="{{ __('Cerrar') }}">&times;</button>
        </div>
        <div class="pf-modal__body">
            <p class="pf-modal__note" style="font-size: .75rem; color: var(--pf-text);">
                @if (($internalLocationModal['kind'] ?? '') === 'post')
                    {{ __('weapons.internal_location_post_missing') }}
                    @if (! empty($internalLocationModal['name']))
                        <span class="mt-2 block font-semibold">{{ $internalLocationModal['name'] }}</span>
                    @endif
                @else
                    {{ __('weapons.internal_location_client_missing') }}
                    @if (! empty($internalLocationModal['name']))
                        <span class="mt-2 block font-semibold">{{ $internalLocationModal['name'] }}</span>
                    @endif
                @endif
            </p>
        </div>
        <div class="pf-modal__footer">
            <span></span>
            <span class="pf-modal__actions">
                <button type="button" class="pf-btn" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'internal-assignment-location' }))">{{ __('Cancelar') }}</button>
                <a href="{{ $internalLocationModal['edit_url'] ?? '#' }}" class="pf-btn pf-btn--primary">{{ __('weapons.assign_location') }}</a>
            </span>
        </div>
    </x-modal>
@endif

<style>
    .wd-strip__value--compact { display: grid; gap: 0.15rem 0.75rem; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1.4fr); }
    .wd-strip__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem 0.75rem; margin-top: 0.35rem; }
    .wd-overlay { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; background: rgba(15, 23, 42, .45); padding: 1rem; }
    .wd-overlay[hidden] { display: none !important; }
    .wd-overlay__panel { width: min(28rem, 100%); background: #fff; border-radius: 0.75rem; padding: 1rem; display: grid; gap: 0.6rem; max-height: calc(100vh - 2rem); overflow: auto; }
    .wd-overlay__panel--wide { width: min(42rem, 100%); }
    .wd-overlay__results { display: grid; gap: 0.25rem; max-height: 10rem; overflow: auto; }
    .wd-mat-table-wrap { overflow: auto; max-height: 14rem; border: 1px solid var(--pf-line, #e2e8f0); border-radius: 0.5rem; }
    .wd-mat-table { width: 100%; border-collapse: collapse; font-size: 0.75rem; }
    .wd-mat-table th, .wd-mat-table td { padding: 0.4rem 0.5rem; border-bottom: 1px solid var(--pf-line, #e2e8f0); text-align: left; vertical-align: middle; }
    .wd-mat-table th { color: var(--pf-text-3, #64748b); font-weight: 500; }
    .wd-mat-table input[type="number"] { width: 4.5rem; }
    .wd-mat-options { display: grid; gap: 0.35rem; }
    .wd-mat-receive { display: grid; gap: 0.5rem; }
    .wd-mat-receive.hidden { display: none !important; }
    #ammo-caliber-alert[hidden], #ammo-picker[hidden], #provider-picker[hidden] { display: none !important; }
    #ammo-caliber-alert { position: fixed; inset: 0; z-index: 90; display: grid; place-items: center; pointer-events: none; }
    #ammo-picker, #provider-picker { position: fixed; inset: 0; z-index: 85; display: grid; place-items: center; background: rgba(15, 23, 42, .45); }
    @media (max-width: 720px) {
        .wd-strip__value--compact { grid-template-columns: 1fr; }
    }
</style>

<div id="ammo-caliber-alert" hidden>
    <div style="background:#7f1d1d;color:#fff;padding:1rem 1.4rem;border-radius:0.8rem;font-weight:700;">{{ __('Esta arma no puede usar esta munición') }}</div>
</div>
<div id="ammo-picker" hidden>
    <div style="width:min(42rem,calc(100% - 2rem));background:#fff;border-radius:0.9rem;padding:1rem;display:grid;gap:0.6rem;">
        <strong>{{ __('Munición del armerillo') }}</strong>
        <input type="search" id="ammo-safe-search" class="sj-ui-field__control" placeholder="{{ __('Buscar armerillo') }}" autocomplete="off">
        <div id="ammo-safe-results"></div>
        <div id="ammo-stock-wrap" hidden style="max-height:22rem;overflow:auto;">
            <table class="w-full text-sm">
                <thead><tr><th>{{ __('Disponible') }}</th><th>{{ __('Marca') }}</th><th>{{ __('Calibre') }}</th><th>{{ __('Lote') }}</th><th>{{ __('Cantidad') }}</th></tr></thead>
                <tbody id="ammo-stock-rows"></tbody>
            </table>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:0.6rem;">
            <button type="button" class="sj-ui-link" id="ammo-picker-cancel">{{ __('Cancelar') }}</button>
            <button type="button" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm" id="ammo-picker-apply">{{ __('Usar esta munición') }}</button>
        </div>
    </div>
</div>
<div id="provider-picker" hidden>
    <div style="width:min(42rem,calc(100% - 2rem));background:#fff;border-radius:0.9rem;padding:1rem;display:grid;gap:0.6rem;">
        <strong>{{ __('Proveedores del armerillo') }}</strong>
        <input type="search" id="provider-safe-search" class="sj-ui-field__control" placeholder="{{ __('Buscar armerillo') }}" autocomplete="off">
        <div id="provider-safe-results"></div>
        <div id="provider-stock-wrap" hidden style="max-height:22rem;overflow:auto;">
            <table class="w-full text-sm">
                <thead><tr><th>{{ __('Disponible') }}</th><th>{{ __('Marca') }}</th><th>{{ __('Tipo') }}</th><th>{{ __('Cantidad') }}</th></tr></thead>
                <tbody id="provider-stock-rows"></tbody>
            </table>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:0.6rem;">
            <button type="button" class="sj-ui-link" id="provider-picker-cancel">{{ __('Cancelar') }}</button>
            <button type="button" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm" id="provider-picker-apply">{{ __('Usar estos proveedores') }}</button>
        </div>
    </div>
</div>

<script>
(() => {
    const root = document.querySelector('[data-internal-root]');
    const form = document.querySelector('[data-internal-assignment-form]');
    const searchUrl = @js(route('armerillos.search'));
    const labels = {
        assign: @js($hasInternalAssignment ? __('Reemplazar') : __('Asignar')),
        addAmmo: @js(__('Agregar munición')),
        addProviders: @js(__('Agregar proveedores')),
        ammo: @js(__('weapons.ammo_count')),
        ammoAdd: @js(__('Munición a agregar')),
        providers: @js(__('Proveedores')),
        providersAdd: @js(__('Proveedores a agregar')),
        addAmmoNote: @js(__('Modo agregar munición: el botón principal suma al arma sin cambiar el destino.')),
        addProvidersNote: @js(__('Modo agregar proveedores: el botón principal suma al arma sin cambiar el destino.')),
        confirmAssign: @js(__('¿Asignar el arma con el destino y el material seleccionado?')),
        confirmReplace: @js(__('weapons.internal_assignment_replace_confirm')),
        confirmAddAmmo: @js(__('¿Agregar la munición seleccionada al arma sin cambiar el destino?')),
        confirmAddProviders: @js(__('¿Agregar los proveedores seleccionados al arma sin cambiar el destino?')),
        needSafe: @js(__('Seleccione el armerillo de destino.')),
        needRows: @js(__('Seleccione al menos una fila.')),
        needObs: @js(__('Indique el motivo de la baja.')),
        needStock: @js(__('Seleccione la munición nueva desde un armerillo.')),
        needReceive: @js(__('Complete marca, calibre, cantidad y armerillo de ingreso.')),
        confirmReturn: @js(__('¿Devolver el material seleccionado al armerillo?')),
        confirmWriteOff: @js(__('¿Dar de baja el material seleccionado?')),
        confirmSwap: @js(__('¿Confirmar el cambio de lote de munición?')),
        confirmRetire: @js(__('¿Confirmar el retiro de la asignación interna?')),
        confirmRetireMaterial: @js(__('¿Retirar la asignación y aplicar la disposición del material?')),
        noStock: @js(__('Sin munición seleccionada')),
    };

    const ask = (text, options = {}) => {
        if (window.ArzenConfirm?.ask) {
            return window.ArzenConfirm.ask(text, options);
        }
        return Promise.resolve(window.confirm(text));
    };

    const bindSafePicker = (picker) => {
        if (!picker || picker.dataset.bound === '1') return;
        picker.dataset.bound = '1';
        const search = picker.querySelector('[data-safe-search]');
        const results = picker.querySelector('[data-safe-results]');
        const safeId = picker.querySelector('[data-safe-id]');
        const selected = picker.querySelector('[data-safe-selected]');
        let timer = null;
        search?.addEventListener('input', () => {
            clearTimeout(timer);
            if (safeId) safeId.value = '';
            if (selected) selected.textContent = '';
            timer = setTimeout(() => {
                fetch(searchUrl + '?q=' + encodeURIComponent(search.value), { headers: { Accept: 'application/json' } })
                    .then((r) => r.json())
                    .then((rows) => {
                        if (!results) return;
                        results.innerHTML = '';
                        rows.forEach((row) => {
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'sj-ui-link';
                            button.textContent = row.name + (row.installation ? ' · ' + row.installation : '');
                            button.addEventListener('click', () => {
                                if (safeId) safeId.value = String(row.id);
                                if (selected) selected.textContent = button.textContent;
                                search.value = row.name;
                                results.innerHTML = '';
                            });
                            results.appendChild(button);
                        });
                    });
            }, 200);
        });
    };

    document.querySelectorAll('[data-safe-picker]').forEach(bindSafePicker);

    const collectRows = (formEl) => {
        const ammo = [];
        const providers = [];
        formEl.querySelectorAll('[data-mat-row]').forEach((row) => {
            const check = row.querySelector('[data-mat-check]');
            if (!check?.checked) return;
            const qtyInput = row.querySelector('[data-mat-qty]');
            const max = Number(row.getAttribute('data-max') || 0);
            let quantity = Math.min(Math.max(Number(qtyInput?.value || 0), 1), max);
            if (qtyInput) qtyInput.value = String(quantity);
            const payload = { id: Number(row.getAttribute('data-id')), quantity };
            if (row.getAttribute('data-kind') === 'ammo') ammo.push(payload);
            else providers.push(payload);
        });
        return { ammo, providers };
    };

    const fillMaterialFields = (formEl, ammo, providers) => {
        const box = formEl.querySelector('[data-material-fields]');
        if (!box) return;
        box.innerHTML = '';
        ammo.forEach((row, index) => {
            box.insertAdjacentHTML('beforeend', `<input type="hidden" name="ammo_lines[${index}][id]" value="${row.id}"><input type="hidden" name="ammo_lines[${index}][quantity]" value="${row.quantity}">`);
        });
        providers.forEach((row, index) => {
            box.insertAdjacentHTML('beforeend', `<input type="hidden" name="provider_lines[${index}][id]" value="${row.id}"><input type="hidden" name="provider_lines[${index}][quantity]" value="${row.quantity}">`);
        });
    };

    const openMaterialModal = (kind) => {
        const modal = document.querySelector(`[data-material-modal="${kind}"]`);
        if (modal) modal.hidden = false;
    };
    const closeMaterialModal = (modal) => {
        if (modal) modal.hidden = true;
    };

    document.querySelectorAll('[data-material-open]').forEach((button) => {
        button.addEventListener('click', () => openMaterialModal(button.getAttribute('data-material-open')));
    });
    document.querySelectorAll('[data-material-close]').forEach((button) => {
        button.addEventListener('click', () => closeMaterialModal(button.closest('[data-material-modal]')));
    });

    document.querySelectorAll('[data-material-form]').forEach((formEl) => {
        formEl.addEventListener('submit', (event) => {
            if (formEl.dataset.confirmed === '1') {
                delete formEl.dataset.confirmed;
                return;
            }
            event.preventDefault();
            const kind = formEl.getAttribute('data-material-form');
            const { ammo, providers } = collectRows(formEl);

            if (kind === 'return') {
                if (!ammo.length && !providers.length) {
                    ask(labels.needRows, { tone: 'danger' });
                    return;
                }
                const safeId = formEl.querySelector('[data-safe-id]');
                if (!safeId?.value) {
                    formEl.querySelector('[data-safe-search]')?.focus();
                    const selected = formEl.querySelector('[data-safe-selected]');
                    if (selected) selected.textContent = labels.needSafe;
                    return;
                }
                fillMaterialFields(formEl, ammo, providers);
                ask(labels.confirmReturn).then((ok) => {
                    if (!ok) return;
                    formEl.dataset.confirmed = '1';
                    formEl.requestSubmit();
                });
                return;
            }

            if (kind === 'writeoff') {
                if (!ammo.length && !providers.length) {
                    ask(labels.needRows, { tone: 'danger' });
                    return;
                }
                const obs = formEl.querySelector('[data-writeoff-observation]');
                if (!String(obs?.value || '').trim()) {
                    obs?.focus();
                    ask(labels.needObs, { tone: 'danger' });
                    return;
                }
                fillMaterialFields(formEl, ammo, providers);
                ask(labels.confirmWriteOff, { tone: 'danger' }).then((ok) => {
                    if (!ok) return;
                    formEl.dataset.confirmed = '1';
                    formEl.requestSubmit();
                });
                return;
            }

            if (kind === 'swap') {
                if (!ammo.length) {
                    ask(labels.needRows, { tone: 'danger' });
                    return;
                }
                const returning = formEl.querySelector('[data-swap-old-return]')?.checked;
                const writingOff = formEl.querySelector('[data-swap-old-writeoff]')?.checked;
                if (returning) {
                    const safeId = formEl.querySelector('[data-swap-old-safe] [data-safe-id]');
                    if (!safeId?.value) {
                        formEl.querySelector('[data-swap-old-safe] [data-safe-search]')?.focus();
                        const selected = formEl.querySelector('[data-swap-old-safe] [data-safe-selected]');
                        if (selected) selected.textContent = labels.needSafe;
                        return;
                    }
                }
                if (writingOff) {
                    const obs = formEl.querySelector('[data-swap-observation]');
                    if (!String(obs?.value || '').trim()) {
                        obs?.classList.remove('hidden');
                        obs?.focus();
                        ask(labels.needObs, { tone: 'danger' });
                        return;
                    }
                }
                const fromStock = formEl.querySelector('[data-swap-from-stock]')?.checked;
                if (fromStock) {
                    const stockBox = formEl.querySelector('[data-swap-stock-fields]');
                    if (!stockBox?.innerHTML.trim()) {
                        ask(labels.needStock, { tone: 'danger' });
                        return;
                    }
                } else {
                    const brand = formEl.querySelector('[data-receive-brand]')?.value;
                    const caliber = formEl.querySelector('[data-receive-caliber]')?.value;
                    const qty = Number(formEl.querySelector('[data-receive-qty]')?.value || 0);
                    const postId = formEl.querySelector('[data-receive-safe] [data-safe-id]')?.value;
                    if (!brand || !caliber || qty < 1 || !postId) {
                        ask(labels.needReceive, { tone: 'danger' });
                        return;
                    }
                }
                fillMaterialFields(formEl, ammo, []);
                ask(labels.confirmSwap).then((ok) => {
                    if (!ok) return;
                    formEl.dataset.confirmed = '1';
                    formEl.requestSubmit();
                });
            }
        });
    });

    const syncSwapFields = () => {
        const swapForm = document.querySelector('[data-material-form="swap"]');
        if (!swapForm) return;
        const returning = swapForm.querySelector('[data-swap-old-return]')?.checked;
        const oldSafe = swapForm.querySelector('[data-swap-old-safe]');
        const obs = swapForm.querySelector('[data-swap-observation]');
        if (oldSafe) oldSafe.hidden = !returning;
        if (obs) {
            obs.classList.toggle('hidden', Boolean(returning));
            obs.required = !returning;
            if (returning) obs.value = '';
        }
        const fromStock = swapForm.querySelector('[data-swap-from-stock]')?.checked;
        const stockWrap = swapForm.querySelector('[data-swap-stock-wrap]');
        const receiveWrap = swapForm.querySelector('[data-swap-receive-wrap]');
        if (stockWrap) stockWrap.hidden = !fromStock;
        if (receiveWrap) receiveWrap.classList.toggle('hidden', Boolean(fromStock));
    };
    document.querySelectorAll('[data-swap-old-return], [data-swap-old-writeoff], [data-swap-from-stock], [data-swap-receive]').forEach((input) => {
        input.addEventListener('change', syncSwapFields);
    });
    syncSwapFields();

    const setMode = (mode) => {
        if (!form) return;
        form.dataset.formMode = mode;
        const note = form.querySelector('[data-add-mode-note]');
        const cancel = form.querySelector('[data-cancel-add]');
        const primary = form.querySelector('[data-primary-submit]');
        const ammoLabel = form.querySelector('[data-ammo-label]');
        const providerLabel = form.querySelector('[data-provider-label]');
        const destinationFields = form.querySelectorAll('[data-destination-fields]');
        const isAdd = mode === 'add-ammo' || mode === 'add-providers';
        destinationFields.forEach((el) => { el.hidden = isAdd; });
        const ammoBlock = form.querySelector('[data-ammo-block]');
        const providerBlock = form.querySelector('[data-provider-block]');
        if (ammoBlock) ammoBlock.hidden = mode === 'add-providers';
        if (providerBlock) providerBlock.hidden = mode === 'add-ammo';
        if (cancel) cancel.hidden = !isAdd;
        if (primary) {
            primary.textContent = mode === 'add-ammo' ? labels.addAmmo : (mode === 'add-providers' ? labels.addProviders : labels.assign);
        }
        if (ammoLabel) ammoLabel.textContent = mode === 'add-ammo' ? labels.ammoAdd : labels.ammo;
        if (providerLabel) providerLabel.textContent = mode === 'add-providers' ? labels.providersAdd : labels.providers;
        if (note) {
            note.classList.toggle('hidden', !isAdd);
            note.textContent = mode === 'add-ammo' ? labels.addAmmoNote : (mode === 'add-providers' ? labels.addProvidersNote : '');
        }
        form.querySelector('[data-ammo-modal-open]')?.setAttribute('data-ammo-mode', mode === 'add-ammo' ? 'add' : 'assign');
        form.querySelector('[data-provider-modal-open]')?.setAttribute('data-provider-mode', mode === 'add-providers' ? 'add' : 'assign');
    };

    root?.querySelectorAll('[data-set-mode]').forEach((button) => {
        button.addEventListener('click', () => setMode(button.getAttribute('data-set-mode') || 'assign'));
    });

    if (form) {
        const errorBox = document.getElementById('internal-assignment-form-error');
        const postSelect = form.querySelector('[data-internal-post-select]');
        const workerSelect = form.querySelector('[data-internal-worker-select]');
        const requiredMessage = @json(__('weapons.internal_assignment_requires_post_or_worker'));
        const hasSelection = () => Boolean(postSelect?.value || workerSelect?.value);
        const hideRequiredError = () => {
            if (!errorBox || errorBox.dataset.serverError === '1') return;
            errorBox.classList.add('hidden');
            errorBox.textContent = '';
        };
        const showRequiredError = () => {
            if (!errorBox) return;
            errorBox.textContent = requiredMessage;
            errorBox.classList.remove('hidden');
            document.getElementById('internal-post-search')?.focus();
        };

        postSelect?.addEventListener('change', hideRequiredError);
        workerSelect?.addEventListener('change', hideRequiredError);
        form.addEventListener('assignment-combobox:change', hideRequiredError);

        form.addEventListener('submit', (event) => {
            const mode = form.dataset.formMode || 'assign';
            if (mode === 'add-ammo') {
                event.preventDefault();
                const addForm = document.getElementById('add-ammo-form');
                const source = form.querySelector('[data-ammo-fields]');
                const target = addForm?.querySelector('[data-add-ammo-fields]');
                if (!source || !target || !source.innerHTML.trim()) {
                    form.querySelector('[data-ammo-modal-open]')?.click();
                    return;
                }
                target.innerHTML = source.innerHTML;
                ask(labels.confirmAddAmmo).then((ok) => { if (ok) addForm.requestSubmit(); });
                return;
            }
            if (mode === 'add-providers') {
                event.preventDefault();
                const addForm = document.getElementById('add-provider-form');
                const source = form.querySelector('[data-provider-fields]');
                const target = addForm?.querySelector('[data-add-provider-fields]');
                if (!source || !target || !source.innerHTML.trim()) {
                    form.querySelector('[data-provider-modal-open]')?.click();
                    return;
                }
                target.innerHTML = source.innerHTML;
                ask(labels.confirmAddProviders).then((ok) => { if (ok) addForm.requestSubmit(); });
                return;
            }

            if (!hasSelection()) {
                event.preventDefault();
                showRequiredError();
                return;
            }
            hideRequiredError();

            const hasActive = form.dataset.hasActive === '1';
            const replaceInput = form.querySelector('input[name="replace"]');
            if (form.dataset.replaceConfirmed === '1') {
                delete form.dataset.replaceConfirmed;
                if (replaceInput) replaceInput.value = '1';
                return;
            }

            event.preventDefault();
            const message = hasActive ? labels.confirmReplace : labels.confirmAssign;
            ask(message, { tone: hasActive ? 'danger' : '' }).then((accepted) => {
                if (!accepted) return;
                if (replaceInput) replaceInput.value = hasActive ? '1' : '0';
                form.dataset.replaceConfirmed = '1';
                form.requestSubmit();
            });
        });
    }

    const retireModal = document.getElementById('retire-assignment-modal');
    const retireForm = retireModal?.querySelector('[data-retire-form]');
    document.querySelector('[data-retire-open]')?.addEventListener('click', () => {
        if (retireModal) retireModal.hidden = false;
    });
    document.querySelector('[data-retire-close]')?.addEventListener('click', () => {
        if (retireModal) retireModal.hidden = true;
    });

    const syncRetireFields = () => {
        if (!retireForm) return;
        const returning = retireForm.querySelector('[data-retire-return]')?.checked;
        const wrap = retireForm.querySelector('[data-retire-safe-wrap]');
        const obs = retireForm.querySelector('[data-retire-observation]');
        if (wrap) wrap.hidden = !returning;
        if (obs) {
            obs.classList.toggle('hidden', Boolean(returning));
            obs.required = !returning;
            if (returning) obs.value = '';
        }
    };
    retireForm?.querySelectorAll('input[name="material_disposition"]').forEach((input) => {
        input.addEventListener('change', syncRetireFields);
    });
    syncRetireFields();

    retireForm?.addEventListener('submit', (event) => {
        if (retireForm.dataset.confirmed === '1') {
            delete retireForm.dataset.confirmed;
            return;
        }
        event.preventDefault();
        const hasMaterialFields = Boolean(retireForm.querySelector('[data-retire-return]'));
        if (hasMaterialFields) {
            const returning = retireForm.querySelector('[data-retire-return]')?.checked;
            const writingOff = retireForm.querySelector('[data-retire-writeoff]')?.checked;
            const safeId = retireForm.querySelector('[data-retire-safe-id]');
            if (returning && !safeId?.value) {
                retireForm.querySelector('[data-retire-safe-search]')?.focus();
                const selected = retireForm.querySelector('[data-retire-safe-selected]');
                if (selected) selected.textContent = labels.needSafe;
                return;
            }
            if (writingOff) {
                const obs = retireForm.querySelector('[data-retire-observation]');
                if (obs && !String(obs.value || '').trim()) {
                    obs.classList.remove('hidden');
                    obs.focus();
                    return;
                }
            }
        }
        ask(hasMaterialFields ? labels.confirmRetireMaterial : labels.confirmRetire, { tone: 'danger' }).then((ok) => {
            if (!ok) return;
            retireForm.dataset.confirmed = '1';
            retireForm.requestSubmit();
        });
    });

    const weaponCaliber = @js(\App\Models\WeaponCaliber::catalogKey((string) $weapon->caliber));
    const ammoFields = document.querySelector('[data-ammo-fields]');
    const ammoSummary = document.querySelector('[data-ammo-summary]');
    const addAmmoFields = document.querySelector('[data-add-ammo-fields]');
    const swapStockFields = document.querySelector('[data-swap-stock-fields]');
    const swapStockSummary = document.querySelector('[data-swap-stock-summary]');
    const ammoModal = document.getElementById('ammo-picker');
    const alertBox = document.getElementById('ammo-caliber-alert');
    const ammoChosen = new Map();
    let ammoMode = 'assign';
    let alertTimer = null;
    const rejectCaliber = () => {
        alertBox.hidden = false;
        clearTimeout(alertTimer);
        alertTimer = setTimeout(() => { alertBox.hidden = true; }, 3000);
    };

    document.querySelectorAll('[data-ammo-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
            ammoMode = button.getAttribute('data-ammo-mode') || (form?.dataset.formMode === 'add-ammo' ? 'add' : 'assign');
            ammoModal.hidden = false;
        });
    });
    document.getElementById('ammo-picker-cancel')?.addEventListener('click', () => { ammoModal.hidden = true; });

    const renderAmmo = () => {
        const target = ammoMode === 'add'
            ? addAmmoFields
            : (ammoMode === 'swap' ? swapStockFields : ammoFields);
        if (!target) return;
        target.innerHTML = '';
        const parts = [];
        let index = 0;
        ammoChosen.forEach((row) => {
            if (!row.quantity) return;
            target.insertAdjacentHTML('beforeend', `<input type="hidden" name="lines[${index}][stock_id]" value="${row.id}"><input type="hidden" name="lines[${index}][quantity]" value="${row.quantity}">`);
            parts.push(`${row.quantity} ${row.brand} ${row.caliber}`);
            index += 1;
        });
        const summaryText = parts.length ? parts.join(', ') : labels.noStock;
        if (ammoMode === 'swap' && swapStockSummary) {
            swapStockSummary.textContent = summaryText;
        }
        if (ammoMode === 'assign' && ammoSummary) {
            ammoSummary.textContent = summaryText;
        }
        if (ammoMode === 'add') {
            if (ammoFields) ammoFields.innerHTML = target.innerHTML;
            if (ammoSummary) ammoSummary.textContent = summaryText;
        }
    };

    document.getElementById('ammo-safe-search')?.addEventListener('input', (event) => {
        clearTimeout(event.target._t);
        event.target._t = setTimeout(() => {
            fetch(searchUrl + '?q=' + encodeURIComponent(event.target.value), { headers: { Accept: 'application/json' } })
                .then((r) => r.json())
                .then((rows) => {
                    const results = document.getElementById('ammo-safe-results');
                    results.innerHTML = '';
                    rows.forEach((row) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'sj-ui-link';
                        button.textContent = row.name + (row.installation ? ' · ' + row.installation : '');
                        button.addEventListener('click', () => {
                            fetch(@js(url('/armerillos')) + '/' + row.id + '/municion', { headers: { Accept: 'application/json' } })
                                .then((r) => r.json())
                                .then((stocks) => {
                                    const body = document.getElementById('ammo-stock-rows');
                                    body.innerHTML = '';
                                    stocks.forEach((stock) => {
                                        const tr = document.createElement('tr');
                                        const input = document.createElement('input');
                                        input.type = 'number';
                                        input.min = '0';
                                        input.max = String(stock.quantity);
                                        input.value = ammoChosen.get(stock.id)?.quantity || '';
                                        input.className = 'sj-ui-field__control';
                                        input.addEventListener('input', () => {
                                            const key = (stock.caliber || '').toLocaleLowerCase().trim().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[\s\-_.]+/g, '');
                                            if (input.value && key !== weaponCaliber) {
                                                input.value = '';
                                                rejectCaliber();
                                                return;
                                            }
                                            const quantity = Math.min(Number(input.value || 0), Number(stock.quantity));
                                            if (quantity > 0) ammoChosen.set(stock.id, { ...stock, quantity });
                                            else ammoChosen.delete(stock.id);
                                        });
                                        [stock.quantity, stock.brand, stock.caliber, stock.lot || '—'].forEach((value) => {
                                            const td = document.createElement('td');
                                            td.textContent = value;
                                            tr.appendChild(td);
                                        });
                                        const td = document.createElement('td');
                                        td.appendChild(input);
                                        tr.appendChild(td);
                                        body.appendChild(tr);
                                    });
                                    document.getElementById('ammo-stock-wrap').hidden = false;
                                });
                        });
                        results.appendChild(button);
                    });
                });
        }, 200);
    });

    document.getElementById('ammo-picker-apply')?.addEventListener('click', () => {
        renderAmmo();
        ammoModal.hidden = true;
        if (ammoMode === 'add') {
            const addForm = document.getElementById('add-ammo-form');
            ask(labels.confirmAddAmmo).then((ok) => { if (ok) addForm?.requestSubmit(); });
        }
    });

    const providerFields = document.querySelector('[data-provider-fields]');
    const providerSummary = document.querySelector('[data-provider-summary]');
    const addProviderFields = document.querySelector('[data-add-provider-fields]');
    const providerModal = document.getElementById('provider-picker');
    const providerChosen = new Map();
    let providerMode = 'assign';

    document.querySelectorAll('[data-provider-modal-open]').forEach((button) => {
        button.addEventListener('click', () => {
            providerMode = form?.dataset.formMode === 'add-providers' ? 'add' : 'assign';
            providerModal.hidden = false;
        });
    });
    document.getElementById('provider-picker-cancel')?.addEventListener('click', () => { providerModal.hidden = true; });

    const renderProviders = () => {
        const target = providerMode === 'add' ? addProviderFields : providerFields;
        if (!target) return;
        target.innerHTML = '';
        const parts = [];
        let index = 0;
        providerChosen.forEach((row) => {
            if (!row.quantity) return;
            target.insertAdjacentHTML('beforeend', `<input type="hidden" name="provider_lines[${index}][stock_id]" value="${row.id}"><input type="hidden" name="provider_lines[${index}][quantity]" value="${row.quantity}">`);
            parts.push(`${row.quantity} ${row.brand} ${row.weapon_type}`);
            index += 1;
        });
        if (providerSummary) providerSummary.textContent = parts.length ? parts.join(', ') : @js(__('Sin proveedores seleccionados'));
        if (providerMode === 'add' && providerFields) providerFields.innerHTML = target.innerHTML;
    };

    document.getElementById('provider-safe-search')?.addEventListener('input', (event) => {
        clearTimeout(event.target._t);
        event.target._t = setTimeout(() => {
            fetch(searchUrl + '?q=' + encodeURIComponent(event.target.value), { headers: { Accept: 'application/json' } })
                .then((r) => r.json())
                .then((rows) => {
                    const results = document.getElementById('provider-safe-results');
                    results.innerHTML = '';
                    rows.forEach((row) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'sj-ui-link';
                        button.textContent = row.name + (row.installation ? ' · ' + row.installation : '');
                        button.addEventListener('click', () => {
                            fetch(@js(url('/armerillos')) + '/' + row.id + '/proveedores', { headers: { Accept: 'application/json' } })
                                .then((r) => r.json())
                                .then((stocks) => {
                                    const body = document.getElementById('provider-stock-rows');
                                    body.innerHTML = '';
                                    stocks.forEach((stock) => {
                                        const tr = document.createElement('tr');
                                        const input = document.createElement('input');
                                        input.type = 'number';
                                        input.min = '0';
                                        input.max = String(stock.quantity);
                                        input.value = providerChosen.get(stock.id)?.quantity || '';
                                        input.className = 'sj-ui-field__control';
                                        input.addEventListener('input', () => {
                                            const quantity = Math.min(Number(input.value || 0), Number(stock.quantity));
                                            if (quantity > 0) providerChosen.set(stock.id, { ...stock, quantity });
                                            else providerChosen.delete(stock.id);
                                        });
                                        [stock.quantity, stock.brand, stock.weapon_type].forEach((value) => {
                                            const td = document.createElement('td');
                                            td.textContent = value;
                                            tr.appendChild(td);
                                        });
                                        const td = document.createElement('td');
                                        td.appendChild(input);
                                        tr.appendChild(td);
                                        body.appendChild(tr);
                                    });
                                    document.getElementById('provider-stock-wrap').hidden = false;
                                });
                        });
                        results.appendChild(button);
                    });
                });
        }, 200);
    });

    document.getElementById('provider-picker-apply')?.addEventListener('click', () => {
        renderProviders();
        providerModal.hidden = true;
        if (providerMode === 'add') {
            const addForm = document.getElementById('add-provider-form');
            ask(labels.confirmAddProviders).then((ok) => { if (ok) addForm?.requestSubmit(); });
        }
    });
})();
</script>
