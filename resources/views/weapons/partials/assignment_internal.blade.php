<div class="space-y-4">
    <!-- Current Assignment Status -->
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <div class="text-xs font-semibold text-gray-500 mb-2">{{ __('weapons.internal_assignment_current') }}</div>
        <div class="sj-type-section text-gray-900 space-y-1">
            @if ($weapon->activePostAssignment || $weapon->activeWorkerAssignment)
                @if ($weapon->activeWorkerAssignment)
                    <div>{{ __('Trabajador:') }} {{ $weapon->activeWorkerAssignment->worker?->name }}
                        @if ($weapon->activeWorkerAssignment->worker?->document)
                            <span class="text-gray-600">({{ $weapon->activeWorkerAssignment->worker->document }})</span>
                        @endif
                    </div>
                @endif
                @if ($weapon->activePostAssignment)
                    <div>{{ __('Puesto:') }} {{ $weapon->activePostAssignment->post?->name }}</div>
                @endif
                @if ($weapon->activePostAssignment && $weapon->activeWorkerAssignment)
                    <div class="text-xs font-normal text-gray-500">{{ __('weapons.internal_assignment_map_uses_post') }}</div>
                @endif
            @else
                <div>{{ __('weapons.internal_assignment_none') }}</div>
            @endif
        </div>
    </div>

    @if (!$weapon->activeClientAssignment)
        <div class="bg-amber-50 rounded-lg border border-amber-200 p-4">
            <div class="text-sm text-amber-700">
                {{ __('Debe asignar un cliente/responsable antes de asignar puesto o trabajador.') }}
            </div>
        </div>
    @endif

    @if (session('replace_warning'))
        <div class="bg-amber-50 rounded-lg border border-amber-200 p-4">
            <div class="text-sm text-amber-700">
                {{ session('replace_message') }}
            </div>
        </div>
    @endif

    @if ($weapon->activeClientAssignment)
        <p class="text-xs text-gray-500 px-1">{{ __('weapons.internal_assignment_hint') }}</p>
    @endif

    <!-- Assignment Form -->
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <form method="POST" action="{{ route('weapons.internal_assignments.store', $weapon) }}" class="space-y-4" data-has-active="{{ $weapon->activePostAssignment || $weapon->activeWorkerAssignment ? '1' : '0' }}" data-internal-assignment-form>
            @csrf
            <input type="hidden" name="replace" value="0">

            <div
                id="internal-assignment-form-error"
                @class([
                    'rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700',
                    'hidden' => ! $errors->has('assignment'),
                ])
                @if ($errors->has('assignment')) data-server-error="1" @endif
                role="alert"
            >
                {{ $errors->first('assignment') ?: $errors->first('post_id') }}
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="text-sm text-gray-600" for="internal-post-search">{{ __('Puesto') }}</label>
                    <div
                        class="relative mt-1"
                        data-assignment-combobox
                        data-empty-message="{{ __('No se encontraron puestos.') }}"
                    >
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

                        <button
                            type="button"
                            data-combobox-toggle
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 disabled:cursor-not-allowed disabled:opacity-50"
                            aria-label="{{ __('Mostrar puestos') }}"
                            @disabled(!$weapon->activeClientAssignment)
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>

                        <div
                            id="internal-post-options"
                            data-combobox-panel
                            class="absolute left-0 right-0 z-20 mt-2 hidden max-h-72 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl"
                            role="listbox"
                        ></div>
                    </div>
                    <x-input-error :messages="$errors->get('post_id')" class="mt-2" />
                </div>
                <div>
                    <label class="text-sm text-gray-600" for="internal-worker-search">{{ __('Trabajador') }}</label>
                    <div
                        class="relative mt-1"
                        data-assignment-combobox
                        data-empty-message="{{ __('No se encontraron trabajadores.') }}"
                    >
                        <select name="worker_id" class="hidden" data-combobox-select data-internal-worker-select>
                            <option value="">{{ __('Seleccione') }}</option>
                            @foreach ($workers as $worker)
                                @php
                                    $workerRoleLabel = $worker->positionLabel();
                                    $workerSearchText = trim(implode(' ', array_filter([
                                        $worker->name,
                                        $worker->document,
                                        $workerRoleLabel,
                                    ])));
                                @endphp
                                <option
                                    value="{{ $worker->id }}"
                                    data-label="{{ $worker->name }}"
                                    data-subtitle="{{ $workerRoleLabel }}{{ $worker->document ? ' · ' . $worker->document : '' }}"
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

                        <button
                            type="button"
                            data-combobox-toggle
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 disabled:cursor-not-allowed disabled:opacity-50"
                            aria-label="{{ __('Mostrar trabajadores') }}"
                            @disabled(!$weapon->activeClientAssignment)
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>

                        <div
                            id="internal-worker-options"
                            data-combobox-panel
                            class="absolute left-0 right-0 z-20 mt-2 hidden max-h-72 overflow-y-auto rounded-md border border-slate-200 bg-white py-1 shadow-xl"
                            role="listbox"
                        ></div>
                    </div>
                    <x-input-error :messages="$errors->get('worker_id')" class="mt-2" />
                </div>
                <div>
                    <label class="text-sm text-gray-600">{{ __('Fecha de entrega') }}</label>
                    <input type="date" name="start_at" value="{{ old('start_at') }}" class="sj-ui-field__control mt-1 block w-full">
                    <x-input-error :messages="$errors->get('start_at')" class="mt-2" />
                </div>
                <div>
                    <label class="text-sm text-gray-600">{{ __('Observaciones') }}</label>
                    <input type="text" name="reason" value="{{ old('reason') }}" spellcheck="true" class="sj-ui-field__control mt-1 block w-full">
                </div>
                <div>
                    <label class="text-sm text-gray-600">{{ __('weapons.ammo_count') }}</label>
                    <button type="button" class="sj-ui-btn sj-ui-btn--ghost sj-ui-btn--sm mt-1" data-ammo-modal-open>{{ __('Asignar munición') }}</button>
                    <p class="mt-1 text-xs text-slate-500" data-ammo-summary>{{ __('Sin munición seleccionada') }}</p>
                    <div data-ammo-fields></div>
                    <x-input-error :messages="$errors->get('ammo')" class="mt-2" />
                </div>
                <div>
                    <label class="text-sm text-gray-600">{{ __('Proveedores') }}</label>
                    <button type="button" class="sj-ui-btn sj-ui-btn--ghost sj-ui-btn--sm mt-1" data-provider-modal-open>{{ __('Asignar proveedores') }}</button>
                    <p class="mt-1 text-xs text-slate-500" data-provider-summary>{{ __('Sin proveedores seleccionados') }}</p>
                    <div data-provider-fields></div>
                    <x-input-error :messages="$errors->get('providers')" class="mt-2" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                @if ($weapon->activePostAssignment || $weapon->activeWorkerAssignment)
                    <a href="#" class="text-sm text-red-600 hover:text-red-900" onclick="event.preventDefault(); document.getElementById('retire-internal-form').submit();">
                        {{ __('weapons.internal_assignment_retire') }}
                    </a>
                @endif
                <button type="submit" class="sj-ui-btn sj-ui-btn--primary" @disabled(!$weapon->activeClientAssignment)>
                    {{ $weapon->activePostAssignment || $weapon->activeWorkerAssignment ? __('Reemplazar') : __('Asignar') }}
                </button>
            </div>
        </form>

        @if ($weapon->activePostAssignment || $weapon->activeWorkerAssignment)
            <form id="retire-internal-form" method="POST" action="{{ route('weapons.internal_assignments.retire', $weapon) }}" class="hidden">
                @csrf
                @method('PATCH')
            </form>
        @endif
    </div>
</div>

@php
    $internalLocationModal = session('internal_assignment_location_modal');
@endphp
@if ($internalLocationModal)
    <x-modal name="internal-assignment-location" :show="true" maxWidth="md" focusable>
        <div class="p-6 sm:p-8">
            <p class="text-center text-base font-medium text-gray-900 leading-relaxed">
                @if (($internalLocationModal['kind'] ?? '') === 'post')
                    {{ __('weapons.internal_location_post_missing') }}
                    @if (! empty($internalLocationModal['name']))
                        <span class="mt-2 block text-sm font-semibold text-gray-800">{{ $internalLocationModal['name'] }}</span>
                    @endif
                @else
                    {{ __('weapons.internal_location_client_missing') }}
                    @if (! empty($internalLocationModal['name']))
                        <span class="mt-2 block text-sm font-semibold text-gray-800">{{ $internalLocationModal['name'] }}</span>
                    @endif
                @endif
            </p>
            <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-center sm:gap-4">
                <button
                    type="button"
                    class="sj-ui-btn sj-ui-btn--ghost w-full sm:w-auto"
                    x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'internal-assignment-location' }))"
                >
                    {{ __('Cancelar') }}
                </button>
                <a
                    href="{{ $internalLocationModal['edit_url'] ?? '#' }}"
                    class="sj-ui-btn sj-ui-btn--primary w-full sm:w-auto"
                >
                    {{ __('weapons.assign_location') }}
                </a>
            </div>
        </div>
    </x-modal>
@endif

<script>
    (() => {
        const form = document.querySelector('[data-internal-assignment-form]');
        if (!form) {
            return;
        }

        const errorBox = document.getElementById('internal-assignment-form-error');
        const postSelect = form.querySelector('[data-internal-post-select]');
        const workerSelect = form.querySelector('[data-internal-worker-select]');
        const requiredMessage = @json(__('weapons.internal_assignment_requires_post_or_worker'));

        const hasSelection = () => Boolean(postSelect?.value || workerSelect?.value);

        const hideRequiredError = () => {
            if (!errorBox || errorBox.dataset.serverError === '1') {
                return;
            }
            errorBox.classList.add('hidden');
            errorBox.textContent = '';
        };

        const showRequiredError = () => {
            if (!errorBox) {
                return;
            }
            errorBox.textContent = requiredMessage;
            errorBox.classList.remove('hidden');
            document.getElementById('internal-post-search')?.focus();
        };

        postSelect?.addEventListener('change', hideRequiredError);
        workerSelect?.addEventListener('change', hideRequiredError);
        form.addEventListener('assignment-combobox:change', hideRequiredError);

        form.addEventListener('submit', (event) => {
            if (!hasSelection()) {
                event.preventDefault();
                showRequiredError();
                return;
            }

            hideRequiredError();

            const hasActive = form.dataset.hasActive === '1';
            const replaceInput = form.querySelector('input[name="replace"]');

            if (!hasActive || !replaceInput) {
                return;
            }

            if (form.dataset.replaceConfirmed === '1') {
                delete form.dataset.replaceConfirmed;
                replaceInput.value = '1';
                return;
            }

            event.preventDefault();
            window.ArzenConfirm.ask(@json(__('weapons.internal_assignment_replace_confirm')), { tone: 'danger' }).then((accepted) => {
                if (!accepted) {
                    return;
                }

                replaceInput.value = '1';
                form.dataset.replaceConfirmed = '1';
                form.requestSubmit();
            });
        });
    })();
</script>

<style>
    #ammo-caliber-alert[hidden], #ammo-picker[hidden] { display: none !important; }
    #ammo-caliber-alert { position: fixed; inset: 0; z-index: 90; display: grid; place-items: center; pointer-events: none; }
    #ammo-picker { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; background: rgba(15, 23, 42, .45); }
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
                <thead>
                    <tr>
                        <th>{{ __('Disponible') }}</th>
                        <th>{{ __('Marca') }}</th>
                        <th>{{ __('Calibre') }}</th>
                        <th>{{ __('Lote') }}</th>
                        <th>{{ __('Cantidad') }}</th>
                    </tr>
                </thead>
                <tbody id="ammo-stock-rows"></tbody>
            </table>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:0.6rem;">
            <button type="button" class="sj-ui-link" id="ammo-picker-cancel">{{ __('Cancelar') }}</button>
            <button type="button" class="sj-ui-btn sj-ui-btn--primary sj-ui-btn--sm" id="ammo-picker-apply">{{ __('Usar esta munición') }}</button>
        </div>
    </div>
</div>
<script>
    (() => {
        const weaponCaliber = @js(\App\Models\WeaponCaliber::catalogKey((string) $weapon->caliber));
        const searchUrl = @js(route('armerillos.search'));
        const fields = document.querySelector('[data-ammo-fields]');
        const summary = document.querySelector('[data-ammo-summary]');
        const modal = document.getElementById('ammo-picker');
        const alertBox = document.getElementById('ammo-caliber-alert');
        const chosen = new Map();
        let alertTimer = null;
        const reject = () => {
            alertBox.hidden = false;
            clearTimeout(alertTimer);
            alertTimer = setTimeout(() => { alertBox.hidden = true; }, 3000);
        };
        document.querySelector('[data-ammo-modal-open]')?.addEventListener('click', () => { modal.hidden = false; });
        document.getElementById('ammo-picker-cancel')?.addEventListener('click', () => { modal.hidden = true; });
        const search = document.getElementById('ammo-safe-search');
        const results = document.getElementById('ammo-safe-results');
        let timer = null;
        const renderChosen = () => {
            fields.innerHTML = '';
            const parts = [];
            let index = 0;
            chosen.forEach((row) => {
                if (!row.quantity) return;
                fields.insertAdjacentHTML('beforeend', `<input type="hidden" name="lines[${index}][stock_id]" value="${row.id}"><input type="hidden" name="lines[${index}][quantity]" value="${row.quantity}">`);
                parts.push(`${row.quantity} ${row.brand} ${row.caliber}`);
                index += 1;
            });
            summary.textContent = parts.length ? parts.join(', ') : @js(__('Sin munición seleccionada'));
        };
        search?.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                fetch(searchUrl + '?q=' + encodeURIComponent(search.value), { headers: { 'Accept': 'application/json' } })
                    .then((response) => response.json())
                    .then((rows) => {
                        results.innerHTML = '';
                        rows.forEach((row) => {
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'sj-ui-link';
                            button.textContent = row.name + (row.installation ? ' · ' + row.installation : '');
                            button.addEventListener('click', () => loadStock(row.id));
                            results.appendChild(button);
                        });
                    });
            }, 200);
        });
        const loadStock = (postId) => {
            fetch(@js(url('/armerillos')) + '/' + postId + '/municion', { headers: { 'Accept': 'application/json' } })
                .then((response) => response.json())
                .then((rows) => {
                    const body = document.getElementById('ammo-stock-rows');
                    body.innerHTML = '';
                    rows.forEach((row) => {
                        const tr = document.createElement('tr');
                        const input = document.createElement('input');
                        input.type = 'number';
                        input.min = '0';
                        input.max = String(row.quantity);
                        input.value = chosen.get(row.id)?.quantity || '';
                        input.className = 'sj-ui-field__control';
                        input.addEventListener('input', () => {
                            const key = (row.caliber || '')
                                .toLocaleLowerCase()
                                .trim()
                                .normalize('NFD')
                                .replace(/[\u0300-\u036f]/g, '')
                                .replace(/[\s\-_.]+/g, '');
                            if (input.value && key !== weaponCaliber) {
                                input.value = '';
                                reject();
                                return;
                            }
                            const quantity = Math.min(Number(input.value || 0), Number(row.quantity));
                            if (quantity > 0) {
                                chosen.set(row.id, { ...row, quantity });
                            } else {
                                chosen.delete(row.id);
                            }
                        });
                        [row.quantity, row.brand, row.caliber, row.lot || '—'].forEach((value) => {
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
        };
        document.getElementById('ammo-picker-apply')?.addEventListener('click', () => {
            renderChosen();
            modal.hidden = true;
        });
    })();
</script>

<style>
    #provider-picker[hidden] { display: none !important; }
    #provider-picker { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; background: rgba(15, 23, 42, .45); }
</style>
<div id="provider-picker" hidden>
    <div style="width:min(42rem,calc(100% - 2rem));background:#fff;border-radius:0.9rem;padding:1rem;display:grid;gap:0.6rem;">
        <strong>{{ __('Proveedores del armerillo') }}</strong>
        <input type="search" id="provider-safe-search" class="sj-ui-field__control" placeholder="{{ __('Buscar armerillo') }}" autocomplete="off">
        <div id="provider-safe-results"></div>
        <div id="provider-stock-wrap" hidden style="max-height:22rem;overflow:auto;">
            <table class="w-full text-sm">
                <thead>
                    <tr>
                        <th>{{ __('Disponible') }}</th>
                        <th>{{ __('Marca') }}</th>
                        <th>{{ __('Tipo') }}</th>
                        <th>{{ __('Cantidad') }}</th>
                    </tr>
                </thead>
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
        const searchUrl = @js(route('armerillos.search'));
        const fields = document.querySelector('[data-provider-fields]');
        const summary = document.querySelector('[data-provider-summary]');
        const modal = document.getElementById('provider-picker');
        const chosen = new Map();
        document.querySelector('[data-provider-modal-open]')?.addEventListener('click', () => { modal.hidden = false; });
        document.getElementById('provider-picker-cancel')?.addEventListener('click', () => { modal.hidden = true; });
        const search = document.getElementById('provider-safe-search');
        const results = document.getElementById('provider-safe-results');
        let timer = null;
        const renderChosen = () => {
            if (! fields || ! summary) {
                return;
            }
            fields.innerHTML = '';
            const parts = [];
            let index = 0;
            chosen.forEach((row) => {
                if (!row.quantity) return;
                fields.insertAdjacentHTML('beforeend', `<input type="hidden" name="provider_lines[${index}][stock_id]" value="${row.id}"><input type="hidden" name="provider_lines[${index}][quantity]" value="${row.quantity}">`);
                parts.push(`${row.quantity} ${row.brand} ${row.weapon_type}`);
                index += 1;
            });
            summary.textContent = parts.length ? parts.join(', ') : @js(__('Sin proveedores seleccionados'));
        };
        search?.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                fetch(searchUrl + '?q=' + encodeURIComponent(search.value), { headers: { 'Accept': 'application/json' } })
                    .then((response) => response.json())
                    .then((rows) => {
                        results.innerHTML = '';
                        rows.forEach((row) => {
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'sj-ui-link';
                            button.textContent = row.name + (row.installation ? ' · ' + row.installation : '');
                            button.addEventListener('click', () => loadStock(row.id));
                            results.appendChild(button);
                        });
                    });
            }, 200);
        });
        const loadStock = (postId) => {
            fetch(@js(url('/armerillos')) + '/' + postId + '/proveedores', { headers: { 'Accept': 'application/json' } })
                .then((response) => response.json())
                .then((rows) => {
                    const body = document.getElementById('provider-stock-rows');
                    body.innerHTML = '';
                    rows.forEach((row) => {
                        const tr = document.createElement('tr');
                        const input = document.createElement('input');
                        input.type = 'number';
                        input.min = '0';
                        input.max = String(row.quantity);
                        input.value = chosen.get(row.id)?.quantity || '';
                        input.className = 'sj-ui-field__control';
                        input.addEventListener('input', () => {
                            const quantity = Math.min(Number(input.value || 0), Number(row.quantity));
                            if (quantity > 0) {
                                chosen.set(row.id, { ...row, quantity });
                            } else {
                                chosen.delete(row.id);
                            }
                        });
                        [row.quantity, row.brand, row.weapon_type].forEach((value) => {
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
        };
        document.getElementById('provider-picker-apply')?.addEventListener('click', () => {
            renderChosen();
            modal.hidden = true;
        });
    })();
</script>
