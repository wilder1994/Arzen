<x-app-layout header-compact>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Detalle del lote') }}</h2>
                <span class="pf-head__sub">{{ $selectedBatch->typeLabel() }} · {{ $selectedBatch->source_name }}</span>
            </div>
            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $selectedBatch->total_rows }} {{ __('filas') }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    @php
        $selectedBatchBadge = $selectedBatch->isExecuted()
            ? ['class' => 'im-badge im-badge--ok', 'label' => 'Lote ejecutado']
            : ($selectedBatch->isProcessing()
                ? ['class' => 'im-badge im-badge--run', 'label' => 'Lote en ejecucion']
                : ($selectedBatch->isFailed()
                    ? ['class' => 'im-badge im-badge--err', 'label' => 'Lote con fallo']
                    : ['class' => 'im-badge im-badge--wait', 'label' => 'Lote pendiente']));
    @endphp

    <div class="imports-page py-2" data-weapon-import-page data-selected-batch-status="{{ $selectedBatch->status }}" data-selected-batch-name="{{ $selectedBatch->source_name }}" data-selected-batch-process-url="{{ route('weapon-imports.process', $selectedBatch) }}" data-selected-batch-status-url="{{ route('weapon-imports.status', $selectedBatch) }}" data-selected-batch-redirect-url="{{ route('weapon-imports.show', $selectedBatch) }}">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd">
                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif
                @if ($errors->has('batch'))
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $errors->first('batch') }}</p></div>
                @endif

                <div class="pf-toolbar imports-toolbar">
                    <span class="{{ $selectedBatchBadge['class'] }}">{{ $selectedBatchBadge['label'] }}</span>
                    <span class="pf-cell-muted">{{ __('Subido por') }} {{ $selectedBatch->uploadedBy?->name ?? 'Sistema' }} · {{ $selectedBatch->created_at?->format('d/m/Y H:i') }}</span>
                    @if ($selectedBatch->isExecuted() && $selectedBatch->executed_at)
                        <span class="pf-cell-muted">{{ __('Ejecutado por') }} {{ $selectedBatch->executedBy?->name ?? 'Sistema' }} · {{ $selectedBatch->executed_at->format('d/m/Y H:i') }}</span>
                    @elseif ($selectedBatch->isProcessing() && $selectedBatch->started_at)
                        <span class="pf-cell-muted">{{ __('Iniciado por') }} {{ $selectedBatch->executedBy?->name ?? 'Sistema' }} · {{ $selectedBatch->started_at->format('d/m/Y H:i') }}</span>
                    @endif
                    <span class="pf-toolbar__spacer"></span>
                    <a href="{{ route('weapon-imports.index') }}" class="pf-btn">{{ __('Volver a lotes') }}</a>
                    @if ($selectedBatch->isDraft())
                        <a href="{{ route('weapon-imports.show', ['weaponImportBatch' => $selectedBatch->id, 'preview' => 1]) }}" class="pf-btn">{{ __('Revisar lote') }}</a>
                        <form method="POST" action="{{ route('weapon-imports.discard', $selectedBatch) }}" class="weapon-import-discard-form">
                            @csrf
                            <button type="submit" class="pf-btn">{{ __('Cancelar carga') }}</button>
                        </form>
                        <form method="POST" action="{{ route('weapon-imports.execute', $selectedBatch) }}" class="weapon-import-execute-form" data-batch-name="{{ $selectedBatch->source_name }}" data-start-url="{{ route('weapon-imports.start', $selectedBatch) }}" data-process-url="{{ route('weapon-imports.process', $selectedBatch) }}" data-status-url="{{ route('weapon-imports.status', $selectedBatch) }}" data-redirect-url="{{ route('weapon-imports.show', $selectedBatch) }}">
                            @csrf
                            <button type="submit" class="pf-btn pf-btn--primary" @disabled($selectedBatch->hasErrors()) @if ($selectedBatch->hasErrors()) data-force-disabled @endif>{{ __('Ejecutar') }}</button>
                        </form>
                    @endif
                </div>

                <div class="imports-kpis">
                    <div class="imports-kpi imports-kpi--create"><span>{{ __('Crear') }}</span><strong>{{ $selectedBatch->create_count }}</strong></div>
                    <div class="imports-kpi imports-kpi--update"><span>{{ __('Actualizar') }}</span><strong>{{ $selectedBatch->update_count }}</strong></div>
                    <div class="imports-kpi imports-kpi--same"><span>{{ __('Sin cambios') }}</span><strong>{{ $selectedBatch->no_change_count }}</strong></div>
                    <div class="imports-kpi imports-kpi--error"><span>{{ __('Errores') }}</span><strong>{{ $selectedBatch->error_count }}</strong></div>
                </div>

                @if ($selectedBatch->isProcessing())
                    <div class="wd-flash" role="status"><p>{{ __('El lote se esta ejecutando. Puedes seguir el avance en el panel de progreso.') }}</p></div>
                @elseif ($selectedBatch->isFailed())
                    <div class="wd-flash wd-flash--danger" role="alert"><p>{{ $selectedBatch->last_error ?: 'La ejecucion del lote fallo.' }}</p></div>
                @endif

                @if ($openPreview || $selectedBatch->isExecuted() || $selectedBatch->isFailed() || $selectedBatch->isDraft())
                    <div class="imports-preview">
                        @if ($selectedBatch->isClientImport())
                            <table class="imports-preview__table">
                                <thead>
                                    <tr>
                                        <th>Fila</th>
                                        <th>Accion</th>
                                        <th>Documento</th>
                                        <th>Nombre comercial</th>
                                        <th>Representante</th>
                                        <th>Dirección</th>
                                        <th>Ciudad</th>
                                        <th>Observacion</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($selectedBatch->rows as $row)
                                        @php
                                            $raw = $row->raw_payload ?? [];
                                            $normalized = $row->normalized_payload ?? [];
                                        @endphp
                                        <tr class="{{ $row->action === 'error' ? 'is-error' : ($row->action === 'create' ? 'is-create' : ($row->action === 'update' ? 'is-update' : 'is-same')) }}">
                                            <td>{{ $row->row_number }}</td>
                                            <td>{{ $row->actionLabel() }}</td>
                                            <td>{{ $normalized['nit'] ?? $raw['nit'] ?? '-' }}</td>
                                            <td>{{ $normalized['name'] ?? $raw['name'] ?? '-' }}</td>
                                            <td>{{ $normalized['legal_representative'] ?? $raw['legal_representative'] ?? '-' }}</td>
                                            <td>{{ $normalized['address'] ?? $raw['address'] ?? '-' }}</td>
                                            <td>{{ $normalized['city'] ?? $raw['city'] ?? '-' }}</td>
                                            <td>
                                                <div>{{ $row->summary ?: '-' }}</div>
                                                @if (!empty($row->errors))
                                                    <div class="imports-preview__error">{{ implode(' ', $row->errors) }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @elseif ($selectedBatch->isWorkerImport())
                            <table class="imports-preview__table">
                                <thead>
                                    <tr>
                                        <th>Fila</th>
                                        <th>Acción</th>
                                        <th>Documento</th>
                                        <th>Trabajador</th>
                                        <th>Cliente</th>
                                        <th>Instalación</th>
                                        <th>Puesto</th>
                                        <th>Cargo</th>
                                        <th>Observación</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($selectedBatch->rows as $row)
                                        @php
                                            $normalized = $row->normalized_payload ?? [];
                                        @endphp
                                        <tr class="{{ $row->action === 'error' ? 'is-error' : ($row->action === 'create' ? 'is-create' : ($row->action === 'update' ? 'is-update' : 'is-same')) }}">
                                            <td>{{ $row->row_number }}</td>
                                            <td>{{ $row->actionLabel() }}</td>
                                            <td>{{ trim(($normalized['document_type'] ?? '').' '.($normalized['document'] ?? '')) ?: '-' }}</td>
                                            <td>{{ $normalized['name'] ?? '-' }}</td>
                                            <td>{{ $normalized['client_name'] ?? '-' }}</td>
                                            <td>{{ $normalized['installation'] ?? __('Principal') }}</td>
                                            <td>{{ $normalized['post'] ?? '-' }}</td>
                                            <td>{{ $normalized['position'] ?? '-' }}</td>
                                            <td>
                                                <div>{{ $row->summary ?: '-' }}</div>
                                                @if (!empty($row->errors))
                                                    <div class="imports-preview__error">{{ implode(' ', $row->errors) }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <table class="imports-preview__table">
                                <thead>
                                    <tr>
                                        <th>Fila</th>
                                        <th>Accion</th>
                                        <th>Tipo</th>
                                        <th>Marca</th>
                                        <th>Serie</th>
                                        <th>Calibre</th>
                                        <th>Capacidad</th>
                                        <th>Tipo de permiso</th>
                                        <th>No. de permiso</th>
                                        <th>Fecha de vencimiento</th>
                                        <th>Observacion</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($selectedBatch->rows as $row)
                                        @php
                                            $raw = $row->raw_payload ?? [];
                                            $normalized = $row->normalized_payload ?? [];
                                            $dateValue = $normalized['permit_expires_at'] ?? null;
                                            $formattedDate = $dateValue ? \Illuminate\Support\Carbon::parse($dateValue)->format('d/m/Y') : ($raw['permit_expires_at'] ?? '');
                                        @endphp
                                        <tr class="{{ $row->action === 'error' ? 'is-error' : ($row->action === 'create' ? 'is-create' : ($row->action === 'update' ? 'is-update' : 'is-same')) }}">
                                            <td>{{ $row->row_number }}</td>
                                            <td>{{ $row->actionLabel() }}</td>
                                            <td>{{ $normalized['weapon_type'] ?? $raw['weapon_type'] ?? '-' }}</td>
                                            <td>{{ $normalized['brand'] ?? $raw['brand'] ?? '-' }}</td>
                                            <td>{{ $normalized['serial_number'] ?? $raw['serial_number'] ?? '-' }}</td>
                                            <td>{{ $normalized['caliber'] ?? $raw['caliber'] ?? '-' }}</td>
                                            <td>{{ $normalized['capacity'] ?? $raw['capacity'] ?? '-' }}</td>
                                            <td>{{ $normalized['permit_type'] ?? $raw['permit_type'] ?? '-' }}</td>
                                            <td>{{ $normalized['permit_number'] ?? $raw['permit_number'] ?? '-' }}</td>
                                            <td>{{ $formattedDate ?: '-' }}</td>
                                            <td>
                                                <div>{{ $row->summary ?: '-' }}</div>
                                                @if (!empty($row->errors))
                                                    <div class="imports-preview__error">{{ implode(' ', $row->errors) }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                @endif
            </section>

            <div id="weapon-import-execution-panel" class="{{ $selectedBatch->isProcessing() ? '' : 'hidden' }} imports-exec">
                <div class="imports-exec__title">Ejecutando lote</div>
                <div id="weapon-import-execution-subtitle" class="pf-cell-muted">{{ $selectedBatch->source_name }}</div>
                <div class="imports-exec__bar"><div id="weapon-import-execution-fill"></div></div>
                <div class="imports-exec__meta"><span id="weapon-import-execution-left">0 / 0 filas</span><span id="weapon-import-execution-right">Calculando ETA...</span></div>
                <div class="imports-exec__kpis">
                    <div><span>Procesadas</span><strong id="weapon-import-execution-processed">0</strong></div>
                    <div><span>Correctas</span><strong id="weapon-import-execution-successful">0</strong></div>
                    <div><span>Fallidas</span><strong id="weapon-import-execution-failed">0</strong></div>
                </div>
                <div id="weapon-import-execution-message" class="pf-cell-muted">Esperando inicio...</div>
            </div>
        </div>
    </div>

    @include('weapon-imports.partials.help')
</x-app-layout>

<script>
(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const page = document.querySelector('[data-weapon-import-page]');
    const panel = document.getElementById('weapon-import-execution-panel');
    const fill = document.getElementById('weapon-import-execution-fill');
    const left = document.getElementById('weapon-import-execution-left');
    const right = document.getElementById('weapon-import-execution-right');
    const processed = document.getElementById('weapon-import-execution-processed');
    const successful = document.getElementById('weapon-import-execution-successful');
    const failed = document.getElementById('weapon-import-execution-failed');
    const message = document.getElementById('weapon-import-execution-message');
    const forms = Array.from(document.querySelectorAll('.weapon-import-execute-form'));
    const discardButtons = Array.from(document.querySelectorAll('.weapon-import-discard-form button[type="submit"]'));

    if (!page || !panel || !fill || !left || !right || !processed || !successful || !failed || !message) return;

    const requestHeaders = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken,
    };

    const state = {
        running: false,
        statusUrl: page.dataset.selectedBatchStatusUrl || '',
        processUrl: page.dataset.selectedBatchProcessUrl || '',
        redirectUrl: page.dataset.selectedBatchRedirectUrl || '',
        sourceName: page.dataset.selectedBatchName || 'Lote',
    };

    const formatDuration = (seconds) => {
        if (!seconds || seconds <= 0) return 'Calculando...';
        const mins = Math.floor(seconds / 60);
        const secs = Math.round(seconds % 60);
        if (mins <= 0) return `${secs}s`;
        if (secs <= 0) return `${mins}m`;
        return `${mins}m ${secs}s`;
    };

    const setRunning = (running) => {
        state.running = running;
        panel.classList.toggle('hidden', !running);
        forms.forEach((form) => {
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = running || button.hasAttribute('data-force-disabled');
        });
        discardButtons.forEach((button) => button.disabled = running);
    };

    const updateUrlsFromPayload = (payload = {}) => {
        if (payload.status_url) state.statusUrl = payload.status_url;
        if (payload.process_url) state.processUrl = payload.process_url;
        if (payload.redirect_url) state.redirectUrl = payload.redirect_url;
    };

    const renderProgress = (progress = {}) => {
        const total = Number(progress.total_rows || 0);
        const processedRows = Number(progress.processed_rows || 0);
        const successfulRows = Number(progress.successful_rows || 0);
        const failedRows = Number(progress.failed_rows || 0);
        const percentage = total > 0 ? Math.round((processedRows / total) * 100) : 0;

        fill.style.width = `${percentage}%`;
        left.textContent = `${processedRows} / ${total} filas`;
        right.textContent = progress.status === 'processing'
            ? `ETA ${formatDuration(progress.eta_seconds)}`
            : (progress.status === 'executed' ? 'Completado' : 'Proceso detenido');
        processed.textContent = processedRows;
        successful.textContent = successfulRows;
        failed.textContent = failedRows;
        message.textContent = progress.status === 'failed'
            ? (progress.last_error || 'La ejecucion del lote se detuvo.')
            : (progress.status === 'executed'
                ? 'Carga completada. Redirigiendo...'
                : 'El lote se esta procesando. Puedes cambiar de pestana mientras termina.');
    };

    const readJson = async (response) => {
        try {
            return await response.json();
        } catch {
            return {};
        }
    };

    const finishIfTerminal = (progress = {}) => {
        if (progress.status === 'executed') {
            window.setTimeout(() => { window.location.href = state.redirectUrl; }, 800);
            return true;
        }

        if (progress.status === 'failed') {
            setRunning(false);
            return true;
        }

        return false;
    };

    const pollStatus = async () => {
        if (!state.statusUrl) return;

        try {
            const response = await fetch(state.statusUrl, { headers: requestHeaders });
            if (!response.ok) {
                window.setTimeout(pollStatus, 2000);
                return;
            }

            const payload = await readJson(response);
            updateUrlsFromPayload(payload);
            renderProgress(payload.progress);

            if (finishIfTerminal(payload.progress)) return;

            if (payload.progress?.status === 'processing') {
                window.setTimeout(state.processUrl ? processNextChunk : pollStatus, 800);
                return;
            }

            setRunning(false);
        } catch {
            window.setTimeout(pollStatus, 2000);
        }
    };

    const processNextChunk = async () => {
        if (!state.processUrl) {
            pollStatus();
            return;
        }

        try {
            const response = await fetch(state.processUrl, {
                method: 'POST',
                headers: requestHeaders,
            });
            const payload = await readJson(response);

            if (!response.ok) {
                message.textContent = payload.message || 'No se pudo continuar la ejecucion del lote.';
                setRunning(false);
                return;
            }

            updateUrlsFromPayload(payload);
            renderProgress(payload.progress);

            if (finishIfTerminal(payload.progress)) return;

            if (payload.progress?.status === 'processing') {
                window.setTimeout(processNextChunk, 150);
                return;
            }

            setRunning(false);
        } catch {
            window.setTimeout(pollStatus, 2000);
        }
    };

    const startExecution = async (form) => {
        setRunning(true);
        message.textContent = 'Iniciando ejecucion del lote...';

        try {
            const response = await fetch(form.dataset.startUrl, {
                method: 'POST',
                headers: requestHeaders,
            });
            const payload = await readJson(response);

            if (!response.ok) {
                message.textContent = payload.message || 'No se pudo iniciar la ejecucion del lote.';
                setRunning(false);
                return;
            }

            updateUrlsFromPayload({
                ...payload,
                process_url: form.dataset.processUrl || payload.process_url,
            });
            renderProgress(payload.progress);

            if (finishIfTerminal(payload.progress)) return;

            if (payload.progress?.status === 'processing') {
                window.setTimeout(processNextChunk, 150);
                return;
            }

            setRunning(false);
        } catch {
            message.textContent = 'No se pudo iniciar la ejecucion del lote.';
            setRunning(false);
        }
    };

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (state.running) return;
            startExecution(form);
        });
    });

    if (page.dataset.selectedBatchStatus === 'processing') {
        setRunning(true);
        window.setTimeout(processNextChunk, 150);
    }
})();
</script>
