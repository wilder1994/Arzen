@php
    use App\Models\WeaponIncident;
    use App\Models\WeaponIncidentUpdate;
    use Illuminate\Support\Facades\Route;

    $statusOptions = $statusOptions ?? [];
    $returnPathValue = $returnPath ?? route('reports.weapon-incidents.index', [], false);
    $isOpenIncident = $incident->isOpen();

    $statusTone = match ($incident->status) {
        WeaponIncident::STATUS_OPEN => 'danger',
        WeaponIncident::STATUS_IN_PROGRESS => 'warn',
        WeaponIncident::STATUS_RESOLVED => 'ok',
        WeaponIncident::STATUS_CANCELLED => 'neutral',
        default => 'info',
    };

    $blocksOperation = $incident->blocksOperationalAvailability();
    $operationalLabel = $blocksOperation
        ? __('Fuera de operación')
        : ($incident->type?->persists_operational_block ? __('Bloqueo persistente') : __('Operativa'));
    $operationalTone = $blocksOperation ? 'danger' : ($incident->type?->persists_operational_block ? 'neutral' : 'ok');

    $closureOutcomeOptions = WeaponIncident::closureOutcomeOptionsForType($incident->type);
    $nowLocal = now()->format('Y-m-d\TH:i');
    $attachmentAccept = '.pdf,.doc,.docx,image/jpeg,image/png,image/webp';
    $canClose = $isOpenIncident && auth()->user()?->can('close', $incident);

    $fileLabel = fn ($file): string => (string) (data_get($file, 'original_name') ?? data_get($file, 'name') ?? data_get($file, 'filename') ?? __('Adjunto'));

    $routeOrNull = fn (string $name, array $params): ?string => Route::has($name) ? route($name, $params) : null;

    $fileIsPreviewable = static function ($file): bool {
        if (! $file) {
            return false;
        }

        $mime = strtolower((string) ($file->mime_type ?: ''));

        return $mime === 'application/pdf' || str_starts_with($mime, 'image/');
    };

    $resolveUpdateAttachmentLinks = function (WeaponIncidentUpdate $update) use ($incident, $routeOrNull, $fileIsPreviewable, $fileLabel): array {
        $useIncidentAttachment = $incident->attachmentFile && (
            $update->event_type === WeaponIncidentUpdate::EVENT_REPORTED
            || (
                $incident->attachment_file_id
                && $update->attachment_file_id
                && (int) $update->attachment_file_id === (int) $incident->attachment_file_id
            )
        );

        if ($useIncidentAttachment) {
            $file = $incident->attachmentFile;

            return [
                'download' => route('weapon-incidents.attachment', $incident),
                'preview' => $fileIsPreviewable($file)
                    ? $routeOrNull('weapon-incidents.attachment.preview', [$incident])
                    : null,
                'label' => $fileLabel($file),
            ];
        }

        $file = $update->attachmentFile;
        if (! $file) {
            return ['download' => null, 'preview' => null, 'label' => ''];
        }

        return [
            'download' => route('weapon-incidents.updates.attachment', [$incident, $update]),
            'preview' => $fileIsPreviewable($file)
                ? $routeOrNull('weapon-incidents.updates.attachment.preview', [$incident, $update])
                : null,
            'label' => $fileLabel($file),
        ];
    };

    $documents = collect();
    if ($incident->attachmentFile) {
        $documents->push([
            'label' => $fileLabel($incident->attachmentFile),
            'origin' => __('Reporte inicial'),
            'date' => $incident->event_at,
            'download' => route('weapon-incidents.attachment', $incident),
            'preview' => $fileIsPreviewable($incident->attachmentFile)
                ? $routeOrNull('weapon-incidents.attachment.preview', [$incident])
                : null,
        ]);
    }
    foreach ($incident->updates as $docUpdate) {
        if (! $docUpdate->attachmentFile) {
            continue;
        }
        if (
            $incident->attachment_file_id
            && (int) $docUpdate->attachment_file_id === (int) $incident->attachment_file_id
        ) {
            continue;
        }
        $links = $resolveUpdateAttachmentLinks($docUpdate);
        $documents->push([
            'label' => $links['label'],
            'origin' => $docUpdate->eventTypeLabel(),
            'date' => $docUpdate->happened_at,
            'download' => $links['download'],
            'preview' => $links['preview'],
        ]);
    }

    $eventToneMap = [
        WeaponIncidentUpdate::EVENT_REPORTED => 'info',
        WeaponIncidentUpdate::EVENT_RECOVERY => 'warn',
        WeaponIncidentUpdate::EVENT_REINTEGRATION => 'ok',
        WeaponIncidentUpdate::EVENT_CLOSURE => 'neutral',
        WeaponIncidentUpdate::EVENT_REOPEN => 'danger',
    ];
@endphp

<div class="ni-case" data-incident-case="{{ $incident->id }}">
    <div class="ni-pills">
        <article class="ni-pill">
            <span class="ni-pill__label">{{ __('Estado actual') }}</span>
            <strong class="ni-pill__value"><span class="pf-dot ni-dot--{{ $statusTone }}"></span> {{ $statusOptions[$incident->status] ?? $incident->status }}</strong>
        </article>
        <article class="ni-pill">
            <span class="ni-pill__label">{{ __('Impacto operativo') }}</span>
            <strong class="ni-pill__value"><span class="pf-dot ni-dot--{{ $operationalTone }}"></span> {{ $operationalLabel }}</strong>
        </article>
        <article class="ni-pill">
            <span class="ni-pill__label">{{ __('Último movimiento') }}</span>
            <strong class="ni-pill__value">{{ $incident->latestUpdate?->eventTypeLabel() ?? __('Reporte inicial') }}</strong>
            <small class="pf-cell-muted">{{ $incident->latestActivityAt()?->format('d/m/Y H:i') ?? '—' }}</small>
        </article>
        <article class="ni-pill">
            <span class="ni-pill__label">{{ __('Nota') }}</span>
            <strong class="ni-pill__value">{{ $incident->observation ?: ($incident->note ?: __('Sin nota')) }}</strong>
            <small class="pf-cell-muted">{{ $incident->modality?->name ?? __('Sin modalidad') }}</small>
        </article>
        @if ($incident->closureOutcomeLabel())
            <article class="ni-pill">
                <span class="ni-pill__label">{{ __('Resultado de cierre') }}</span>
                <strong class="ni-pill__value">{{ $incident->closureOutcomeLabel() }}</strong>
                <small class="pf-cell-muted">{{ $incident->closureImpactLabel() }}</small>
            </article>
        @endif
    </div>

    <div class="ni-case__grid">
        <div class="ni-case__col ni-case__col--stack">
            <section class="ni-box ni-box--panel">
                <h4 class="ni-box__title">{{ __('Actividad del expediente') }}</h4>

                <div class="ni-timeline ni-panel-scroll">
                    @forelse ($incident->updates as $update)
                        @php
                            $eventTone = $eventToneMap[$update->event_type] ?? 'neutral';
                            $attachmentLinks = $resolveUpdateAttachmentLinks($update);
                            $updateDownload = $attachmentLinks['download'];
                            $updatePreview = $attachmentLinks['preview'];
                            $updateLabel = $attachmentLinks['label'];
                        @endphp
                        <article class="ni-timeline__item">
                            <span class="pf-dot ni-dot--{{ $eventTone }}" aria-hidden="true"></span>
                            <div class="ni-timeline__body">
                                <div class="ni-timeline__top">
                                    <strong>{{ $update->eventTypeLabel() }}</strong>
                                    <span class="pf-cell-muted">{{ $update->happened_at?->format('d/m/Y H:i') ?? '—' }}</span>
                                </div>
                                @if ($update->status_to && $update->status_to !== $update->status_from)
                                    <small class="pf-cell-muted">
                                        {{ $statusOptions[$update->status_from] ?? __('Sin estado') }} &rarr; {{ $statusOptions[$update->status_to] ?? $update->status_to }}
                                    </small>
                                @endif
                                <p>{{ $update->note ?: __('Sin nota adicional.') }}</p>
                                <small class="ni-timeline__meta">
                                    <span class="pf-cell-muted">{{ $update->creator?->name ?? __('Sistema') }}</span>
                                    @if ($updateDownload)
                                        @if ($updatePreview)
                                            <button
                                                type="button"
                                                class="pf-link"
                                                data-incident-preview="{{ $updatePreview }}"
                                                data-incident-preview-name="{{ $updateLabel }}"
                                            >{{ __('Vista previa') }}</button>
                                        @endif
                                        <a href="{{ $updateDownload }}" class="pf-link">{{ __('Descargar') }}</a>
                                    @endif
                                </small>
                            </div>
                        </article>
                    @empty
                        <p class="pf-empty">{{ __('Sin actividad registrada.') }}</p>
                    @endforelse
                </div>
            </section>

            <section class="ni-box ni-box--panel ni-docs-box">
                <div class="ni-docs-box__head">
                    <h4 class="ni-box__title">{{ __('Documentos') }} · {{ $documents->count() }}</h4>
                </div>

                @if ($documents->isEmpty())
                    <p class="pf-empty">{{ __('Este expediente no tiene documentos.') }}</p>
                @else
                    <div class="pf-table ni-docs ni-docs--scroll ni-panel-scroll">
                        @foreach ($documents as $document)
                            <div class="pf-row ni-doc-row">
                                <div class="ni-stack">
                                    <strong class="pf-cell-trunc" title="{{ $document['label'] }}">{{ $document['label'] }}</strong>
                                    <small class="pf-cell-muted">{{ $document['origin'] }}@if ($document['date']) · {{ $document['date']->format('d/m/Y H:i') }}@endif</small>
                                </div>
                                <div class="pf-cell-r ni-actions">
                                    @if ($document['preview'])
                                        <button
                                            type="button"
                                            class="pf-btn pf-btn--sm"
                                            data-incident-preview="{{ $document['preview'] }}"
                                            data-incident-preview-name="{{ $document['label'] }}"
                                        >{{ __('Vista previa') }}</button>
                                    @endif
                                    <a href="{{ $document['download'] }}" class="pf-btn pf-btn--sm">{{ __('Descargar') }}</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="ni-case__col">
            @if ($incident->type?->blocks_operation)
                <div class="wd-flash wd-flash--warn" role="note">
                    <p>
                        @if ($incident->type?->persists_operational_block)
                            {{ __('Esta novedad mantiene el arma fuera de operación incluso al cerrar el expediente, salvo que se cancele el caso.') }}
                        @else
                            {{ __('Mientras el caso siga abierto o en proceso, el arma permanece fuera de operación. Si el arma fue recuperada, registra el seguimiento y luego cierra como resuelta.') }}
                        @endif
                    </p>
                </div>
            @endif

            @can('update', $incident)
                @if ($isOpenIncident)
                    <section class="ni-box ni-action" data-case-action-panel>
                        <div class="ni-action__head">
                            <h4 class="ni-box__title">{{ __('Acción del caso') }}</h4>
                            <div class="pf-segmented" role="tablist" aria-label="{{ __('Acción del caso') }}">
                                <button type="button" class="is-active" data-case-action="follow" aria-selected="true">{{ __('Seguimiento') }}</button>
                                @if ($canClose)
                                    <button type="button" data-case-action="close" aria-selected="false">{{ __('Cierre') }}</button>
                                @endif
                            </div>
                        </div>

                        <div data-case-action-pane="follow">
                            <form method="POST" action="{{ route('weapon-incidents.updates.store', $incident) }}" enctype="multipart/form-data" class="ni-action__form">
                                @csrf
                                <input type="hidden" name="return" value="{{ $returnPathValue }}">
                                <input type="hidden" name="redirect_to" value="{{ $returnPathValue }}">
                                <input type="hidden" name="focus_incident_id" value="{{ $incident->id }}">

                                <div class="ni-field">
                                    <label class="ni-field__label" for="incident_update_type_{{ $incident->id }}">{{ __('Tipo de seguimiento') }}</label>
                                    <select id="incident_update_type_{{ $incident->id }}" name="event_type" class="pf-select" required>
                                        <option value="">{{ __('Seleccione') }}</option>
                                        @foreach (WeaponIncidentUpdate::manualEventTypeOptions() as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="ni-field">
                                    <label class="ni-field__label" for="incident_update_happened_at_{{ $incident->id }}">{{ __('Fecha y hora') }}</label>
                                    <input id="incident_update_happened_at_{{ $incident->id }}" name="happened_at" type="datetime-local" value="{{ $nowLocal }}" class="pf-input" required>
                                </div>

                                <div class="ni-field">
                                    <label class="ni-field__label" for="incident_update_status_{{ $incident->id }}">{{ __('Estado posterior') }}</label>
                                    <select id="incident_update_status_{{ $incident->id }}" name="status" class="pf-select">
                                        <option value="">{{ __('Conservar estado actual') }}</option>
                                        @foreach (WeaponIncident::initialStatusOptions() as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="ni-field">
                                    <label class="ni-field__label" for="incident_update_note_{{ $incident->id }}">{{ __('Nota de seguimiento') }}</label>
                                    <textarea id="incident_update_note_{{ $incident->id }}" name="note" rows="3" maxlength="5000" class="pf-input pf-textarea"></textarea>
                                </div>

                                <div class="ni-field">
                                    <label class="ni-field__label" for="incident_update_attachments_{{ $incident->id }}">{{ __('Soportes') }}</label>
                                    <input id="incident_update_attachments_{{ $incident->id }}" name="attachments[]" type="file" multiple class="pf-input" accept="{{ $attachmentAccept }}">
                                </div>

                                <div class="ni-box__footer">
                                    <span class="pf-modal__note">{{ __('Soportes hasta 50 MB. Usa recuperación cuando el arma aparezca; si vuelve a control, cierra luego como resuelto.') }}</span>
                                    <button type="submit" class="pf-btn pf-btn--primary">{{ __('Guardar seguimiento') }}</button>
                                </div>
                            </form>
                        </div>

                        @if ($canClose)
                            <div data-case-action-pane="close" hidden>
                                <form method="POST" action="{{ route('weapon-incidents.close', $incident) }}" enctype="multipart/form-data" class="ni-action__form">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="return" value="{{ $returnPathValue }}">
                                    <input type="hidden" name="redirect_to" value="{{ $returnPathValue }}">
                                    <input type="hidden" name="focus_incident_id" value="{{ $incident->id }}">

                                    <div class="ni-field">
                                        <label class="ni-field__label" for="incident_close_status_{{ $incident->id }}">{{ __('Estado final') }}</label>
                                        <select
                                            id="incident_close_status_{{ $incident->id }}"
                                            name="status"
                                            class="pf-select"
                                            data-close-status-select
                                            data-target-outcome="incident_close_outcome_wrap_{{ $incident->id }}"
                                            required
                                        >
                                            <option value="{{ WeaponIncident::STATUS_RESOLVED }}" selected>{{ __('Cerrado') }}</option>
                                            <option value="{{ WeaponIncident::STATUS_CANCELLED }}">{{ __('Cancelado') }}</option>
                                        </select>
                                        <p class="pf-modal__note">{{ __('Cancelado solo debe usarse para reportes errados, duplicados o anulados. Si el caso fue real, ciérralo como cerrado y define el resultado del cierre.') }}</p>
                                    </div>

                                    <div class="ni-field" id="incident_close_outcome_wrap_{{ $incident->id }}" data-close-outcome-wrap>
                                        <label class="ni-field__label" for="incident_close_outcome_{{ $incident->id }}">{{ __('Resultado del cierre') }}</label>
                                        <select id="incident_close_outcome_{{ $incident->id }}" name="closure_outcome" class="pf-select" data-close-outcome-select required>
                                            <option value="">{{ __('Seleccione') }}</option>
                                            @foreach ($closureOutcomeOptions as $value => $label)
                                                <option value="{{ $value }}" @selected($incident->closure_outcome === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <p class="pf-modal__note">{{ __('Este resultado define si el arma vuelve a operación o permanece fuera de servicio después del cierre.') }}</p>
                                    </div>

                                    <div class="ni-field">
                                        <label class="ni-field__label" for="incident_resolution_note_{{ $incident->id }}">{{ __('Nota de cierre') }}</label>
                                        <textarea id="incident_resolution_note_{{ $incident->id }}" name="resolution_note" rows="3" maxlength="5000" class="pf-input pf-textarea"></textarea>
                                    </div>

                                    <div class="ni-field">
                                        <label class="ni-field__label" for="incident_close_attachments_{{ $incident->id }}">{{ __('Soporte de cierre') }}</label>
                                        <input id="incident_close_attachments_{{ $incident->id }}" name="attachments[]" type="file" multiple class="pf-input" accept="{{ $attachmentAccept }}">
                                    </div>

                                    <div class="ni-box__footer">
                                        <span class="pf-modal__note">{{ __('Si el arma ya fue localizada y quedó bajo control, primero registra la recuperación y después cierra el expediente.') }}</span>
                                        <button type="submit" class="pf-btn pf-btn--primary">{{ __('Cerrar expediente') }}</button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </section>
                @else
                    <div class="wd-flash wd-flash--ok" role="status">
                        <p class="wd-flash__title">{{ __('Expediente cerrado') }}</p>
                        <p>{{ $incident->resolution_note ?: __('No se dejó nota final de cierre.') }}</p>
                        @if ($incident->closureOutcomeLabel())
                            <p><strong>{{ $incident->closureOutcomeLabel() }}</strong></p>
                            <p>{{ $incident->closureImpactLabel() }}</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('weapon-incidents.reopen', $incident) }}" class="ni-box">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="return" value="{{ $returnPathValue }}">
                        <input type="hidden" name="redirect_to" value="{{ $returnPathValue }}">
                        <input type="hidden" name="focus_incident_id" value="{{ $incident->id }}">

                        <h4 class="ni-box__title">{{ __('Reapertura') }}</h4>

                        <div class="ni-field">
                            <label class="ni-field__label" for="incident_reopen_status_{{ $incident->id }}">{{ __('Reabrir en') }}</label>
                            <select id="incident_reopen_status_{{ $incident->id }}" name="status" class="pf-select" required>
                                @foreach (WeaponIncident::initialStatusOptions() as $value => $label)
                                    <option value="{{ $value }}" @selected($value === WeaponIncident::STATUS_OPEN)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="ni-field">
                            <label class="ni-field__label" for="incident_reopen_follow_up_at_{{ $incident->id }}">{{ __('Fecha y hora') }}</label>
                            <input id="incident_reopen_follow_up_at_{{ $incident->id }}" name="follow_up_at" type="datetime-local" value="{{ $nowLocal }}" class="pf-input">
                        </div>

                        <div class="ni-field">
                            <label class="ni-field__label" for="incident_reopen_message_{{ $incident->id }}">{{ __('Motivo de reapertura') }}</label>
                            <textarea id="incident_reopen_message_{{ $incident->id }}" name="message" rows="3" maxlength="5000" class="pf-input pf-textarea"></textarea>
                        </div>

                        <div class="ni-box__footer">
                            <span class="pf-modal__note">{{ __('Reabre el caso si necesitas registrar nuevos hitos, soportes o una validación posterior.') }}</span>
                            <button type="submit" class="pf-btn pf-btn--primary">{{ __('Reabrir expediente') }}</button>
                        </div>
                    </form>
                @endif
            @else
                <div class="wd-flash wd-flash--warn" role="note">
                    <p>{{ __('Este usuario solo tiene acceso de consulta sobre el expediente.') }}</p>
                </div>
                @unless ($isOpenIncident)
                    <div class="wd-flash wd-flash--ok" role="status">
                        <p class="wd-flash__title">{{ __('Expediente cerrado') }}</p>
                        <p>{{ $incident->resolution_note ?: __('No se dejó nota final de cierre.') }}</p>
                    </div>
                @endunless
            @endcan
        </div>
    </div>
</div>
