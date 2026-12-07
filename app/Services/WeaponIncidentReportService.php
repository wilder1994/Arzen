<?php

namespace App\Services;

use App\Models\Client;
use App\Models\IncidentType;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponIncident;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WeaponIncidentReportService
{
    public function filtersFromRequest(array $input): array
    {
        $status = trim((string) ($input['status'] ?? ''));
        $allowedStatuses = array_merge(
            array_keys(WeaponIncident::statusOptions()),
            ['closed']
        );

        return [
            'year' => $this->normalizeYear($input['year'] ?? null),
            'status' => in_array($status, $allowedStatuses, true) ? $status : null,
            'q' => trim((string) ($input['q'] ?? '')),
            'client_id' => filled($input['client_id'] ?? null) ? (int) $input['client_id'] : null,
            'type_id' => filled($input['type_id'] ?? null) ? (int) $input['type_id'] : null,
        ];
    }

    public function availableYears(User $user, ?IncidentType $selectedType = null): Collection
    {
        $query = WeaponIncident::query()
            ->whereNotNull('event_at')
            ->whereHas('type', fn (Builder $typeQuery) => $typeQuery->reportable());

        if ($selectedType?->is_reportable) {
            $query->where('incident_type_id', $selectedType->id);
        }

        $this->applyRoleScopeToIncidents($query, $user);

        $yearExpr = DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', event_at) as integer)"
            : 'YEAR(event_at)';

        return $query
            ->selectRaw($yearExpr.' as year')
            ->groupBy('year')
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($year) => (int) $year)
            ->values();
    }

    public function availableClients(User $user): Collection
    {
        $assignmentQuery = DB::table('weapon_client_assignments')
            ->where('is_active', true)
            ->select('client_id')
            ->distinct();

        if ($user->isResponsible() && ! $user->isAdmin()) {
            $assignmentQuery->where('responsible_user_id', $user->id);
        }

        return Client::query()
            ->whereIn('id', $assignmentQuery)
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    public function incidentsForReportTable(User $user, array $filters, ?IncidentType $selectedType = null, int $perPage = 25): LengthAwarePaginator
    {
        return $this->listQuery($user, $filters, $selectedType)
            ->with([
                'weapon.activeClientAssignment.client',
                'type',
                'modality',
                'attachmentFile',
                'latestUpdate.creator',
                'latestUpdate.attachmentFile',
                'updates.attachmentFile',
            ])
            ->paginate($perPage)
            ->withQueryString();
    }

    public function dashboard(User $user, array $filters, ?IncidentType $selectedType = null): array
    {
        $chartFilters = $filters;
        unset($chartFilters['status'], $chartFilters['q']);

        $base = $this->baseQuery($user, $chartFilters, $selectedType);
        $total = (clone $base)->count();
        $open = (clone $base)->where('weapon_incidents.status', WeaponIncident::STATUS_OPEN)->count();
        $inProgress = (clone $base)->where('weapon_incidents.status', WeaponIncident::STATUS_IN_PROGRESS)->count();
        $closed = (clone $base)->whereIn('weapon_incidents.status', [WeaponIncident::STATUS_RESOLVED, WeaponIncident::STATUS_CANCELLED])->count();
        $overdue = $this->countOverdue(clone $base);
        $weaponsAffected = (clone $base)->toBase()->distinct()->count('weapon_incidents.weapon_id');

        $selectedYear = $filters['year'];
        $periodLabel = $selectedYear ? (string) $selectedYear : 'todos los años';
        $periodHelper = 'Novedades registradas en '.$periodLabel;

        $byType = $this->aggregateByType($user, $chartFilters, $selectedType);
        $byModality = $this->aggregateByModality($user, $chartFilters, $selectedType);
        $byClient = $this->aggregateByClient($user, $chartFilters, $selectedType);
        $timeline = $this->aggregateTimeline($user, $chartFilters, $selectedType);
        $aging = $this->aggregateAging($user, $chartFilters, $selectedType);
        $sla = $this->aggregateSla($user, $chartFilters, $selectedType);

        $topModality = collect($byModality)->sortByDesc('value')->first();

        return [
            'as_of' => now(),
            'selected_year' => $selectedYear,
            'selected_type' => $selectedType?->only(['id', 'code', 'name']),
            'period_helper' => $periodHelper,
            'status_counts' => [
                'open' => $open,
                'in_progress' => $inProgress,
                'closed' => $closed,
                'overdue' => $overdue,
                'total' => $total,
            ],
            'kpis' => [
                [
                    'label' => 'Novedades abiertas',
                    'value' => $open + $inProgress,
                    'tone' => 'red',
                    'helper' => 'Casos activos en el alcance actual',
                ],
                [
                    'label' => 'Armas afectadas',
                    'value' => $weaponsAffected,
                    'tone' => 'blue',
                    'helper' => 'Armas con al menos una novedad',
                ],
                [
                    'label' => 'Modalidad principal',
                    'value' => (int) ($topModality['value'] ?? 0),
                    'tone' => 'orange',
                    'helper' => $topModality['label'] ?? 'Sin modalidad dominante',
                ],
                [
                    'label' => 'En el periodo',
                    'value' => $total,
                    'tone' => 'slate',
                    'helper' => $periodHelper,
                ],
            ],
            'chart_config' => [
                'byType' => $selectedType ? $byModality : $byType,
                'byModality' => $byModality,
                'byClient' => $byClient,
                'timeline' => $timeline,
                'aging' => $aging,
                'sla' => $sla,
            ],
        ];
    }

    public function findIncidentForUser(User $user, WeaponIncident $incident): WeaponIncident
    {
        $query = WeaponIncident::query()
            ->whereKey($incident->id)
            ->whereHas('type', fn (Builder $typeQuery) => $typeQuery->reportable());

        $this->applyRoleScopeToIncidents($query, $user);

        $found = $query
            ->with([
                'weapon.activeClientAssignment.client',
                'type',
                'modality',
                'reporter',
                'attachmentFile',
                'updates.creator',
                'updates.attachmentFile',
                'latestUpdate.creator',
                'latestUpdate.attachmentFile',
            ])
            ->first();

        abort_if($found === null, 404);

        return $found;
    }

    public function searchWeapons(User $user, ?string $term = null, int $limit = 8): Collection
    {
        $query = Weapon::query()
            ->select(['id', 'brand', 'serial_number', 'permit_expires_at'])
            ->with('activeClientAssignment.client')
            ->orderBy('serial_number');

        $this->applyRoleScopeToWeapons($query, $user);

        $term = trim((string) $term);

        if ($term !== '') {
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('serial_number', 'like', '%'.$term.'%')
                    ->orWhere('brand', 'like', '%'.$term.'%')
                    ->orWhereHas('activeClientAssignment.client', function (Builder $clientQuery) use ($term) {
                        $clientQuery->where('name', 'like', '%'.$term.'%');
                    });
            });
        }

        return $query
            ->limit(max(1, min($limit, 12)))
            ->get()
            ->map(fn (Weapon $weapon) => $this->mapWeaponSearchResult($weapon));
    }

    public function findSearchWeapon(User $user, int $weaponId): ?array
    {
        $query = Weapon::query()
            ->select(['id', 'brand', 'serial_number', 'permit_expires_at'])
            ->with('activeClientAssignment.client')
            ->whereKey($weaponId);

        $this->applyRoleScopeToWeapons($query, $user);

        $weapon = $query->first();

        return $weapon ? $this->mapWeaponSearchResult($weapon) : null;
    }

    private function listQuery(User $user, array $filters, ?IncidentType $selectedType = null): Builder
    {
        $query = $this->baseQuery($user, $filters, $selectedType);

        if (! empty($filters['status'])) {
            if ($filters['status'] === 'closed') {
                $query->whereIn('weapon_incidents.status', [WeaponIncident::STATUS_RESOLVED, WeaponIncident::STATUS_CANCELLED]);
            } else {
                $query->where('weapon_incidents.status', $filters['status']);
            }
        }

        if (! empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('weapon_incidents.observation', 'like', '%'.$term.'%')
                    ->orWhere('weapon_incidents.note', 'like', '%'.$term.'%')
                    ->orWhereHas('weapon', function (Builder $weaponQuery) use ($term) {
                        $weaponQuery->where('serial_number', 'like', '%'.$term.'%')
                            ->orWhere('internal_code', 'like', '%'.$term.'%')
                            ->orWhere('brand', 'like', '%'.$term.'%');
                    })
                    ->orWhereHas('type', fn (Builder $typeQuery) => $typeQuery->where('name', 'like', '%'.$term.'%'))
                    ->orWhereHas('modality', fn (Builder $modalityQuery) => $modalityQuery->where('name', 'like', '%'.$term.'%'))
                    ->orWhereHas('weapon.activeClientAssignment.client', fn (Builder $clientQuery) => $clientQuery->where('name', 'like', '%'.$term.'%'));
            });
        }

        return $query
            ->orderByRaw("CASE
                WHEN weapon_incidents.status = 'open' THEN 1
                WHEN weapon_incidents.status = 'in_progress' THEN 2
                ELSE 3
            END")
            ->orderByDesc('weapon_incidents.event_at')
            ->orderByDesc('weapon_incidents.id');
    }

    private function baseQuery(User $user, array $filters, ?IncidentType $selectedType = null): Builder
    {
        $query = WeaponIncident::query()
            ->whereHas('type', fn (Builder $typeQuery) => $typeQuery->reportable());

        if ($selectedType) {
            if (! $selectedType->is_reportable) {
                $query->whereRaw('0 = 1');
            } else {
                $query->where('weapon_incidents.incident_type_id', $selectedType->id);
            }
        } elseif (! empty($filters['type_id'])) {
            $query->where('weapon_incidents.incident_type_id', (int) $filters['type_id']);
        }

        if (! empty($filters['year'])) {
            $year = (int) $filters['year'];
            $query->whereBetween('weapon_incidents.event_at', [
                now()->setYear($year)->startOfYear(),
                now()->setYear($year)->endOfYear(),
            ]);
        }

        if (! empty($filters['client_id'])) {
            $clientId = (int) $filters['client_id'];
            $query->whereHas('weapon.activeClientAssignment', function (Builder $assignmentQuery) use ($clientId) {
                $assignmentQuery->where('client_id', $clientId);
            });
        }

        $this->applyRoleScopeToIncidents($query, $user);

        return $query;
    }

    private function countOverdue(Builder $query): int
    {
        return $query
            ->whereIn('weapon_incidents.status', [WeaponIncident::STATUS_OPEN, WeaponIncident::STATUS_IN_PROGRESS])
            ->whereNotNull('weapon_incidents.reported_at')
            ->with('type')
            ->get()
            ->filter(fn (WeaponIncident $incident) => $incident->isSlaOverdue())
            ->count();
    }

    private function aggregateByType(User $user, array $filters, ?IncidentType $selectedType): array
    {
        $rows = $this->baseQuery($user, $filters, $selectedType)
            ->join('incident_types', 'incident_types.id', '=', 'weapon_incidents.incident_type_id')
            ->selectRaw('incident_types.id, incident_types.code, incident_types.name, incident_types.color, COUNT(*) as total')
            ->groupBy('incident_types.id', 'incident_types.code', 'incident_types.name', 'incident_types.color')
            ->orderByDesc('total')
            ->get();

        return $rows->map(fn ($row) => [
            'label' => (string) $row->name,
            'value' => (int) $row->total,
            'color' => $this->normalizeColor((string) $row->color),
            'code' => (string) $row->code,
            'id' => (int) $row->id,
        ])->values()->all();
    }

    private function aggregateByModality(User $user, array $filters, ?IncidentType $selectedType): array
    {
        $rows = $this->baseQuery($user, $filters, $selectedType)
            ->leftJoin('incident_modalities', 'incident_modalities.id', '=', 'weapon_incidents.incident_modality_id')
            ->selectRaw("COALESCE(incident_modalities.name, 'Sin modalidad') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return $rows->map(fn ($row) => [
            'label' => (string) $row->label,
            'value' => (int) $row->total,
        ])->values()->all();
    }

    private function aggregateByClient(User $user, array $filters, ?IncidentType $selectedType): array
    {
        $rows = $this->baseQuery($user, $filters, $selectedType)
            ->leftJoin('weapons', 'weapons.id', '=', 'weapon_incidents.weapon_id')
            ->leftJoin('weapon_client_assignments', function ($join) {
                $join->on('weapon_client_assignments.weapon_id', '=', 'weapons.id')
                    ->where('weapon_client_assignments.is_active', true);
            })
            ->leftJoin('clients', 'clients.id', '=', 'weapon_client_assignments.client_id')
            ->selectRaw("COALESCE(clients.name, 'Sin destino') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return $rows->map(fn ($row) => [
            'label' => (string) $row->label,
            'value' => (int) $row->total,
        ])->values()->all();
    }

    private function aggregateTimeline(User $user, array $filters, ?IncidentType $selectedType): array
    {
        $selectedYear = $filters['year'] ?? null;

        if ($selectedYear) {
            $labels = [];
            $reported = [];
            $closed = [];

            for ($month = 1; $month <= 12; $month++) {
                $start = now()->setYear((int) $selectedYear)->setMonth($month)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $labels[] = ucfirst($start->translatedFormat('M'));

                $reported[] = $this->baseQuery($user, $filters, $selectedType)
                    ->whereBetween('weapon_incidents.event_at', [$start, $end])
                    ->count();

                $closed[] = $this->baseQuery($user, $filters, $selectedType)
                    ->whereIn('weapon_incidents.status', [WeaponIncident::STATUS_RESOLVED, WeaponIncident::STATUS_CANCELLED])
                    ->whereBetween('weapon_incidents.resolved_at', [$start, $end])
                    ->count();
            }

            return compact('labels', 'reported', 'closed');
        }

        $years = $this->availableYears($user, $selectedType);
        if ($years->isEmpty()) {
            $years = collect([(int) now()->year]);
        }

        $labels = [];
        $reported = [];
        $closed = [];

        foreach ($years->sort()->values() as $year) {
            $labels[] = (string) $year;
            $yearFilters = array_merge($filters, ['year' => (int) $year]);
            $reported[] = $this->baseQuery($user, $yearFilters, $selectedType)->count();
            $closed[] = $this->baseQuery($user, $yearFilters, $selectedType)
                ->whereIn('weapon_incidents.status', [WeaponIncident::STATUS_RESOLVED, WeaponIncident::STATUS_CANCELLED])
                ->count();
        }

        return compact('labels', 'reported', 'closed');
    }

    private function aggregateAging(User $user, array $filters, ?IncidentType $selectedType): array
    {
        $buckets = [
            ['label' => '0–7 d', 'min' => 0, 'max' => 7],
            ['label' => '8–30 d', 'min' => 8, 'max' => 30],
            ['label' => '31–90 d', 'min' => 31, 'max' => 90],
            ['label' => '> 90 d', 'min' => 91, 'max' => null],
        ];

        $ages = $this->baseQuery($user, $filters, $selectedType)
            ->whereIn('weapon_incidents.status', [WeaponIncident::STATUS_OPEN, WeaponIncident::STATUS_IN_PROGRESS])
            ->whereNotNull('weapon_incidents.reported_at')
            ->get(['weapon_incidents.reported_at'])
            ->map(fn (WeaponIncident $incident) => (int) $incident->reported_at->diffInDays(now()));

        return collect($buckets)->map(function (array $bucket) use ($ages) {
            $value = $ages->filter(function (int $days) use ($bucket) {
                if ($bucket['max'] === null) {
                    return $days >= $bucket['min'];
                }

                return $days >= $bucket['min'] && $days <= $bucket['max'];
            })->count();

            return [
                'label' => $bucket['label'],
                'value' => $value,
            ];
        })->all();
    }

    private function aggregateSla(User $user, array $filters, ?IncidentType $selectedType): array
    {
        $types = IncidentType::query()
            ->reportable()
            ->where('is_active', true)
            ->whereNotNull('sla_hours')
            ->where('sla_hours', '>', 0)
            ->orderBy('sort_order')
            ->get();

        return $types->map(function (IncidentType $type) use ($user, $filters, $selectedType) {
            if ($selectedType && $selectedType->id !== $type->id) {
                return null;
            }

            $closed = $this->baseQuery($user, $filters, $selectedType)
                ->where('weapon_incidents.incident_type_id', $type->id)
                ->whereIn('weapon_incidents.status', [WeaponIncident::STATUS_RESOLVED, WeaponIncident::STATUS_CANCELLED])
                ->whereNotNull('weapon_incidents.reported_at')
                ->whereNotNull('weapon_incidents.resolved_at')
                ->get(['weapon_incidents.reported_at', 'weapon_incidents.resolved_at']);

            $within = 0;
            $outside = 0;
            foreach ($closed as $incident) {
                $hours = $incident->reported_at->diffInHours($incident->resolved_at);
                if ($hours <= (int) $type->sla_hours) {
                    $within++;
                } else {
                    $outside++;
                }
            }

            if ($within === 0 && $outside === 0) {
                return null;
            }

            return [
                'label' => $type->name,
                'within' => $within,
                'outside' => $outside,
            ];
        })->filter()->values()->all();
    }

    private function applyRoleScopeToIncidents(Builder $query, User $user): void
    {
        if ($user->isResponsible() && ! $user->isAdmin()) {
            $query->whereHas('weapon.activeClientAssignment', function (Builder $assignmentQuery) use ($user) {
                $assignmentQuery->where('responsible_user_id', $user->id);
            });
        }
    }

    private function applyRoleScopeToWeapons(Builder $query, User $user): void
    {
        if ($user->isResponsible() && ! $user->isAdmin()) {
            $query->whereHas('activeClientAssignment', function (Builder $assignmentQuery) use ($user) {
                $assignmentQuery->where('responsible_user_id', $user->id)
                    ->where('is_active', true);
            });
        }
    }

    private function mapWeaponSearchResult(Weapon $weapon): array
    {
        $expiresAt = $weapon->permit_expires_at instanceof Carbon
            ? $weapon->permit_expires_at
            : ($weapon->permit_expires_at ? Carbon::parse($weapon->permit_expires_at) : null);

        return [
            'id' => $weapon->id,
            'client' => $weapon->activeClientAssignment?->client?->name ?? 'Sin destino',
            'brand' => $weapon->brand ?? '-',
            'serial' => $weapon->serial_number ?? '-',
            'permit_expires_at' => $expiresAt?->format('Y-m-d'),
            'permit_expires_label' => $expiresAt?->format('Y-m-d') ?? 'Sin vencimiento',
            'summary' => trim(($weapon->brand ?? '-').' / '.($weapon->serial_number ?? '-')),
        ];
    }

    private function normalizeColor(string $color): string
    {
        return preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color) === 1
            ? $color
            : '#1a6572';
    }

    private function normalizeYear(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $yearText = trim((string) $value);

        if ($yearText === '' || strtolower($yearText) === 'all') {
            return null;
        }

        $year = (int) $yearText;
        $maxYear = (int) now()->year + 1;

        return $year >= 2000 && $year <= $maxYear
            ? $year
            : null;
    }
}
