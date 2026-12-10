<?php

namespace App\Services;

use App\Models\Client;
use App\Models\IncidentType;
use App\Models\Post;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponDocument;
use App\Models\WeaponIncident;
use App\Models\WeaponTransfer;
use App\Models\Worker;
use App\Support\PostCustodyRole;
use App\Support\WeaponDocumentAlert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardMetricsService
{
    private const INCIDENT_ORDER = [
        'Hurtada',
        'Perdida',
        'Incautada',
        'Dar de Baja',
    ];

    public function forUser(User $user, ?int $renewalYear = null): array
    {
        $weapons = $this->weaponsQuery($user)
            ->with([
                'activeClientAssignment.client',
                'activeClientAssignment.responsible',
                'activePostAssignment.post',
                'activeWorkerAssignment',
                'ammunitionLines' => fn ($query) => $query->where('is_active', true),
                'revalidationDocumentExcludingIncidents',
            ])
            ->get();

        $weaponIds = $weapons->pluck('id');

        $weaponsExcludedFromRevalidation = $weapons
            ->filter(fn (Weapon $weapon) => $weapon->isExcludedFromRevalidationDocuments())
            ->pluck('id')
            ->all();

        $renewalDocuments = $this->renewalDocumentsQuery($user, $weaponIds)
            ->orderByDesc('id')
            ->get()
            ->unique('weapon_id')
            ->values();

        $riskCounts = [
            'Vencidas' => 0,
            'Por vencer' => 0,
            'Preventivas' => 0,
            'Vigentes' => 0,
        ];

        foreach ($renewalDocuments as $document) {
            if (in_array($document->weapon_id, $weaponsExcludedFromRevalidation, true)) {
                continue;
            }

            $alert = WeaponDocumentAlert::forComplianceDocument($document);

            if ($alert['state'] === 'Vencido') {
                $riskCounts['Vencidas']++;
                continue;
            }

            if ($alert['state'] === 'Próximo a vencer') {
                $riskCounts['Por vencer']++;
                continue;
            }

            if ($alert['state'] === 'Alerta preventiva') {
                $riskCounts['Preventivas']++;
                continue;
            }

            $riskCounts['Vigentes']++;
        }

        $responsibleCounts = $weapons
            ->filter(fn (Weapon $weapon) => $weapon->activeClientAssignment?->responsible?->name)
            ->groupBy(fn (Weapon $weapon) => $weapon->activeClientAssignment->responsible->name)
            ->map(fn (Collection $group) => $group->count())
            ->sortDesc()
            ->take(8);

        $weaponIdsWithActiveSeizure = $this->weaponIdsWithActiveSeizureForRevalidation($weaponIds);

        $revalidatableRenewalDocuments = $renewalDocuments->filter(
            fn (WeaponDocument $document) => ! in_array($document->weapon_id, $weaponsExcludedFromRevalidation, true)
        );

        $availableRenewalYears = $revalidatableRenewalDocuments
            ->filter(fn (WeaponDocument $document) => $document->valid_until !== null)
            ->map(fn (WeaponDocument $document) => (int) $document->valid_until->format('Y'))
            ->unique()
            ->sort()
            ->values();

        $currentYear = (int) now()->format('Y');
        $selectedRenewalYear = $availableRenewalYears->contains($renewalYear)
            ? $renewalYear
            : ($availableRenewalYears->contains($currentYear)
                ? $currentYear
                : $availableRenewalYears->first());

        $renewalMonths = $revalidatableRenewalDocuments
            ->filter(fn (WeaponDocument $document) => $document->valid_until !== null)
            ->when($selectedRenewalYear, fn (Collection $items) => $items->filter(
                fn (WeaponDocument $document) => (int) $document->valid_until->format('Y') === (int) $selectedRenewalYear
            ))
            ->groupBy(fn (WeaponDocument $document) => $document->valid_until->format('Y-m'))
            ->sortKeys()
            ->map(function (Collection $group, string $monthKey) use ($weaponIdsWithActiveSeizure) {
                $month = Carbon::createFromFormat('Y-m-d', $monthKey . '-01')
                    ->locale(app()->getLocale());

                $segments = [
                    'vigente' => 0,
                    'preventiva' => 0,
                    'por_vencer' => 0,
                    'vencido' => 0,
                    'incautada' => 0,
                ];

                foreach ($group as $document) {
                    if (in_array($document->weapon_id, $weaponIdsWithActiveSeizure, true)) {
                        $segments['incautada']++;
                        continue;
                    }

                    $alert = WeaponDocumentAlert::forComplianceDocument($document);
                    $segments[$this->renewalAlertSegmentKey($alert['state'])]++;
                }

                $total = array_sum($segments);

                return $this->normalizeRenewalChartMonth([
                    'key' => $monthKey,
                    'label' => ucfirst($month->translatedFormat('M y')),
                    'total' => $total,
                    'vigente' => $segments['vigente'],
                    'preventiva' => $segments['preventiva'],
                    'por_vencer' => $segments['por_vencer'],
                    'vencido' => $segments['vencido'],
                    'incautada' => $segments['incautada'],
                ]);
            })
            ->filter(fn (array $item) => $item['total'] > 0)
            ->values();

        $reportableIncidents = $weaponIds->isEmpty()
            ? collect()
            : WeaponIncident::query()
                ->with('type')
                ->whereIn('weapon_id', $weaponIds->all())
                ->whereHas('type', fn (Builder $typeQuery) => $typeQuery->reportable())
                ->get();

        $openIncidents = $reportableIncidents
            ->whereIn('status', [WeaponIncident::STATUS_OPEN, WeaponIncident::STATUS_IN_PROGRESS])
            ->values();

        $incidentTypeMap = IncidentType::query()
            ->reportable()
            ->whereIn('name', self::INCIDENT_ORDER)
            ->get()
            ->keyBy('name');

        $incidentColors = [
            'Hurtada' => '#be123c',
            'Perdida' => '#b91c1c',
            'Incautada' => '#7c2d12',
            'Dar de Baja' => '#4b5563',
        ];

        $incidentCounts = collect(self::INCIDENT_ORDER)
            ->map(function (string $label) use ($incidentTypeMap, $openIncidents, $incidentColors) {
                $type = $incidentTypeMap->get($label);

                return [
                    'label' => $label,
                    'type' => $type,
                    'value' => $type ? $openIncidents->where('incident_type_id', $type->id)->count() : 0,
                    'color' => $incidentColors[$label] ?? '#475569',
                ];
            });

        $transferCounts = $this->transferStatusCounts($user);
        $responsibleBoard = $this->buildResponsibleBoard($weapons, $reportableIncidents);
        $incidentAging = $this->buildIncidentAging($openIncidents);
        $custodyChart = $this->buildCustodyChart($weapons);
        $incidentTimeline = $this->buildIncidentTimeline($user, $weaponIds);
        $complianceTrend = $this->buildComplianceTrend($revalidatableRenewalDocuments);
        $transferTimeline = $this->buildTransferTimeline($user);

        $totalWeapons = $weapons->count();
        $outsideInventoryCount = $weapons
            ->filter(fn (Weapon $weapon) => $weapon->isExcludedFromRevalidationDocuments())
            ->count();
        $inInventoryCount = $totalWeapons - $outsideInventoryCount;
        $openSeizureWeaponIds = $this->weaponIdsWithActiveSeizureForRevalidation($weaponIds);
        $openSeizureCount = count($openSeizureWeaponIds);
        $expiringSoonCount = $riskCounts['Por vencer'] + $riskCounts['Preventivas'];

        $incautadaType = $incidentTypeMap->get('Incautada');

        $activeDestinationWeapons = $weapons
            ->filter(fn (Weapon $weapon) => $weapon->activeClientAssignment)
            ->values();

        $operationalDistribution = [
            'Solo puesto' => $activeDestinationWeapons
                ->filter(fn (Weapon $weapon) => $weapon->activePostAssignment && ! $weapon->activeWorkerAssignment)
                ->count(),
            'Solo trabajador' => $activeDestinationWeapons
                ->filter(fn (Weapon $weapon) => ! $weapon->activePostAssignment && $weapon->activeWorkerAssignment)
                ->count(),
            'Puesto y trabajador' => $activeDestinationWeapons
                ->filter(fn (Weapon $weapon) => $weapon->activePostAssignment && $weapon->activeWorkerAssignment)
                ->count(),
            'Sin asignación interna' => $activeDestinationWeapons
                ->filter(fn (Weapon $weapon) => ! $weapon->activePostAssignment && ! $weapon->activeWorkerAssignment)
                ->count(),
        ];

        $clientCount = $this->clientsQuery($user)->count();
        $postCount = $this->postsQuery($user)->count();
        $workerCount = $this->workersQuery($user)->count();

        $riskItems = [
            ['label' => 'Vencidas', 'value' => $riskCounts['Vencidas'], 'color' => '#dc2626'],
            ['label' => 'Por vencer', 'value' => $riskCounts['Por vencer'], 'color' => '#ea580c'],
            ['label' => 'Preventivas', 'value' => $riskCounts['Preventivas'], 'color' => '#d97706'],
            ['label' => 'Vigentes', 'value' => $riskCounts['Vigentes'], 'color' => '#15803d'],
        ];

        return [
            'scope_label' => $this->scopeLabel($user),
            'as_of' => now(),
            'kpis' => $this->buildInventoryKpis(
                $user,
                $totalWeapons,
                $outsideInventoryCount,
                $inInventoryCount,
                $openSeizureCount,
                $riskCounts['Vencidas'],
                $expiringSoonCount,
                $incautadaType
            ),
            'meta' => [
                [
                    'label' => 'Clientes',
                    'value' => $clientCount,
                    'url' => $user->canViewModule('clients') ? route('clients.index') : null,
                ],
                [
                    'label' => 'Puestos',
                    'value' => $postCount,
                    'url' => $user->canViewModule('posts') ? route('posts.index') : null,
                ],
                [
                    'label' => 'Trabajadores',
                    'value' => $workerCount,
                    'url' => $user->canViewModule('workers') ? route('workers.index') : null,
                ],
                [
                    'label' => 'Transferencias pendientes',
                    'value' => $transferCounts['Pendientes'],
                    'url' => $user->canViewModule('transfers') ? route('transfers.index') : null,
                ],
            ],
            'responsible_board' => [
                'rows' => $responsibleBoard,
            ],
            'responsible_chart' => [
                'items' => $responsibleCounts->map(fn (int $value, string $label) => [
                    'label' => $label,
                    'value' => $value,
                ])->values()->all(),
                'max' => max(1, (int) $responsibleCounts->max()),
            ],
            'renewal_chart' => [
                'items' => $renewalMonths->all(),
                'max' => max(1, (int) $renewalMonths->max('total')),
                'years' => $availableRenewalYears->all(),
                'selected_year' => $selectedRenewalYear,
            ],
            'risk_chart' => [
                'items' => $riskItems,
                'total' => array_sum($riskCounts),
                'donut_style' => $this->buildDonutStyle($riskItems),
            ],
            'incident_chart' => [
                'items' => $incidentCounts->map(function (array $item) {
                    return [
                        'label' => $item['label'],
                        'value' => (int) $item['value'],
                        'color' => $item['color'],
                        'url' => $item['type']
                            ? route('reports.weapon-incidents.show', ['incidentType' => $item['type']->code])
                            : route('reports.weapon-incidents.index'),
                    ];
                })->all(),
                'total' => (int) $incidentCounts->sum('value'),
                'max' => max(1, (int) $incidentCounts->max('value')),
            ],
            'incident_aging' => $incidentAging,
            'custody_chart' => $custodyChart,
            'incident_timeline' => $incidentTimeline,
            'compliance_trend' => $complianceTrend,
            'transfer_timeline' => $transferTimeline,
            'transfer_chart' => [
                'items' => collect($transferCounts)->map(function (int $value, string $label) {
                    $colors = [
                        'Pendientes' => '#2563eb',
                        'Aceptadas' => '#15803d',
                        'Rechazadas' => '#dc2626',
                        'Canceladas' => '#64748b',
                    ];

                    return [
                        'label' => $label,
                        'value' => $value,
                        'color' => $colors[$label] ?? '#475569',
                    ];
                })->values()->all(),
                'max' => max(1, max($transferCounts)),
            ],
            'operational_chart' => [
                'items' => collect($operationalDistribution)->map(function (int $value, string $label) {
                    $colors = [
                        'Solo puesto' => '#0891b2',
                        'Solo trabajador' => '#7c3aed',
                        'Puesto y trabajador' => '#0d9488',
                        'Sin asignación interna' => '#f59e0b',
                    ];

                    return [
                        'label' => $label,
                        'value' => $value,
                        'color' => $colors[$label] ?? '#475569',
                    ];
                })->values()->all(),
                'total' => array_sum($operationalDistribution),
                'max' => max(1, max($operationalDistribution)),
            ],
            'chart_config' => [
                'incidentsByType' => $incidentCounts->map(fn (array $item) => [
                    'label' => $item['label'],
                    'value' => (int) $item['value'],
                    'color' => $item['color'],
                ])->values()->all(),
                'aging' => $incidentAging,
                'custody' => $custodyChart['items'],
                'renewal' => [
                    'labels' => $renewalMonths->pluck('label')->all(),
                    'vigente' => $renewalMonths->pluck('vigente')->all(),
                    'preventiva' => $renewalMonths->pluck('preventiva')->all(),
                    'por_vencer' => $renewalMonths->pluck('por_vencer')->all(),
                    'vencido' => $renewalMonths->pluck('vencido')->all(),
                    'incautada' => $renewalMonths->pluck('incautada')->all(),
                ],
                'incidentTimeline' => $incidentTimeline,
                'complianceTrend' => $complianceTrend,
                'transferTimeline' => $transferTimeline,
                'risk' => $riskItems,
                'operational' => collect($operationalDistribution)->map(fn (int $value, string $label) => [
                    'label' => $label,
                    'value' => $value,
                ])->values()->all(),
            ],
        ];
    }

    /**
     * @param  Collection<int, Weapon>  $weapons
     * @param  Collection<int, WeaponIncident>  $reportableIncidents
     * @return list<array{name: string, zone: string, weapons: int, ammo: int, providers: int, open: int, closed: int, total: int}>
     */
    private function buildResponsibleBoard(Collection $weapons, Collection $reportableIncidents): array
    {
        $incidentsByWeapon = $reportableIncidents->groupBy('weapon_id');

        return $weapons
            ->filter(fn (Weapon $weapon) => filled($weapon->activeClientAssignment?->responsible?->name))
            ->groupBy(fn (Weapon $weapon) => (int) $weapon->activeClientAssignment->responsible_user_id)
            ->map(function (Collection $group) use ($incidentsByWeapon) {
                /** @var Weapon $sample */
                $sample = $group->first();
                $responsible = $sample->activeClientAssignment?->responsible;
                $weaponIds = $group->pluck('id');

                $open = 0;
                $closed = 0;
                foreach ($weaponIds as $weaponId) {
                    foreach ($incidentsByWeapon->get($weaponId, collect()) as $incident) {
                        if (in_array($incident->status, [WeaponIncident::STATUS_OPEN, WeaponIncident::STATUS_IN_PROGRESS], true)) {
                            $open++;
                        } else {
                            $closed++;
                        }
                    }
                }

                $ammo = $group->sum(function (Weapon $weapon) {
                    $fromLines = (int) $weapon->ammunitionLines
                        ->where('is_active', true)
                        ->sum('quantity');
                    if ($fromLines > 0) {
                        return $fromLines;
                    }

                    return (int) ($weapon->activePostAssignment?->ammo_count
                        ?? $weapon->activeWorkerAssignment?->ammo_count
                        ?? 0);
                });

                $providers = $group->sum(function (Weapon $weapon) {
                    return (int) ($weapon->activePostAssignment?->provider_count
                        ?? $weapon->activeWorkerAssignment?->provider_count
                        ?? 0);
                });

                $clients = $group
                    ->map(fn (Weapon $weapon) => $weapon->activeClientAssignment?->client?->name)
                    ->filter()
                    ->unique()
                    ->values();

                return [
                    'name' => $responsible?->name ?? __('Sin responsable'),
                    'zone' => $clients->take(2)->implode(' · ').($clients->count() > 2 ? '…' : ''),
                    'weapons' => $group->count(),
                    'ammo' => $ammo,
                    'providers' => $providers,
                    'open' => $open,
                    'closed' => $closed,
                    'total' => $open + $closed,
                ];
            })
            ->sortByDesc('weapons')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, WeaponIncident>  $openIncidents
     * @return list<array{label: string, value: int}>
     */
    private function buildIncidentAging(Collection $openIncidents): array
    {
        $buckets = [
            ['label' => '0–7 d', 'min' => 0, 'max' => 7],
            ['label' => '8–30 d', 'min' => 8, 'max' => 30],
            ['label' => '31–90 d', 'min' => 31, 'max' => 90],
            ['label' => '> 90 d', 'min' => 91, 'max' => null],
        ];

        $ages = $openIncidents
            ->filter(fn (WeaponIncident $incident) => $incident->reported_at !== null)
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

    /**
     * @param  Collection<int, Weapon>  $weapons
     * @return array{items: list<array{label: string, value: int, color: string}>}
     */
    private function buildCustodyChart(Collection $weapons): array
    {
        $counts = [
            PostCustodyRole::ARMERILLO => 0,
            PostCustodyRole::ARMERILLO_PARA_MANTENIMIENTO => 0,
            PostCustodyRole::ARMERO => 0,
        ];

        foreach ($weapons as $weapon) {
            $role = $weapon->activeCustodyRole();
            if ($role && array_key_exists($role, $counts)) {
                $counts[$role]++;
            }
        }

        $labels = [
            PostCustodyRole::ARMERILLO => __('Armerillo'),
            PostCustodyRole::ARMERILLO_PARA_MANTENIMIENTO => __('Para mantenimiento'),
            PostCustodyRole::ARMERO => __('Armero'),
        ];
        $colors = [
            PostCustodyRole::ARMERILLO => '#0891b2',
            PostCustodyRole::ARMERILLO_PARA_MANTENIMIENTO => '#d97706',
            PostCustodyRole::ARMERO => '#7c3aed',
        ];

        return [
            'items' => collect($counts)->map(fn (int $value, string $role) => [
                'label' => $labels[$role] ?? $role,
                'value' => $value,
                'color' => $colors[$role] ?? '#475569',
            ])->values()->all(),
        ];
    }

    /**
     * @return array{labels: list<string>, reported: list<int>, closed: list<int>}
     */
    private function buildIncidentTimeline(User $user, Collection $weaponIds): array
    {
        $year = (int) now()->year;
        $labels = [];
        $reported = [];
        $closed = [];

        for ($month = 1; $month <= 12; $month++) {
            $labels[] = Carbon::create($year, $month, 1)->locale(app()->getLocale())->translatedFormat('M');
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            $monthQuery = WeaponIncident::query()
                ->whereHas('type', fn (Builder $typeQuery) => $typeQuery->reportable())
                ->when(
                    $this->limitsToResponsibleScope($user),
                    fn (Builder $query) => $query->whereIn('weapon_id', $weaponIds->all())
                );

            $reported[] = (clone $monthQuery)
                ->whereBetween('reported_at', [$start, $end])
                ->count();

            $closed[] = (clone $monthQuery)
                ->whereIn('status', [WeaponIncident::STATUS_RESOLVED, WeaponIncident::STATUS_CANCELLED])
                ->whereBetween('resolved_at', [$start, $end])
                ->count();
        }

        return compact('labels', 'reported', 'closed');
    }

    /**
     * @param  Collection<int, WeaponDocument>  $documents
     * @return array{labels: list<string>, values: list<float>}
     */
    private function buildComplianceTrend(Collection $documents): array
    {
        $labels = [];
        $values = [];
        $cursor = now()->startOfMonth()->subMonths(11);

        for ($i = 0; $i < 12; $i++) {
            $asOf = $cursor->copy()->endOfMonth()->startOfDay();
            $labels[] = $cursor->copy()->locale(app()->getLocale())->translatedFormat('M');

            $total = 0;
            $vigente = 0;
            foreach ($documents as $document) {
                if (! $document->valid_until) {
                    continue;
                }
                $total++;
                $days = $asOf->diffInDays($document->valid_until, false);
                if ($days > 120) {
                    $vigente++;
                }
            }

            $values[] = $total > 0 ? round(($vigente / $total) * 100, 1) : 0.0;
            $cursor->addMonth();
        }

        return compact('labels', 'values');
    }

    /**
     * @return array{labels: list<string>, pending: list<int>, accepted: list<int>}
     */
    private function buildTransferTimeline(User $user): array
    {
        $year = (int) now()->year;
        $labels = [];
        $pending = [];
        $accepted = [];

        $base = WeaponTransfer::query()->when(
            $this->limitsToResponsibleScope($user),
            function (Builder $query) use ($user) {
                $query->where(function (Builder $builder) use ($user) {
                    $builder->where('requested_by', $user->id)
                        ->orWhere('to_user_id', $user->id);
                });
            }
        );

        for ($month = 1; $month <= 12; $month++) {
            $labels[] = Carbon::create($year, $month, 1)->locale(app()->getLocale())->translatedFormat('M');
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            $pending[] = (clone $base)
                ->where('status', WeaponTransfer::STATUS_PENDING)
                ->whereBetween('created_at', [$start, $end])
                ->count();

            $accepted[] = (clone $base)
                ->where('status', WeaponTransfer::STATUS_ACCEPTED)
                ->whereBetween('updated_at', [$start, $end])
                ->count();
        }

        return compact('labels', 'pending', 'accepted');
    }

    /**
     * @return list<array{key: string, label: string, value: int, tone: string, helper: string, url: ?string}>
     */
    private function buildInventoryKpis(
        User $user,
        int $totalWeapons,
        int $outsideInventoryCount,
        int $inInventoryCount,
        int $openSeizureCount,
        int $expiredDocumentsCount,
        int $expiringSoonCount,
        ?IncidentType $incautadaType
    ): array {
        $canAlerts = $user->isAdmin() || $user->isAuditor();

        return [
            [
                'key' => 'total',
                'label' => 'Total',
                'value' => $totalWeapons,
                'tone' => 'slate',
                'helper' => 'Inventario visible para tu rol',
                'url' => route('weapons.index'),
            ],
            [
                'key' => 'outside',
                'label' => 'No operativas',
                'value' => $outsideInventoryCount,
                'tone' => 'red',
                'helper' => 'Hurtada, perdida, incautación definitiva o dada de baja',
                'url' => route('weapons.index', ['inventory_scope' => 'non_operational']),
            ],
            [
                'key' => 'in_inventory',
                'label' => 'En inventario',
                'value' => $inInventoryCount,
                'tone' => 'green',
                'helper' => 'Armas sin salida definitiva del inventario',
                'url' => route('weapons.index', ['inventory_scope' => 'operational']),
            ],
            [
                'key' => 'seizure_open',
                'label' => 'Incautadas',
                'value' => $openSeizureCount,
                'tone' => 'brown',
                'helper' => 'Incautación en trámite (proceso abierto)',
                'url' => $incautadaType
                    ? route('reports.weapon-incidents.show', ['incidentType' => $incautadaType->code])
                    : route('reports.weapon-incidents.index'),
            ],
            [
                'key' => 'expired_docs',
                'label' => 'Vencidos',
                'value' => $expiredDocumentsCount,
                'tone' => 'red',
                'helper' => 'Revalidación vencida (armas revalidables)',
                'url' => $canAlerts ? route('alerts.documents') : null,
            ],
            [
                'key' => 'expiring_docs',
                'label' => 'Por vencer',
                'value' => $expiringSoonCount,
                'tone' => 'orange',
                'helper' => 'Revalidación en ventana de 120 días',
                'url' => $canAlerts ? route('alerts.documents') : null,
            ],
        ];
    }

    private function weaponsQuery(User $user): Builder
    {
        $query = Weapon::query();

        if ($this->limitsToResponsibleScope($user)) {
            $query->whereHas('activeClientAssignment', function (Builder $builder) use ($user) {
                $builder->where('responsible_user_id', $user->id);
            });
        }

        return $query;
    }

    private function clientsQuery(User $user): Builder
    {
        $query = Client::query();

        if ($this->limitsToResponsibleScope($user)) {
            $query->whereIn('id', $user->clients()->pluck('clients.id'));
        }

        return $query;
    }

    private function postsQuery(User $user): Builder
    {
        $query = Post::query()->active();

        if ($this->limitsToResponsibleScope($user)) {
            $query->whereIn('client_id', $user->clients()->pluck('clients.id'));
        }

        return $query;
    }

    private function workersQuery(User $user): Builder
    {
        $query = Worker::query()->active();

        if ($this->limitsToResponsibleScope($user)) {
            $query->whereIn('client_id', $user->clients()->pluck('clients.id'));
        }

        return $query;
    }

    private function renewalDocumentsQuery(User $user, Collection $weaponIds): Builder
    {
        $query = WeaponDocument::query()
            ->where('is_renewal', true)
            ->whereNotNull('valid_until');

        if ($this->limitsToResponsibleScope($user)) {
            $query->whereIn('weapon_id', $weaponIds->all());
        }

        return $query;
    }

    /**
     * @return list<int>
     */
    private function weaponIdsWithActiveSeizureForRevalidation(Collection $weaponIds): array
    {
        if ($weaponIds->isEmpty()) {
            return [];
        }

        return WeaponIncident::query()
            ->whereIn('weapon_id', $weaponIds->all())
            ->whereIn('status', [WeaponIncident::STATUS_OPEN, WeaponIncident::STATUS_IN_PROGRESS])
            ->whereHas('type', fn (Builder $typeQuery) => $typeQuery->where('code', 'incautada'))
            ->pluck('weapon_id')
            ->unique()
            ->values()
            ->all();
    }

    private function renewalAlertSegmentKey(string $state): string
    {
        return match ($state) {
            'Vigente' => 'vigente',
            'Alerta preventiva' => 'preventiva',
            "Pr\u{00F3}ximo a vencer" => 'por_vencer',
            'Vencido' => 'vencido',
            default => 'vigente',
        };
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function normalizeRenewalChartMonth(array $item): array
    {
        $vigente = (int) ($item['vigente'] ?? 0) + (int) ($item['sin_novedad'] ?? 0);
        $preventiva = (int) ($item['preventiva'] ?? 0);
        $porVencer = (int) ($item['por_vencer'] ?? 0);
        $vencido = (int) ($item['vencido'] ?? 0);
        $incautada = (int) ($item['incautada'] ?? 0);
        $total = (int) ($item['total'] ?? 0);

        if ($total <= 0) {
            $total = $vigente + $preventiva + $porVencer + $vencido + $incautada;
        }

        return [
            'key' => $item['key'],
            'label' => $item['label'],
            'total' => $total,
            'vigente' => $vigente,
            'preventiva' => $preventiva,
            'por_vencer' => $porVencer,
            'vencido' => $vencido,
            'incautada' => $incautada,
        ];
    }

    private function transferStatusCounts(User $user): array
    {
        $query = WeaponTransfer::query();

        if ($this->limitsToResponsibleScope($user)) {
            $query->where(function (Builder $builder) use ($user) {
                $builder->where('requested_by', $user->id)
                    ->orWhere('to_user_id', $user->id);
            });
        }

        $rows = $query
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'Pendientes' => (int) ($rows[WeaponTransfer::STATUS_PENDING] ?? 0),
            'Aceptadas' => (int) ($rows[WeaponTransfer::STATUS_ACCEPTED] ?? 0),
            'Rechazadas' => (int) ($rows[WeaponTransfer::STATUS_REJECTED] ?? 0),
            'Canceladas' => (int) ($rows[WeaponTransfer::STATUS_CANCELLED] ?? 0),
        ];
    }

    private function buildDonutStyle(array $items): string
    {
        $total = max(1, array_sum(array_column($items, 'value')));
        $offset = 0.0;
        $segments = [];

        foreach ($items as $item) {
            $value = (int) ($item['value'] ?? 0);
            if ($value <= 0) {
                continue;
            }

            $start = round(($offset / $total) * 360, 2);
            $offset += $value;
            $end = round(($offset / $total) * 360, 2);
            $segments[] = sprintf('%s %sdeg %sdeg', $item['color'], $start, $end);
        }

        if ($segments === []) {
            $segments[] = '#e2e8f0 0deg 360deg';
        }

        return 'background: conic-gradient(' . implode(', ', $segments) . ');';
    }

    private function scopeLabel(User $user): string
    {
        if ($user->isResponsible()) {
            return 'Vista filtrada a tu operación';
        }

        if ($user->isAuditor()) {
            return 'Vista global de consulta';
        }

        return 'Vista global del sistema';
    }

    private function limitsToResponsibleScope(User $user): bool
    {
        return $user->isResponsible() && ! $user->isAdmin() && ! $user->isAuditor();
    }
}

