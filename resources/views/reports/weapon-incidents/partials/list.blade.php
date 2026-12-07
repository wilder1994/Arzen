@php
    use App\Models\WeaponIncident;

    $statusOptions = $statusOptions ?? [];
    $toneByStatus = [
        WeaponIncident::STATUS_OPEN => 'danger',
        WeaponIncident::STATUS_IN_PROGRESS => 'warn',
        WeaponIncident::STATUS_RESOLVED => 'ok',
        WeaponIncident::STATUS_CANCELLED => 'neutral',
    ];
@endphp

<div class="ni-list">
<div class="ni-list__scroll">
<div class="pf-table">
    <div class="pf-row pf-row--head ni-row">
        <span>{{ __('Arma') }}</span>
        <span>{{ __('Novedad') }}</span>
        <span>{{ __('Cliente') }}</span>
        <span>{{ __('Estado') }}</span>
        <span>{{ __('Tiempo') }}</span>
        <span>{{ __('Soporte') }}</span>
        <span>{{ __('Actividad') }}</span>
        <span class="pf-cell-r">{{ __('Acciones') }}</span>
    </div>

    @forelse ($incidents as $incident)
        @php
            $weapon = $incident->weapon;
            $client = $weapon?->activeClientAssignment?->client?->name;
            $tone = $toneByStatus[$incident->status] ?? 'info';
            $isOpen = $incident->isOpen();

            $typeColor = (string) data_get($incident->type, 'color', '');
            $typeColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', $typeColor) ? $typeColor : '#64748b';

            $overdue = $isOpen && (
                method_exists($incident, 'isSlaOverdue')
                    ? (bool) $incident->isSlaOverdue()
                    : (bool) data_get($incident, 'is_sla_overdue', false)
            );

            $deadline = method_exists($incident, 'slaDeadline') ? $incident->slaDeadline() : null;

            $start = $incident->event_at ?? $incident->created_at;
            $end = $isOpen ? now() : ($incident->resolved_at ?? $incident->updated_at ?? now());
            $ageDays = $start ? (int) abs($start->diffInDays($end)) : null;

            $docCount = method_exists($incident, 'documentCount')
                ? (int) $incident->documentCount()
                : (int) ($incident->attachmentFile ? 1 : 0)
                    + (int) $incident->updates->filter(fn ($update) => $update->attachmentFile)->count();

            $lastActivity = $incident->latestActivityAt();
        @endphp

        <div class="pf-row ni-row" data-incident-id="{{ $incident->id }}">
            <div class="ni-stack">
                @if ($weapon)
                    <a href="{{ route('weapons.show', $weapon) }}">{{ $weapon->serial_number ?? $weapon->internal_code ?? '—' }}</a>
                    <small>{{ collect([$weapon->internal_code, $weapon->weapon_type])->filter()->implode(' · ') ?: '—' }}</small>
                @else
                    <span class="pf-cell-muted">—</span>
                @endif
            </div>

            <div class="ni-stack">
                <span class="ni-type">
                    <span class="ni-dot" style="background: {{ $typeColor }};" aria-hidden="true"></span>
                    <strong>{{ $incident->type?->name ?? __('Novedad') }}</strong>
                </span>
                <small>{{ $incident->modality?->name ?? __('Sin modalidad') }}</small>
                @if ($incident->observation)
                    <small class="ni-obs" title="{{ $incident->observation }}">{{ $incident->observation }}</small>
                @endif
            </div>

            <div class="pf-cell-trunc" title="{{ $client ?? '' }}">{{ $client ?? __('Sin destino') }}</div>

            <div>
                <span class="pf-state"><span class="pf-dot ni-dot--{{ $tone }} {{ $tone === 'ok' ? 'pf-dot--ok' : ($tone === 'warn' ? 'pf-dot--warn' : '') }}"></span>{{ $statusOptions[$incident->status] ?? $incident->status }}</span>
            </div>

            <div class="ni-stack">
                @if ($ageDays !== null)
                    <span>{{ $ageDays }} {{ $ageDays === 1 ? __('día') : __('días') }}</span>
                @else
                    <span class="pf-cell-muted">—</span>
                @endif
                @if ($overdue)
                    <small class="ni-overdue">{{ __('Plazo vencido') }}@if ($deadline instanceof \Carbon\CarbonInterface) · {{ $deadline->format('d/m/Y') }}@endif</small>
                @endif
            </div>

            <div>
                @if ($docCount > 0)
                    <span class="pf-tag">{{ $docCount }} {{ $docCount === 1 ? __('doc.') : __('docs.') }}</span>
                @else
                    <span class="pf-cell-muted">—</span>
                @endif
            </div>

            <div class="ni-stack">
                <span>{{ $incident->latestUpdate?->eventTypeLabel() ?? __('Reporte inicial') }}</span>
                <small>{{ $lastActivity?->format('d/m/Y H:i') ?? '—' }}</small>
            </div>

            <div class="pf-cell-r">
                <button type="button" class="pf-btn pf-btn--sm" data-open-case="{{ $incident->id }}">
                    @can('update', $incident)
                        {{ __('Gestionar') }}
                    @else
                        {{ __('Ver caso') }}
                    @endcan
                </button>
            </div>
        </div>
    @empty
        <p class="pf-empty">{{ __('No hay novedades con los filtros actuales.') }}</p>
    @endforelse
</div>
</div>

@if ($incidents->hasPages())
    <div class="ni-pager">{{ $incidents->withQueryString()->links() }}</div>
@endif
</div>
