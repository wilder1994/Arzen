@php
    $Status = \App\Services\Revista\RevistaWeaponListQuery::class;
    $required = \App\Support\RevistaWeaponPhotoSlots::requiredCount();
    $segments = [
        $Status::STATUS_ALL => [__('Todas'), $summary['total']],
        $Status::STATUS_REVIEW => [__('En revisión'), $summary['review']],
        $Status::STATUS_PENDING => [__('Pendientes'), $summary['pending']],
        $Status::STATUS_DONE => [__('Al día'), $summary['done']],
    ];
    $hasFilters = $filters['q'] !== '' || $filters['estado'] !== $Status::STATUS_ALL || $filters['usuario'] || $filters['impronta'] !== '';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="pf pf-head">
            <div class="pf-head__title">
                <h2>{{ __('Revista armas') }}</h2>
                <span class="pf-head__sub">{{ __('Fotos de campo, aceptación e informes') }}</span>
            </div>

            <div class="pf-keystats">
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $summary['total'] }}</span>
                    <span class="pf-keystats__label">{{ __('armas') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $summary['review'] }}</span>
                    <span class="pf-keystats__label">{{ __('en revisión') }}</span>
                </span>
                <span class="pf-keystats__item">
                    <span class="pf-keystats__value">{{ $summary['done'] }}</span>
                    <span class="pf-keystats__label">{{ __('al día') }}</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="sj-page-shell sj-page-shell--wide">
            <section class="pf wd rv">
                @include('revista-armas.partials.tabs', ['active' => 'armas'])

                @if (session('status'))
                    <div class="wd-flash wd-flash--ok" role="status"><p>{{ session('status') }}</p></div>
                @endif
                @if (session('revista_warning'))
                    <div class="wd-flash wd-flash--warn" role="alert"><p>{{ session('revista_warning') }}</p></div>
                @endif
                @if ($acceptedReports->isNotEmpty())
                    <div class="wd-flash wd-flash--ok" role="status">
                        <p class="wd-flash__title">{{ __('Informe con membrete generado') }}</p>
                        @foreach ($acceptedReports as $report)
                            <p>
                                {{ $report->fieldUser?->name ?? '—' }} · {{ trans_choice('{1} 1 arma|[2,*] :count armas', $report->weapons_count, ['count' => $report->weapons_count]) }}
                                —
                                <a class="wd-flash__link" href="{{ route('revista-armas.informes.download', [$report, 'pdf']) }}">{{ __('Descargar PDF') }}</a>
                                ·
                                <a class="wd-flash__link" href="{{ route('revista-armas.informes.download', [$report, 'word']) }}">{{ __('Descargar Word') }}</a>
                            </p>
                        @endforeach
                    </div>
                @endif

                <form method="GET" action="{{ route('revista-armas.index') }}" class="pf-toolbar" id="revista-filters">
                    <label class="pf-search">
                        <svg width="11" height="11" viewBox="0 0 11 11" aria-hidden="true">
                            <circle cx="4.7" cy="4.7" r="3.2" fill="none" stroke="currentColor"/>
                            <path d="m7.2 7.2 2.6 2.6" stroke="currentColor"/>
                        </svg>
                        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Serie, marca, cliente, puesto, trabajador…') }}" autocomplete="off">
                    </label>

                    <div class="pf-segmented" role="group" aria-label="{{ __('Estado') }}">
                        @foreach ($segments as $key => [$label, $count])
                            <a href="{{ request()->fullUrlWithQuery(['estado' => $key === $Status::STATUS_ALL ? null : $key, 'page' => null]) }}" class="{{ $filters['estado'] === $key ? 'is-active' : '' }}">{{ $label }} <span>{{ $count }}</span></a>
                        @endforeach
                    </div>

                    <select name="usuario" class="pf-select" aria-label="{{ __('Usuario de campo') }}" data-auto-submit>
                        <option value="">{{ __('Todo campo') }}</option>
                        @foreach ($fieldUsers as $fieldUser)
                            <option value="{{ $fieldUser->id }}" @selected($filters['usuario'] === $fieldUser->id)>{{ $fieldUser->name }}</option>
                        @endforeach
                    </select>

                    <select name="impronta" class="pf-select" aria-label="{{ __('Impronta') }}" data-auto-submit>
                        <option value="">{{ __('Impronta: todas') }}</option>
                        <option value="con" @selected($filters['impronta'] === 'con')>{{ __('Con impronta') }}</option>
                        <option value="sin" @selected($filters['impronta'] === 'sin')>{{ __('Sin impronta') }}</option>
                    </select>

                    @if ($filters['estado'] !== $Status::STATUS_ALL)
                        <input type="hidden" name="estado" value="{{ $filters['estado'] }}">
                    @endif

                    @if ($hasFilters)
                        <a href="{{ route('revista-armas.index') }}" class="pf-link">{{ __('Limpiar') }}</a>
                    @endif

                    <span class="pf-toolbar__spacer"></span>
                    <span class="pf-toolbar__meta">{{ trans_choice('{1} 1 arma|[0,*] :count armas', $weapons->total(), ['count' => $weapons->total()]) }}</span>
                    <a href="{{ route('revista-armas.formato.vacio') }}" class="pf-btn">{{ __('Excel vacío') }}</a>
                    <button type="button" class="pf-btn" id="revista-excel-datos" title="{{ __('Usa las armas marcadas o, si no hay ninguna, todas las del filtro actual.') }}">{{ __('Excel con datos') }}</button>
                    <button type="button" class="pf-btn pf-btn--primary" data-revista-open-assign>{{ __('Enviar a campo') }}</button>
                </form>

                <form method="POST" action="{{ route('revista-armas.accept') }}" id="revista-bulk">
                    @csrf
                    @foreach (['q', 'estado', 'usuario', 'impronta'] as $name)
                        @if (filled($filters[$name]))
                            <input type="hidden" name="{{ $name }}" value="{{ $filters[$name] }}">
                        @endif
                    @endforeach

                    <div class="rv-bulk" data-bulk hidden>
                        <span><span class="rv-bulk__count" data-bulk-count>0</span> {{ __('seleccionadas') }}</span>
                        <span class="pf-toolbar__meta" data-bulk-hint></span>
                        <span class="pf-toolbar__spacer"></span>
                        <button type="button" class="pf-link" data-bulk-clear>{{ __('Quitar selección') }}</button>
                        <button type="submit" class="pf-btn" data-bulk-report formaction="{{ route('revista-armas.informes.generate') }}" disabled title="{{ __('Genera el informe con las armas marcadas que ya tienen las fotos aceptadas en este periodo.') }}">{{ __('Generar informe') }}</button>
                        <button type="submit" class="pf-btn pf-btn--primary" data-bulk-accept disabled title="{{ __('Pasa las fotos a la ficha del arma y marca la impronta. No genera informe.') }}">{{ __('Aceptar fotos') }}</button>
                    </div>

                    <div class="pf-table">
                        <div class="pf-row pf-row--head rv-row rv-row--weapons">
                            <span><input type="checkbox" data-select-all aria-label="{{ __('Seleccionar todas') }}"></span>
                            <span>{{ __('Cliente') }}</span>
                            <span>{{ __('Puesto o trabajador') }}</span>
                            <span>{{ __('Arma') }}</span>
                            <span>{{ __('Serie') }}</span>
                            <span>{{ __('Calibre') }}</span>
                            <span>{{ __('Campo') }}</span>
                            <span>{{ __('Estado') }}</span>
                            <span>{{ __('Impronta') }}</span>
                            <span></span>
                        </div>

                        @forelse ($rows as $row)
                            @php
                                $weapon = $row['weapon'];
                                $staging = $row['staging'];
                            @endphp
                            <div class="pf-row rv-row rv-row--weapons" data-weapon-row data-complete="{{ $staging && $staging['complete'] ? 1 : 0 }}" data-accepted="{{ $row['accepted'] ? 1 : 0 }}">
                                <span>
                                    <input type="checkbox" name="weapon_ids[]" value="{{ $weapon->id }}" data-select aria-label="{{ $weapon->serial_number }}">
                                </span>
                                <span class="pf-cell-trunc" title="{{ $weapon->activeClientAssignment?->client?->name }}">{{ $weapon->activeClientAssignment?->client?->name ?? '—' }}</span>
                                <span class="rv-cell-stack">
                                    @if ($weapon->activePostAssignment?->post)
                                        <span>{{ __('Puesto') }}: {{ $weapon->activePostAssignment->post->name }}</span>
                                    @endif
                                    @if ($weapon->activeWorkerAssignment?->worker)
                                        <span class="pf-cell-muted">{{ __('Trabajador') }}: {{ $weapon->activeWorkerAssignment->worker->name }}</span>
                                    @endif
                                    @if (! $weapon->activePostAssignment?->post && ! $weapon->activeWorkerAssignment?->worker)
                                        <span class="rv-none">—</span>
                                    @endif
                                </span>
                                <span class="pf-cell-trunc">{{ trim(($weapon->weapon_type ?? '').' '.($weapon->brand ?? '')) ?: '—' }}</span>
                                <span class="pf-cell-trunc pf-num">{{ $weapon->serial_number ?? '—' }}</span>
                                <span class="pf-cell-trunc">{{ $weapon->caliber ?? '—' }}</span>
                                <span class="pf-cell-trunc pf-cell-muted" title="{{ $weapon->fieldUsers->pluck('name')->implode(', ') }}">{{ $weapon->fieldUsers->pluck('name')->implode(', ') ?: '—' }}</span>
                                <span class="pf-state">
                                    @if ($row['status'] === $Status::STATUS_REVIEW)
                                        <i class="pf-dot pf-dot--warn"></i>
                                        {{ __('En revisión') }} · <span class="pf-num">{{ $staging['count'] }}/{{ $required }}</span>
                                    @elseif ($row['status'] === $Status::STATUS_DONE)
                                        <i class="pf-dot pf-dot--ok"></i> {{ __('Al día') }}@if ($row['accepted']) · <span class="pf-tag">{{ __('Aceptada') }}</span>@endif
                                    @else
                                        <i class="pf-dot"></i> {{ __('Pendiente') }} · <span class="pf-num">{{ $row['official'] }}/{{ $required }}</span>
                                    @endif
                                </span>
                                <span>
                                    @if ($row['imprint'])
                                        <span class="rv-ok" title="{{ __('Foto de impronta aceptada y vigente en el ciclo del programador') }}" aria-label="{{ __('Impronta recibida') }}">&#10003;</span>
                                    @else
                                        <span class="rv-none" aria-label="{{ __('Impronta pendiente') }}">&mdash;</span>
                                    @endif
                                </span>
                                <button type="button" class="pf-cell-action pf-link" data-revista-photos="{{ route('revista-armas.photos', $weapon) }}">
                                    {{ $row['status'] === $Status::STATUS_REVIEW ? __('Revisar') : __('Fotos') }}
                                </button>
                            </div>
                        @empty
                            <div class="pf-empty">{{ $hasFilters ? __('Ninguna arma coincide con los filtros.') : __('No hay armas en esta revista.') }}</div>
                        @endforelse
                    </div>
                </form>

                <div class="mt-3">{{ $weapons->links() }}</div>
            </section>
        </div>
    </div>

    <div id="revista-excel-preview" class="pf-modal wd hidden" role="dialog" aria-modal="true" aria-labelledby="revista-excel-preview-title">
        <div class="pf-modal__backdrop" data-revista-excel-close></div>
        <div class="pf pf-modal__dialog pf-modal__dialog--xl">
            <div class="pf-modal__header">
                <h3 class="pf-modal__title" id="revista-excel-preview-title">{{ __('Relación para revista') }}</h3>
                <button type="button" class="pf-modal__close" data-revista-excel-close aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>
            <div class="pf-modal__body">
                <div class="rv-excel-options">
                    <label class="grid gap-1">
                        <span class="pf-eyebrow">{{ __('Fecha del reporte') }}</span>
                        <input type="date" id="revista-excel-date" class="pf-input" value="{{ now()->toDateString() }}">
                    </label>
                    <fieldset class="rv-excel-date-mode">
                        <legend class="pf-eyebrow">{{ __('Fecha en el archivo') }}</legend>
                        <label class="rv-excel-date-mode__option">
                            <input type="radio" name="revista_excel_include_date" value="1" checked>
                            <span>{{ __('Con fecha') }}</span>
                        </label>
                        <label class="rv-excel-date-mode__option">
                            <input type="radio" name="revista_excel_include_date" value="0">
                            <span>{{ __('Sin fecha') }}</span>
                        </label>
                    </fieldset>
                </div>
                <p class="pf-modal__note" id="revista-excel-preview-note"></p>
                <div class="rv-excel-preview" id="revista-excel-preview-table"></div>
            </div>
            <div class="pf-modal__footer">
                <span class="pf-modal__note" id="revista-excel-preview-count"></span>
                <span class="pf-modal__actions">
                    <button type="button" class="pf-btn" data-revista-excel-close>{{ __('Cancelar') }}</button>
                    <button type="button" class="pf-btn pf-btn--primary" id="revista-excel-confirm">{{ __('Descargar') }}</button>
                </span>
            </div>
        </div>
    </div>

    <div id="revista-assign" class="pf-modal wd hidden" role="dialog" aria-modal="true" aria-labelledby="revista-assign-title">
        <div class="pf-modal__backdrop" data-revista-close></div>
        <form method="POST" action="{{ route('revista-armas.assign') }}" class="pf pf-modal__dialog pf-modal__dialog--lg">
            @csrf
            <div class="pf-modal__header">
                <h3 class="pf-modal__title" id="revista-assign-title">{{ __('Enviar a campo') }}</h3>
                <button type="button" class="pf-modal__close" data-revista-close aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>
            <div class="pf-modal__body">
                <div class="rv-assign-filters">
                    <label class="grid gap-1">
                        <span class="pf-eyebrow">{{ __('Usuario de campo') }}</span>
                        <select id="field_user_id" name="field_user_id" class="pf-select" required>
                            <option value="">{{ __('Seleccione') }}</option>
                            @foreach ($fieldUsers as $fieldUser)
                                <option value="{{ $fieldUser->id }}">{{ $fieldUser->name }} · {{ $fieldUser->email }}</option>
                            @endforeach
                        </select>
                    </label>

                    <div class="grid gap-1">
                        <span class="pf-eyebrow">{{ __('Armas') }}</span>
                        <label class="pf-search">
                            <svg width="11" height="11" viewBox="0 0 11 11" aria-hidden="true">
                                <circle cx="4.7" cy="4.7" r="3.2" fill="none" stroke="currentColor"/>
                                <path d="m7.2 7.2 2.6 2.6" stroke="currentColor"/>
                            </svg>
                            <input id="revista-weapon-search" type="search" placeholder="{{ __('Serie, marca, cliente, puesto o trabajador') }}" autocomplete="off" style="width: 100%;">
                        </label>
                    </div>
                </div>

                <div id="revista-assign-ids"></div>
                <div class="rv-assign-list" id="revista-weapon-results"></div>
            </div>
            <div class="pf-modal__footer">
                <span class="pf-modal__note" id="revista-assign-count">{{ __('0 armas marcadas') }}</span>
                <span class="pf-modal__actions">
                    <button type="button" class="pf-btn" data-revista-close>{{ __('Cancelar') }}</button>
                    <button type="submit" class="pf-btn pf-btn--primary">{{ __('Enviar') }}</button>
                </span>
            </div>
        </form>
    </div>

    <div id="revista-photos" class="pf-modal wd hidden" role="dialog" aria-modal="true" aria-labelledby="revista-photos-title">
        <div class="pf-modal__backdrop" data-revista-close></div>
        <div class="pf pf-modal__dialog pf-modal__dialog--lg">
            <div class="pf-modal__header">
                <h3 class="pf-modal__title" id="revista-photos-title">{{ __('Fotos') }} <small id="revista-photos-serial"></small></h3>
                <button type="button" class="pf-modal__close" data-revista-close aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>
            <div id="revista-photos-body" class="pf-modal__body"></div>
            <div class="pf-modal__footer">
                <span class="pf-modal__note">{{ __('Al aceptar, las fotos pasan a la ficha del arma y se marca la impronta. El informe se genera aparte desde el listado.') }}</span>
                <span class="pf-modal__actions">
                    <button type="button" class="pf-btn" data-revista-close>{{ __('Cerrar') }}</button>
                </span>
            </div>
        </div>
    </div>

    <div id="revista-accept-confirm" class="pf-modal wd hidden" role="dialog" aria-modal="true" aria-labelledby="revista-accept-confirm-title">
        <div class="pf-modal__backdrop" data-revista-close></div>
        <div class="pf pf-modal__dialog pf-modal__dialog--md">
            <div class="pf-modal__header">
                <h3 class="pf-modal__title" id="revista-accept-confirm-title">{{ __('Confirmar aceptación') }}</h3>
                <button type="button" class="pf-modal__close" data-revista-close aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>
            <form method="POST" id="revista-accept-confirm-form" action="#">
                @csrf
                <input type="hidden" name="confirm_accept" value="1">
                <div class="pf-modal__body">
                    <p class="pf-modal__note" id="revista-accept-confirm-text" style="font-size: .75rem; color: var(--pf-text);"></p>
                    <div id="revista-accept-confirm-fields"></div>
                </div>
                <div class="pf-modal__footer">
                    <span class="pf-modal__note">{{ __('Las ya aceptadas no se modifican.') }}</span>
                    <span class="pf-modal__actions">
                        <button type="button" class="pf-btn" data-revista-close>{{ __('Cancelar') }}</button>
                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Continuar') }}</button>
                    </span>
                </div>
            </form>
        </div>
    </div>
    <div id="revista-conflict" class="pf-modal wd hidden" role="dialog" aria-modal="true" aria-labelledby="revista-conflict-title">
        <div class="pf-modal__backdrop" data-revista-close></div>
        <div class="pf pf-modal__dialog pf-modal__dialog--md">
            <div class="pf-modal__header">
                <h3 class="pf-modal__title" id="revista-conflict-title">{{ __('Hay armas que ya están en un informe') }}</h3>
                <button type="button" class="pf-modal__close" data-revista-close aria-label="{{ __('Cerrar') }}">&times;</button>
            </div>
            <form method="POST" id="revista-conflict-form" action="#">
                @csrf
                <div class="pf-modal__body">
                    <p class="pf-modal__note" style="font-size: .75rem; color: var(--pf-text);">{{ __('Algunas armas que va a aceptar ya figuran en un informe de este periodo. ¿Desea crear otro informe o reemplazar el informe existente?') }}</p>
                    <div id="revista-conflict-list" style="display:grid;gap:.4rem;margin-top:.5rem"></div>
                    <p class="pf-modal__note" id="revista-conflict-warning" style="margin-top:.5rem"></p>
                    <div id="revista-conflict-fields"></div>
                </div>
                <div class="pf-modal__footer">
                    <span class="pf-modal__note">{{ __('Al reemplazar, el informe anterior se elimina y sus armas pasan al informe nuevo.') }}</span>
                    <span class="pf-modal__actions">
                        <button type="button" class="pf-btn" data-revista-close>{{ __('Cancelar') }}</button>
                        <button type="submit" name="report_decision" value="new" class="pf-btn">{{ __('Crear otro informe') }}</button>
                        <button type="submit" name="report_decision" value="replace" class="pf-btn pf-btn--primary" id="revista-conflict-replace">{{ __('Reemplazar informe') }}</button>
                    </span>
                </div>
            </form>
        </div>
    </div>
    @if ($assignmentNotice)
        <div id="revista-notice" class="pf-modal wd" role="dialog" aria-modal="true">
            <div class="pf-modal__backdrop" data-revista-close></div>
            <div class="pf pf-modal__dialog pf-modal__dialog--md">
                <div class="pf-modal__header">
                    <h3 class="pf-modal__title">{{ __('Armas asignadas') }}</h3>
                    <button type="button" class="pf-modal__close" data-revista-close aria-label="{{ __('Cerrar') }}">&times;</button>
                </div>
                <div class="pf-modal__body">
                    <p class="pf-modal__note" style="font-size: 0.75rem; color: var(--pf-text);">
                        {{ __('Sus armas han sido asignadas correctamente. Informe al usuario de campo :field que actualice la página y revise. El usuario y la contraseña son los mismos que le compartió :owner.', [
                            'field' => $assignmentNotice['field_name'],
                            'owner' => $assignmentNotice['owner_name'],
                        ]) }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    @push('scripts')
        <script>
            (() => {
                document.querySelectorAll('.pf-modal').forEach((modal) => document.body.appendChild(modal));
                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const searchUrl = @json(route('revista-armas.weapons.search'));
                const excelPreviewUrl = @json(route('revista-armas.formato.datos.preview'));
                const excelDownloadUrl = @json(route('revista-armas.formato.datos'));
                const approveUrl = @json(route('revista-armas.review.approve', ['weapon' => '__W__', 'fieldUser' => '__U__']));
                const rejectUrl = @json(route('revista-armas.review.reject', ['weapon' => '__W__', 'fieldUser' => '__U__']));
                const i18n = {
                    noResults: @json(__('Sin resultados.')),
                    noPhoto: @json(__('Sin foto')),
                    unavailable: @json(__('Foto no disponible')),
                    report: @json(__('Informe')),
                    acceptConfirm: @json(__('Se aceptarán :n armas. :a armas ya fueron aceptadas y no se modificarán. ¿Desea continuar o cancelar?')),
                    serials: @json(__('Armas en común')),
                    replaceReport: @json(__('Reemplazar informe')),
                    replaceReports: @json(__('Reemplazar informes')),
                    cannotReplace: @json(__('No tiene permiso para reemplazar alguno de estos informes; cree uno nuevo.')),
                    official: @json(__('Fotos oficiales')),
                    pending: @json(__('Pendientes de aceptar')),
                    accept: @json(__('Aceptar fotos')),
                    reject: @json(__('Rechazar')),
                    incomplete: @json(__('Incompleto')),
                    complete: @json(__('Completo')),
                    marked: @json(__(':n armas marcadas')),
                    selectVisible: @json(__('Seleccionar visibles')),
                    selectHint: @json(__(':n por aceptar · :a ya aceptadas')),
                    client: @json(__('Cliente')),
                    place: @json(__('Puesto o trabajador')),
                    type: @json(__('Tipo')),
                    serial: @json(__('Serie')),
                };

                const escapeHtml = (value) => String(value ?? '')
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

                // Modales
                const open = (id) => document.getElementById(id)?.classList.remove('hidden');
                const closeModal = (el) => el?.classList.add('hidden');
                document.querySelectorAll('[data-revista-close]').forEach((node) => {
                    node.addEventListener('click', () => closeModal(node.closest('.pf-modal')));
                });
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') document.querySelectorAll('.pf-modal:not(.hidden)').forEach(closeModal);
                });

                // Filtros
                document.querySelectorAll('[data-auto-submit]').forEach((select) => {
                    select.addEventListener('change', () => select.form.submit());
                });

                // Selección masiva
                const rows = Array.from(document.querySelectorAll('[data-weapon-row]'));
                const selectAll = document.querySelector('[data-select-all]');
                const bulk = document.querySelector('[data-bulk]');
                const bulkCount = document.querySelector('[data-bulk-count]');
                const bulkHint = document.querySelector('[data-bulk-hint]');
                const bulkAccept = document.querySelector('[data-bulk-accept]');
                const bulkReport = document.querySelector('[data-bulk-report]');
                const checks = () => rows.map((row) => row.querySelector('[data-select]'));

                const syncBulk = () => {
                    const selected = rows.filter((row) => row.querySelector('[data-select]').checked);
                    const ready = selected.filter((row) => row.dataset.complete === '1').length;
                    const accepted = selected.filter((row) => row.dataset.accepted === '1').length;
                    rows.forEach((row) => row.classList.toggle('is-selected', row.querySelector('[data-select]').checked));
                    bulk.hidden = selected.length === 0;
                    bulkCount.textContent = selected.length;
                    bulkHint.textContent = i18n.selectHint.replace(':n', ready).replace(':a', accepted);
                    bulkAccept.disabled = ready === 0 && accepted === 0;
                    bulkReport.disabled = accepted === 0;
                    if (selectAll) {
                        selectAll.checked = selected.length > 0 && selected.length === rows.length;
                        selectAll.indeterminate = selected.length > 0 && selected.length < rows.length;
                    }
                };
                rows.forEach((row) => row.querySelector('[data-select]').addEventListener('change', syncBulk));
                selectAll?.addEventListener('change', () => {
                    checks().forEach((box) => { box.checked = selectAll.checked; });
                    syncBulk();
                });
                document.querySelector('[data-bulk-clear]')?.addEventListener('click', () => {
                    checks().forEach((box) => { box.checked = false; });
                    syncBulk();
                });

                // Enviar a campo
                const results = document.getElementById('revista-weapon-results');
                const search = document.getElementById('revista-weapon-search');
                const assignCount = document.getElementById('revista-assign-count');
                const assignIds = document.getElementById('revista-assign-ids');
                const assignForm = document.querySelector('#revista-assign form');
                const selectedWeaponIds = new Set();

                const syncAssignSelection = () => {
                    assignIds.innerHTML = [...selectedWeaponIds]
                        .map((id) => `<input type="hidden" name="weapon_ids[]" value="${escapeHtml(id)}">`)
                        .join('');
                    assignCount.textContent = i18n.marked.replace(':n', selectedWeaponIds.size);
                    const visible = [...results.querySelectorAll('[data-assign-weapon]')];
                    const selectVisible = results.querySelector('[data-assign-select-visible]');
                    if (selectVisible) {
                        const checkedVisible = visible.filter((box) => box.checked).length;
                        selectVisible.checked = visible.length > 0 && checkedVisible === visible.length;
                        selectVisible.indeterminate = checkedVisible > 0 && checkedVisible < visible.length;
                    }
                    results.querySelectorAll('.rv-row--assign[data-assign-row]').forEach((row) => {
                        row.classList.toggle('is-selected', selectedWeaponIds.has(row.dataset.assignRow));
                    });
                };

                const renderWeapons = (items) => {
                    if (!items.length) {
                        results.innerHTML = `<div class="pf-empty">${i18n.noResults}</div>`;
                        syncAssignSelection();
                        return;
                    }

                    const head = `
                        <div class="pf-row pf-row--head rv-row rv-row--assign">
                            <span><input type="checkbox" data-assign-select-visible aria-label="${i18n.selectVisible}"></span>
                            <span>${i18n.client}</span><span>${i18n.place}</span><span>${i18n.type}</span><span>${i18n.serial}</span>
                        </div>`;
                    const body = items.map((item) => {
                        const id = String(item.id);
                        const assignment = (item.assignment || []).map((line) => `<span>${escapeHtml(line)}</span>`).join('') || '<span class="rv-none">—</span>';
                        const checked = selectedWeaponIds.has(id) ? ' checked' : '';

                        return `
                            <label class="pf-row rv-row rv-row--assign" data-assign-row="${escapeHtml(id)}" style="cursor:pointer">
                                <span><input type="checkbox" data-assign-weapon value="${escapeHtml(id)}" aria-label="${escapeHtml(item.serial_number || '')}"${checked}></span>
                                <span class="pf-cell-trunc">${escapeHtml(item.client_name || '—')}</span>
                                <span class="rv-cell-stack">${assignment}</span>
                                <span class="pf-cell-trunc">${escapeHtml(item.weapon_type || '—')}</span>
                                <span class="pf-cell-trunc pf-num">${escapeHtml(item.serial_number || '—')}</span>
                            </label>`;
                    }).join('');

                    results.innerHTML = head + body;
                    results.querySelectorAll('[data-assign-weapon]').forEach((box) => {
                        box.addEventListener('change', () => {
                            if (box.checked) selectedWeaponIds.add(box.value);
                            else selectedWeaponIds.delete(box.value);
                            syncAssignSelection();
                        });
                    });
                    results.querySelector('[data-assign-select-visible]')?.addEventListener('change', (event) => {
                        const checked = event.currentTarget.checked;
                        results.querySelectorAll('[data-assign-weapon]').forEach((box) => {
                            box.checked = checked;
                            if (checked) selectedWeaponIds.add(box.value);
                            else selectedWeaponIds.delete(box.value);
                        });
                        syncAssignSelection();
                    });
                    syncAssignSelection();
                };

                let timer = null;
                let searchRequest = 0;
                const loadWeapons = () => {
                    const requestId = ++searchRequest;
                    const params = new URLSearchParams({ q: search.value || '' });
                    fetch(`${searchUrl}?${params}`, { headers: { 'Accept': 'application/json' } })
                        .then((response) => response.json())
                        .then((data) => {
                            if (requestId !== searchRequest) return;
                            renderWeapons(data.items || []);
                        });
                };
                search?.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(loadWeapons, 250);
                });
                document.querySelector('[data-revista-open-assign]')?.addEventListener('click', () => {
                    selectedWeaponIds.clear();
                    if (search) search.value = '';
                    syncAssignSelection();
                    open('revista-assign');
                    loadWeapons();
                });
                assignForm?.addEventListener('submit', (event) => {
                    syncAssignSelection();
                    if (selectedWeaponIds.size === 0) {
                        event.preventDefault();
                    }
                });

                // Aceptación masiva con armas que ya estaban aceptadas
                const acceptConfirm = @json(session('revista_accept_confirm'));
                if (acceptConfirm) {
                    const form = document.getElementById('revista-accept-confirm-form');
                    form.action = acceptConfirm.action;
                    const fields = [];
                    (acceptConfirm.weapon_ids || []).forEach((id) => fields.push(['weapon_ids[]', id]));
                    Object.entries(acceptConfirm.filters || {}).forEach(([name, value]) => fields.push([name, value]));
                    document.getElementById('revista-accept-confirm-fields').innerHTML = fields
                        .map(([name, value]) => `<input type="hidden" name="${escapeHtml(name)}" value="${escapeHtml(value)}">`).join('');
                    document.getElementById('revista-accept-confirm-text').textContent = i18n.acceptConfirm
                        .replace(':n', acceptConfirm.to_accept).replace(':a', acceptConfirm.already);
                    open('revista-accept-confirm');
                }
                // Informes ya existentes con las mismas armas en el periodo
                const conflictForm = document.getElementById('revista-conflict-form');
                const showConflict = (conflict) => {
                    if (!conflict || !conflictForm) return;
                    conflictForm.action = conflict.action;
                    const fields = [];
                    (conflict.weapon_ids || []).forEach((id) => fields.push(['weapon_ids[]', id]));
                    Object.entries(conflict.filters || {}).forEach(([name, value]) => fields.push([name, value]));
                    document.getElementById('revista-conflict-fields').innerHTML = fields
                        .map(([name, value]) => `<input type="hidden" name="${escapeHtml(name)}" value="${escapeHtml(value)}">`).join('');
                    document.getElementById('revista-conflict-list').innerHTML = (conflict.reports || []).map((report) => `
                        <div class="rv-review"><strong>${i18n.report} ${escapeHtml(report.label)}</strong>
                        <div class="pf-cell-muted">${i18n.serials}: ${escapeHtml((report.serials || []).join(', '))}</div></div>`).join('');
                    const blocked = (conflict.reports || []).some((report) => !report.can_replace);
                    const replace = document.getElementById('revista-conflict-replace');
                    replace.disabled = blocked;
                    replace.textContent = (conflict.reports || []).length === 1
                        ? `${i18n.replaceReport} #${conflict.reports[0].id}`
                        : i18n.replaceReports;
                    document.getElementById('revista-conflict-warning').textContent = blocked ? i18n.cannotReplace : '';
                    open('revista-conflict');
                };
                const flashedConflict = @json(session('revista_conflict'));
                if (flashedConflict) showConflict(flashedConflict);
                // Revisión de fotos
                const slotCard = (slot) => `
                    <figure class="rv-slot">
                        <div class="rv-slot__frame">${slot.url ? `<img src="${escapeHtml(slot.url)}" alt="" loading="lazy" onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'rv-slot__empty',textContent:'${i18n.unavailable}'}))">` : `<span class="rv-slot__empty">${i18n.noPhoto}</span>`}</div>
                        <figcaption>${escapeHtml(slot.label)}</figcaption>
                    </figure>`;

                const paintPhotos = (data) => {
                    document.getElementById('revista-photos-serial').textContent = data.weapon.serial_number || '';
                    const reviews = (data.reviews || []).map((review) => `
                        <div class="rv-review">
                            <div class="rv-review__head">
                                <strong>${escapeHtml(review.name)} <span class="pf-tag">${review.complete ? i18n.complete : i18n.incomplete}</span></strong>
                                <span class="pf-modal__actions">
                                    <button type="button" class="pf-btn" data-review="reject" data-user="${review.field_user_id}">${i18n.reject}</button>
                                    <button type="button" class="pf-btn pf-btn--primary" data-review="approve" data-user="${review.field_user_id}" ${review.complete ? '' : 'disabled'}>${i18n.accept}</button>
                                </span>
                            </div>
                            <div class="rv-slots">${review.slots.map(slotCard).join('')}</div>
                        </div>`).join('');

                    const body = document.getElementById('revista-photos-body');
                    body.innerHTML = `
                        ${reviews ? `<div><p class="rv-section-title">${i18n.pending}</p><div style="display:grid;gap:.5rem">${reviews}</div></div>` : ''}
                        <div><p class="rv-section-title">${i18n.official}</p><div class="rv-slots">${data.slots.map(slotCard).join('')}</div></div>`;

                    body.querySelectorAll('[data-review]').forEach((button) => {
                        button.addEventListener('click', () => {
                            const template = button.dataset.review === 'approve' ? approveUrl : rejectUrl;
                            const url = template.replace('__W__', data.weapon.id).replace('__U__', button.dataset.user);
                            button.disabled = true;
                            fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' } })
                                .then(async (response) => {
                                    if (response.status === 409) {
                                        const payload = await response.json();
                                        button.disabled = false;
                                        closeModal(document.getElementById('revista-photos'));
                                        showConflict(payload.conflict);
                                        return;
                                    }
                                    window.location.reload();
                                });
                        });
                    });
                };

                document.querySelectorAll('[data-revista-photos]').forEach((button) => {
                    button.addEventListener('click', () => {
                        fetch(button.dataset.revistaPhotos, { headers: { 'Accept': 'application/json' } })
                            .then((response) => response.json())
                            .then((data) => {
                                paintPhotos(data);
                                open('revista-photos');
                            });
                    });
                });

                const excelModal = document.getElementById('revista-excel-preview');
                const excelButton = document.getElementById('revista-excel-datos');
                const excelDate = document.getElementById('revista-excel-date');
                const excelNote = document.getElementById('revista-excel-preview-note');
                const excelCount = document.getElementById('revista-excel-preview-count');
                const excelTable = document.getElementById('revista-excel-preview-table');
                const excelConfirm = document.getElementById('revista-excel-confirm');
                const bulkForm = document.getElementById('revista-bulk');
                const includeDateInputs = Array.from(document.querySelectorAll('input[name="revista_excel_include_date"]'));
                let excelPreviewRows = [];
                let excelPreviewHeaders = [];

                const excelIncludeDate = () => includeDateInputs.find((input) => input.checked)?.value !== '0';
                const excelDateValue = () => {
                    if (!excelIncludeDate() || !excelDate?.value) return '';
                    const [year, month, day] = excelDate.value.split('-');
                    return year && month && day ? `${year.slice(-2)}-${month}-${day}` : '';
                };
                const closeExcelModal = () => excelModal?.classList.add('hidden');
                const paintExcelPreview = () => {
                    if (!excelTable) return;
                    const dateValue = excelDateValue();
                    const headers = excelPreviewHeaders.map((header) => `<th>${escapeHtml(header)}</th>`).join('');
                    const body = excelPreviewRows.map((row) => {
                        const cells = row.map((value, index) => `<td>${escapeHtml(index === 2 ? dateValue : value)}</td>`).join('');
                        return `<tr>${cells}</tr>`;
                    }).join('');
                    excelTable.innerHTML = `<table><thead><tr>${headers}</tr></thead><tbody>${body}</tbody></table>`;
                    if (excelDate) excelDate.disabled = !excelIncludeDate();
                };
                const loadExcelPreview = async () => {
                    if (!bulkForm) return;
                    const payload = new FormData(bulkForm);
                    payload.set('include_date', excelIncludeDate() ? '1' : '0');
                    if (excelDate?.value) payload.set('review_date', excelDate.value);
                    const response = await fetch(excelPreviewUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                        body: payload,
                    });
                    if (!response.ok) return;
                    const data = await response.json();
                    excelPreviewHeaders = Array.isArray(data.headers) ? data.headers : [];
                    excelPreviewRows = Array.isArray(data.rows) ? data.rows : [];
                    if (excelCount) {
                        excelCount.textContent = data.count === 1 ? @json(__('1 arma')) : `${data.count} ${@json(__('armas'))}`;
                    }
                    if (excelNote) {
                        excelNote.textContent = data.truncated
                            ? @json(__('Se muestra una vista previa de las primeras 50 armas. La descarga incluye todas las del filtro o la selección.'))
                            : @json(__('Vista previa de la relación para revista FO-OP-03 con los datos que se van a descargar.'));
                    }
                    if (excelConfirm) excelConfirm.disabled = !data.count;
                    paintExcelPreview();
                };

                excelButton?.addEventListener('click', async () => {
                    await loadExcelPreview();
                    excelModal?.classList.remove('hidden');
                });
                includeDateInputs.forEach((input) => input.addEventListener('change', paintExcelPreview));
                excelDate?.addEventListener('change', paintExcelPreview);
                document.querySelectorAll('[data-revista-excel-close]').forEach((node) => {
                    node.addEventListener('click', closeExcelModal);
                });
                excelConfirm?.addEventListener('click', () => {
                    if (!bulkForm) return;
                    bulkForm.querySelectorAll('[data-excel-export-field]').forEach((node) => node.remove());
                    const includeField = document.createElement('input');
                    includeField.type = 'hidden';
                    includeField.name = 'include_date';
                    includeField.value = excelIncludeDate() ? '1' : '0';
                    includeField.dataset.excelExportField = '1';
                    bulkForm.appendChild(includeField);
                    if (excelIncludeDate() && excelDate?.value) {
                        const dateField = document.createElement('input');
                        dateField.type = 'hidden';
                        dateField.name = 'review_date';
                        dateField.value = excelDate.value;
                        dateField.dataset.excelExportField = '1';
                        bulkForm.appendChild(dateField);
                    }
                    bulkForm.action = excelDownloadUrl;
                    bulkForm.submit();
                });
            })();
        </script>
    @endpush
    @include('revista-armas.partials.help')
</x-app-layout>
