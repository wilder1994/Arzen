@php
    $levels = collect(old('grants', $grantLevels))->only(array_keys($modules))->all() + $grantLevels;
    $pickedClients = collect(old('client_ids', $selectedClientIds))->map(fn ($id) => (int) $id)->values()->all();
    $nameParts = preg_split('/\s+/u', trim((string) $user->name), 2) ?: [];
    $firstName = old('first_name', $user->first_name ?? ($nameParts[0] ?? ''));
    $lastName = old('last_name', $user->last_name ?? ($nameParts[1] ?? ''));
    $responsibleLabel = fn ($responsible) => $responsible->name.($responsible->role === \App\Models\User::ROLE_ADMIN ? ' · '.__('Administrador') : '');
    $formConfig = [
        'role' => old('role', $user->role),
        'levels' => $levels,
        'defaults' => $roleDefaults,
        'clients' => $clients->map(fn ($client) => ['id' => $client->id, 'name' => $client->name.($client->is_own_company ? ' · '.__('Mi empresa') : '')])->values(),
        'picked' => $pickedClients,
        'accountKind' => old('account_kind', $user->account_kind ?: \App\Models\User::KIND_PLATFORM),
        'fieldShared' => (bool) old('field_shared', $user->field_shared),
        'responsibles' => $responsibles->map(fn ($responsible) => ['id' => $responsible->id, 'name' => $responsibleLabel($responsible)])->values(),
        'sharedIds' => collect(old('field_responsible_ids', $sharedResponsibleIds))->map(fn ($id) => (int) $id)->values(),
        'dayStart' => (int) old('field_day_start', $user->field_day_start ?: 1),
        'dayEnd' => (int) old('field_day_end', $user->field_day_end ?: 5),
        'periodMonths' => (int) old('field_period_months', $user->field_period_months ?: 1),
        'periodStart' => (string) old('field_period_start', $user->field_period_start?->format('Y-m') ?? ''),
    ];
@endphp

<script type="application/json" id="user-form-config">@json($formConfig)</script>
<div x-data="userAccessForm()" class="uf">
    {{-- Tipo de cuenta --}}
    <section class="uf-section">
        <div class="uf-section__head">
            <h3 class="uf-section__title">{{ __('Tipo de usuario') }}</h3>
            <x-help-tip :text="__('Plataforma: ingresa a Arzen con rol y permisos. Campo: solo ingresa a Revista armas para subir fotos, dentro del rango de fechas que se le programe.')" />
        </div>
        <div class="uf-section__body">
            @if ($user->exists)
                <input type="hidden" name="account_kind" value="{{ $user->account_kind ?: \App\Models\User::KIND_PLATFORM }}">
            @endif
            <div class="uf-field uf-field--wide">
                <div class="uf-radios">
                    <label class="uf-check">
                        <input type="radio" name="account_kind" value="platform" class="sj-ui-check" x-model="accountKind" @disabled($user->exists)>
                        <span>{{ __('Plataforma') }}</span>
                    </label>
                    <label class="uf-check">
                        <input type="radio" name="account_kind" value="field" class="sj-ui-check" x-model="accountKind" @disabled($user->exists)>
                        <span>{{ __('Campo') }}</span>
                    </label>
                </div>
            </div>
        </div>
    </section>

    {{-- Datos de plataforma --}}
    <section class="uf-section" x-show="accountKind === 'platform'">
        <div class="uf-section__head">
            <h3 class="uf-section__title">{{ __('Datos del usuario') }}</h3>
        </div>
        <div class="uf-identity">
            <div class="uf-portrait" x-data="userPortrait(@js($user->portraitUrl()))">
                <input x-ref="file" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="accountKind === 'field'" @change="useFile($event)">
                <button type="button" class="uf-portrait__frame" @click="$refs.file.click()" :aria-label="@js(__('Elegir foto'))">
                    <img x-show="preview" :src="preview" alt="">
                    <span x-show="!preview" class="uf-portrait__empty">{{ __('Foto') }}</span>
                </button>
                <button type="button" class="pf-link" @click="openCamera()">{{ __('Tomar foto') }}</button>
                <x-input-error :messages="$errors->get('photo')" />

                <div x-show="cameraOpen" x-cloak class="sj-user-camera" @keydown.escape.window="closeCamera()">
                    <div class="sj-user-camera__panel" @click.outside="closeCamera()">
                        <video x-ref="video" autoplay playsinline muted></video>
                        <canvas x-ref="canvas" class="sr-only"></canvas>
                        <p x-show="cameraError" class="uf-hint" x-text="cameraError"></p>
                        <div class="sj-user-camera__actions">
                            <button type="button" class="pf-btn" @click="closeCamera()">{{ __('Cancelar') }}</button>
                            <button type="button" class="pf-btn pf-btn--primary" @click="capture()" :disabled="cameraError !== ''">{{ __('Usar esta foto') }}</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="uf-grid">
                <div class="uf-field">
                    <label for="user-first-name" class="uf-label">{{ __('Nombre') }}</label>
                    <input id="user-first-name" name="first_name" type="text" maxlength="120" value="{{ $firstName }}" class="pf-input" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('first_name')" />
                </div>
                <div class="uf-field">
                    <label for="user-last-name" class="uf-label">{{ __('Apellido') }}</label>
                    <input id="user-last-name" name="last_name" type="text" maxlength="120" value="{{ $lastName }}" class="pf-input" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('last_name')" />
                </div>
                <div class="uf-field">
                    <label for="user-document-type" class="uf-label">{{ __('Tipo de documento') }}</label>
                    <select id="user-document-type" name="document_type" class="pf-select" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                        @foreach (\App\Models\User::documentTypeLabels() as $value => $label)
                            <option value="{{ $value }}" @selected(old('document_type', $user->document_type ?? 'CC') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('document_type')" />
                </div>
                <div class="uf-field">
                    <label for="user-document" class="uf-label">{{ __('Número de documento') }}</label>
                    <input id="user-document" name="document" type="text" maxlength="50" value="{{ old('document', $user->document) }}" class="pf-input" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('document')" />
                </div>
                <div class="uf-field">
                    <label for="user-phone" class="uf-label">{{ __('Teléfono de contacto') }}</label>
                    <input id="user-phone" name="phone" type="tel" maxlength="30" value="{{ old('phone', $user->phone) }}" class="pf-input" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('phone')" />
                </div>
                <div class="uf-field">
                    <label for="user-email" class="uf-label">{{ __('Correo corporativo') }}</label>
                    <input id="user-email" name="email" type="email" maxlength="255" value="{{ old('email', $user->email) }}" class="pf-input" :required="accountKind === 'platform'" :disabled="accountKind === 'field'">
                    <x-input-error :messages="$errors->get('email')" />
                </div>
                <div class="uf-field">
                    <span class="uf-label uf-label--row">
                        <label for="user-position">{{ __('Cargo') }}</label>
                        <x-help-tip :text="__('Se crean en Ajustes → Cargos. Es el mismo catálogo que usan los trabajadores.')" />
                    </span>
                    <select id="user-position" name="position_id" class="pf-select" :disabled="accountKind === 'field'">
                        <option value="">{{ __('Sin cargo') }}</option>
                        @foreach ($positions as $position)
                            <option value="{{ $position->id }}" @selected((int) old('position_id', $user->position_id) === $position->id)>{{ $position->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('position_id')" />
                </div>
                <div class="uf-field">
                    <span class="uf-label uf-label--row">
                        <label for="user-role">{{ __('Rol') }}</label>
                        <x-help-tip :text="__('El rol define qué datos ve el usuario (por ejemplo, el responsable solo ve los clientes de su cartera). Al cambiarlo se cargan sus permisos por defecto en la matriz.')" />
                    </span>
                    <select id="user-role" name="role" class="pf-select" x-model="role" @change="applyDefaults()" :required="accountKind === 'platform'">
                        @foreach ($roles as $value => $label)
                            @continue($value === \App\Models\User::ROLE_ADMIN && ! $canAssignAdmin)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('role')" />
                </div>
                <div class="uf-field">
                    <label for="user-active" class="uf-label">{{ __('Estado') }}</label>
                    <select id="user-active" name="is_active" class="pf-select" :disabled="accountKind === 'field'">
                        <option value="1" @selected((string) old('is_active', (int) $user->is_active) === '1')>{{ __('Activo') }}</option>
                        <option value="0" @selected((string) old('is_active', (int) $user->is_active) === '0')>{{ __('Inactivo') }}</option>
                    </select>
                    <x-input-error :messages="$errors->get('is_active')" />
                </div>
            </div>
        </div>
    </section>

    {{-- Usuario de campo --}}
    <section class="uf-section" x-show="accountKind === 'field'" x-cloak>
        <div class="uf-section__head">
            <h3 class="uf-section__title">{{ __('Usuario de campo') }}</h3>
        </div>
        <input type="hidden" name="is_active" value="{{ (string) old('is_active', (int) $user->is_active) }}" :disabled="accountKind !== 'field'">
        <div class="uf-section__body">
            <div class="uf-field">
                <label for="field-email" class="uf-label">{{ __('Correo (usuario de ingreso)') }}</label>
                <input id="field-email" name="email" type="email" maxlength="255" value="{{ old('email', $user->email) }}" class="pf-input" :required="accountKind === 'field'" :disabled="accountKind !== 'field'">
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <div class="uf-field">
                <label for="field-zone" class="uf-label">{{ __('Zona') }}</label>
                <input id="field-zone" name="zone" type="text" class="pf-input" value="{{ old('zone', $user->zone) }}">
                <x-input-error :messages="$errors->get('zone')" />
            </div>
            <div class="uf-field">
                <label for="field-owner" class="uf-label">{{ __('Responsable a cargo') }}</label>
                <select id="field-owner" name="field_owner_id" class="pf-select">
                    <option value="">{{ __('Seleccione') }}</option>
                    @foreach ($responsibles as $responsible)
                        <option value="{{ $responsible->id }}" @selected((int) old('field_owner_id', $user->field_owner_id) === $responsible->id)>{{ $responsibleLabel($responsible) }}</option>
                    @endforeach
                </select>
                @if ($responsibles->isEmpty())
                    <p class="uf-hint">{{ __('No hay usuarios activos que puedan ser responsables. Cree uno en Plataforma.') }}</p>
                @endif
                <x-input-error :messages="$errors->get('field_owner_id')" />
            </div>
            <div class="uf-field">
                <span class="uf-label">{{ __('Uso compartido') }}</span>
                <label class="uf-check">
                    <input type="checkbox" name="field_shared" value="1" class="sj-ui-check" x-model="fieldShared">
                    <span>{{ __('Compartir con otros responsables') }}</span>
                </label>
            </div>
            <div class="uf-field uf-field--wide" x-show="fieldShared" x-cloak>
                <span class="uf-label">{{ __('Responsables con los que se comparte') }}</span>
                <div class="uf-list">
                    <template x-for="responsible in responsibles" :key="responsible.id">
                        <label class="uf-check">
                            <input type="checkbox" class="sj-ui-check" name="field_responsible_ids[]" :value="responsible.id" :checked="sharedIds.includes(responsible.id)">
                            <span x-text="responsible.name"></span>
                        </label>
                    </template>
                </div>
            </div>
        </div>

        <div class="uf-subhead">
            <span>{{ __('Cuándo puede subir fotos') }}</span>
            <x-help-tip :text="__('Programe cada cuántos meses se habilita este usuario y en qué días. Fuera de ese calendario no puede ingresar. Al habilitarse se avisa por correo al responsable y al usuario de campo.')" />
        </div>
        <div class="uf-section__body">
            <div class="uf-field">
                <label for="field-period-months" class="uf-label">{{ __('Frecuencia') }}</label>
                <div class="uf-inline">
                    <span>{{ __('Cada') }}</span>
                    <select id="field-period-months" name="field_period_months" class="pf-select uf-narrow" x-model.number="periodMonths">
                        @for ($months = 1; $months <= \App\Support\FieldAccessSchedule::MAX_PERIOD_MONTHS; $months++)
                            <option value="{{ $months }}">{{ $months }}</option>
                        @endfor
                    </select>
                    <span x-text="periodMonths === 1 ? @js(__('mes')) : @js(__('meses'))"></span>
                </div>
                <x-input-error :messages="$errors->get('field_period_months')" />
            </div>
            <div class="uf-field">
                <span class="uf-label">{{ __('Días habilitados') }}</span>
                <div class="uf-inline">
                    <span>{{ __('Del día') }}</span>
                    <input name="field_day_start" type="number" min="1" max="31" class="pf-input uf-narrow" x-model.number="dayStart" aria-label="{{ __('Día de inicio') }}">
                    <span>{{ __('al día') }}</span>
                    <input name="field_day_end" type="number" min="1" max="31" class="pf-input uf-narrow" x-model.number="dayEnd" aria-label="{{ __('Día de fin') }}">
                </div>
                <x-input-error :messages="$errors->get('field_day_start')" />
                <x-input-error :messages="$errors->get('field_day_end')" />
            </div>
            <div class="uf-field" x-show="periodMonths > 1" x-cloak>
                <label for="field-period-start" class="uf-label">{{ __('Primer ciclo desde') }}</label>
                <input id="field-period-start" name="field_period_start" type="month" class="pf-input" x-model="periodStart" :disabled="periodMonths <= 1">
                <p class="uf-hint">{{ __('Mes en que arranca el primer ciclo. Vacío: el mes de creación del usuario.') }}</p>
                <x-input-error :messages="$errors->get('field_period_start')" />
            </div>
            <p class="uf-summary uf-field--wide" x-text="(periodMonths === 1 ? @js(__('Se habilita todos los meses')) : @js(__('Se habilita cada')) + ' ' + periodMonths + ' ' + @js(__('meses'))) + ', ' + @js(__('del día')) + ' ' + dayStart + ' ' + @js(__('al día')) + ' ' + dayEnd + '.'"></p>
        </div>
    </section>

    <div x-show="accountKind === 'platform'">
        <section class="uf-section">
            <div class="uf-section__head">
                <button type="button" class="uf-toggle" x-show="role !== 'ADMIN'" x-on:click="clientsOpen = !clientsOpen" x-bind:aria-expanded="clientsOpen.toString()">
                    <span class="sj-catalog__chevron" x-bind:class="clientsOpen && 'is-open'" aria-hidden="true"></span>
                    <span class="uf-section__title">{{ __('Clientes (cartera)') }}</span>
                    <span class="uf-hint" x-text="picked.length + ' {{ __('seleccionados') }}'"></span>
                </button>
                <h3 class="uf-section__title" x-show="role === 'ADMIN'">{{ __('Clientes (cartera)') }}</h3>
                <x-help-tip :text="__('Clientes cuyas armas, puestos y trabajadores puede ver y operar el usuario. El súper administrador ve todos.')" />
            </div>
            <div x-show="role === 'ADMIN'" class="uf-note">{{ __('El súper administrador tiene acceso a todos los clientes.') }}</div>
            <div x-show="role !== 'ADMIN' && clientsOpen" x-cloak class="uf-clients">
                <input type="search" x-model="clientQuery" class="pf-input" placeholder="{{ __('Filtrar clientes…') }}" aria-label="{{ __('Filtrar clientes') }}">
                <template x-for="id in picked" :key="'picked-' + id">
                    <input type="hidden" name="client_ids[]" :value="id">
                </template>
                <div class="uf-list uf-list--tall">
                    <template x-for="client in filteredClients" :key="client.id">
                        <label class="uf-check">
                            <input type="checkbox" class="sj-ui-check rounded" :value="client.id" :checked="picked.includes(client.id)" @change="toggleClient(client.id)">
                            <span x-text="client.name"></span>
                        </label>
                    </template>
                    <p x-show="filteredClients.length === 0" class="uf-hint">{{ __('Sin coincidencias.') }}</p>
                </div>
                <x-input-error :messages="$errors->get('client_ids')" />
            </div>
        </section>

        <section class="uf-section">
            <div class="uf-section__head">
                <h3 class="uf-section__title">{{ __('Permisos por módulo') }}</h3>
                <span class="uf-section__actions">
                    <x-help-tip :text="__('Nada: no ve el módulo. Ver: consulta sin modificar. Gestionar: puede crear, editar y eliminar.')" />
                    <button type="button" class="pf-link" x-show="role !== 'ADMIN'" @click="applyDefaults()">{{ __('Restablecer según el rol') }}</button>
                </span>
            </div>
            <div x-show="role === 'ADMIN'" class="uf-note">{{ __('El súper administrador tiene acceso total a todos los módulos.') }}</div>
            <div x-show="role !== 'ADMIN'" class="uf-grants-wrap">
                <table class="uf-grants">
                    <thead>
                        <tr>
                            <th>{{ __('Módulo') }}</th>
                            <th>{{ __('Vista') }}</th>
                            @foreach ($levelLabels as $label)
                                <th class="uf-grants__level">{{ $label }}</th>
                            @endforeach
                            <th class="uf-grants__level">{{ __('Ayuda') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modules as $key => $module)
                            <tr>
                                <td>{{ $module['group'] }}</td>
                                <td>{{ $module['label'] }}</td>
                                @foreach (array_keys($levelLabels) as $level)
                                    <td class="uf-grants__level">
                                        <input type="radio" name="grants[{{ $key }}]" value="{{ $level }}" class="sj-ui-check" x-model="levels['{{ $key }}']" aria-label="{{ $module['label'] }}: {{ $levelLabels[$level] }}">
                                    </td>
                                @endforeach
                                <td class="uf-grants__level">
                                    <x-help-tip :text="$module['hint']" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-input-error :messages="$errors->get('grants')" />
        </section>
    </div>
</div>
@once
    @push('scripts')
        <script>
            window.userPortrait = function (initial) {
                return {
                    preview: initial || '',
                    cameraOpen: false,
                    cameraError: '',
                    stream: null,
                    useFile(event) {
                        const file = event.target.files && event.target.files[0];
                        if (!file) {
                            return;
                        }
                        if (this.preview && this.preview.startsWith('blob:')) {
                            URL.revokeObjectURL(this.preview);
                        }
                        this.preview = URL.createObjectURL(file);
                    },
                    async openCamera() {
                        this.cameraError = '';
                        this.cameraOpen = true;
                        try {
                            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
                            this.$refs.video.srcObject = this.stream;
                        } catch (e) {
                            this.cameraError = @js(__('No se pudo abrir la cámara. Elija una foto desde el recuadro.'));
                        }
                    },
                    closeCamera() {
                        if (this.stream) {
                            this.stream.getTracks().forEach((track) => track.stop());
                            this.stream = null;
                        }
                        this.cameraOpen = false;
                    },
                    capture() {
                        const video = this.$refs.video;
                        const canvas = this.$refs.canvas;
                        if (!video.videoWidth) {
                            return;
                        }
                        canvas.width = video.videoWidth;
                        canvas.height = video.videoHeight;
                        canvas.getContext('2d').drawImage(video, 0, 0);
                        canvas.toBlob((blob) => {
                            if (!blob) {
                                return;
                            }
                            const file = new File([blob], 'selfie.jpg', { type: 'image/jpeg' });
                            const transfer = new DataTransfer();
                            transfer.items.add(file);
                            this.$refs.file.files = transfer.files;
                            if (this.preview && this.preview.startsWith('blob:')) {
                                URL.revokeObjectURL(this.preview);
                            }
                            this.preview = URL.createObjectURL(blob);
                            this.closeCamera();
                        }, 'image/jpeg', 0.9);
                    },
                };
            };

            window.userAccessForm = function () {
                const cfg = JSON.parse(document.getElementById('user-form-config').textContent);

                return {
                    role: cfg.role,
                    accountKind: cfg.accountKind || 'platform',
                    fieldShared: !!cfg.fieldShared,
                    responsibles: cfg.responsibles || [],
                    sharedIds: cfg.sharedIds || [],
                    dayStart: cfg.dayStart || 1,
                    dayEnd: cfg.dayEnd || 5,
                    periodMonths: cfg.periodMonths || 1,
                    periodStart: cfg.periodStart || '',
                    levels: { ...cfg.levels },
                    clients: cfg.clients,
                    picked: cfg.picked,
                    clientsOpen: cfg.picked.length > 0,
                    clientQuery: '',
                    get filteredClients() {
                        const query = this.clientQuery.trim().toLowerCase();

                        return query ? this.clients.filter((client) => client.name.toLowerCase().includes(query)) : this.clients;
                    },
                    toggleClient(id) {
                        this.picked = this.picked.includes(id) ? this.picked.filter((item) => item !== id) : [...this.picked, id];
                    },
                    applyDefaults() {
                        this.levels = { ...(cfg.defaults[this.role] || {}) };
                    },
                };
            };
        </script>
    @endpush
@endonce
