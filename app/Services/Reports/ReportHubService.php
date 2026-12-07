<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponIncident;
use App\Services\WeaponCustodyReportService;

/**
 * Catálogo del centro de reportes con indicadores en vivo.
 */
final class ReportHubService
{
    public function __construct(
        private readonly ResponsibleInventoryService $inventory,
        private readonly WeaponCustodyReportService $custody,
    ) {
    }

    /**
     * @return array{
     *     stats: list<array{value: int, label: string}>,
     *     cards: list<array{key: string, eyebrow: string, title: string, subtitle: string, route: string, metric: string, accent: bool}>
     * }
     */
    public function overview(User $user): array
    {
        $onlyOwn = ! $user->isAdmin() && ! $user->isAuditor();

        if ($onlyOwn) {
            $weapons = Weapon::query()
                ->whereHas('clientAssignments', fn ($q) => $q->where('is_active', true)->where('responsible_user_id', $user->id))
                ->count();
            $unassigned = null;
        } else {
            $totals = $this->inventory->weaponTotals();
            $weapons = $totals['weapons'];
            $unassigned = $totals['unassigned'];
        }

        $incidentsQuery = WeaponIncident::query()->open();
        if ($onlyOwn) {
            $incidentsQuery->whereHas('weapon.clientAssignments', fn ($q) => $q->where('is_active', true)->where('responsible_user_id', $user->id));
        }
        $openIncidents = $incidentsQuery->count();

        $custodyCounts = $this->custody->dashboard($user)['counts'];
        $inCustody = (int) array_sum($custodyCounts);

        $stats = [
            ['value' => $weapons, 'label' => __('armas')],
        ];
        if ($unassigned !== null) {
            $stats[] = ['value' => $unassigned, 'label' => __('sin destino')];
        }
        $stats[] = ['value' => $openIncidents, 'label' => __('novedades abiertas')];
        $stats[] = ['value' => $inCustody, 'label' => __('en custodia o taller')];

        $cards = [
            [
                'key' => 'inventory',
                'eyebrow' => __('Consulta'),
                'title' => __('Inventario por responsable'),
                'subtitle' => __('Clientes, instalaciones, trabajadores, puestos, armas, cargadores y munición de cada cartera.'),
                'route' => route('reports.inventory'),
                'metric' => $unassigned !== null
                    ? trans_choice(':count arma sin destino|:count armas sin destino', $unassigned, ['count' => $unassigned])
                    : trans_choice(':count arma asignada|:count armas asignadas', $weapons, ['count' => $weapons]),
                'accent' => false,
            ],
            [
                'key' => 'incidents',
                'eyebrow' => __('Seguimiento'),
                'title' => __('Novedades operativas'),
                'subtitle' => __('Hurtos, pérdidas, incautaciones y bajas. Excluye mantenimiento y armerillo.'),
                'route' => route('reports.weapon-incidents.index'),
                'metric' => trans_choice(':count novedad abierta|:count novedades abiertas', $openIncidents, ['count' => $openIncidents]),
                'accent' => true,
            ],
            [
                'key' => 'custody',
                'eyebrow' => __('Operación'),
                'title' => __('Custodia y taller'),
                'subtitle' => __('Armerillo, pendiente de mantenimiento y armero.'),
                'route' => route('reports.weapon-custody.index'),
                'metric' => trans_choice(':count arma en custodia o taller|:count armas en custodia o taller', $inCustody, ['count' => $inCustody]),
                'accent' => false,
            ],
        ];

        return ['stats' => $stats, 'cards' => $cards];
    }
}
