<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Models\RevistaAcceptance;
use App\Models\RevistaReport;
use App\Models\User;
use App\Models\Weapon;
use App\Services\RevistaArmasScopeService;
use Illuminate\Support\Collection;

/**
 * Generación de informes de revista, independiente de la aceptación de fotos. Se hace en cualquier momento
 * sobre armas ya aceptadas en el periodo; si alguna ya figura en un informe del periodo se pide decidir.
 */
final class RevistaReportBatchService
{
    public const DECISION_NEW = 'new';

    public const DECISION_REPLACE = 'replace';

    public function __construct(
        private readonly RevistaReportService $reports,
        private readonly RevistaArmasScopeService $scopeService,
    ) {
    }

    /**
     * Armas de la selección aceptadas en el periodo actual, agrupadas por usuario de campo.
     *
     * @param  list<int>  $weaponIds
     * @return Collection<int, array{user: ?User, weapons: Collection<int, Weapon>}>
     */
    public function eligibleGroups(User $staff, array $weaponIds): Collection
    {
        $weapons = $this->scopeService
            ->weaponsQueryForStaff($staff, [])
            ->whereIn('weapons.id', $weaponIds)
            ->get()
            ->keyBy('id');

        if ($weapons->isEmpty()) {
            return collect();
        }

        $acceptances = RevistaAcceptance::query()
            ->with('fieldUser')
            ->where('period', now()->format('Y-m'))
            ->whereIn('weapon_id', $weapons->keys())
            ->get();

        return $acceptances
            ->groupBy(fn (RevistaAcceptance $acceptance): int => (int) $acceptance->field_user_id)
            ->map(fn (Collection $rows): array => [
                'user' => $rows->first()->fieldUser,
                'weapons' => $rows->map(fn (RevistaAcceptance $row): ?Weapon => $weapons->get($row->weapon_id))->filter()->values(),
            ])
            ->values();
    }

    /**
     * Informes del periodo actual que ya incluyen alguna de las armas elegibles.
     *
     * @param  list<int>  $weaponIds
     * @return Collection<int, array{report: RevistaReport, label: string, serials: list<string>, can_replace: bool}>
     */
    public function conflictsFor(User $staff, array $weaponIds): Collection
    {
        $weapons = $this->eligibleGroups($staff, $weaponIds)->flatMap(fn (array $group) => $group['weapons'])->keyBy('id');

        if ($weapons->isEmpty()) {
            return collect();
        }

        return RevistaReport::query()
            ->with('fieldUser:id,name')
            ->where('period', now()->format('Y-m'))
            ->orderBy('id')
            ->get()
            ->map(function (RevistaReport $report) use ($weapons, $staff): ?array {
                $shared = collect((array) $report->weapon_ids)->map(fn ($id): int => (int) $id)->intersect($weapons->keys());
                if ($shared->isEmpty()) {
                    return null;
                }

                return [
                    'report' => $report,
                    'label' => '#'.$report->id.' · '.($report->fieldUser?->name ?? '—').' · '.$report->created_at?->format('d/m/Y H:i'),
                    'serials' => $shared->map(fn (int $id): string => (string) $weapons->get($id)?->serial_number)->values()->all(),
                    'can_replace' => $this->canReplace($staff, $report),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @param  list<int>  $weaponIds
     * @return array{conflicts: list<array{id: int, label: string, serials: list<string>, can_replace: bool}>, needs_decision: bool, blocked: bool, replace: Collection<int, RevistaReport>}
     */
    public function resolveDecision(User $staff, array $weaponIds, ?string $decision): array
    {
        $conflicts = $this->conflictsFor($staff, $weaponIds);
        $payload = $conflicts->map(fn (array $row): array => [
            'id' => (int) $row['report']->id,
            'label' => $row['label'],
            'serials' => $row['serials'],
            'can_replace' => $row['can_replace'],
        ])->all();

        $result = ['conflicts' => $payload, 'needs_decision' => false, 'blocked' => false, 'replace' => collect()];

        if ($conflicts->isEmpty() || $decision === self::DECISION_NEW) {
            return $result;
        }

        if ($decision !== self::DECISION_REPLACE) {
            $result['needs_decision'] = true;

            return $result;
        }

        if ($conflicts->contains(fn (array $row): bool => ! $row['can_replace'])) {
            $result['blocked'] = true;

            return $result;
        }

        $result['replace'] = $conflicts->pluck('report')->values();

        return $result;
    }

    public function canReplace(User $staff, RevistaReport $report): bool
    {
        if ($staff->isAdmin() || (int) $report->generated_by === (int) $staff->id) {
            return true;
        }

        return $report->fieldUser !== null && $this->scopeService->canStaffManageFieldUser($staff, $report->fieldUser);
    }

    /**
     * @param  list<int>  $weaponIds
     * @param  Collection<int, RevistaReport>|null  $replace  Informes del periodo que el nuevo sustituye (se eliminan).
     * @return array{reports: Collection<int, RevistaReport>, generated: int, skipped: int}
     */
    public function generate(User $staff, array $weaponIds, ?Collection $replace = null): array
    {
        $groups = $this->eligibleGroups($staff, $weaponIds);
        $generated = $groups->sum(fn (array $group): int => $group['weapons']->count());

        $reports = $groups
            ->map(fn (array $group): RevistaReport => $this->generateReport($staff, $group['user'], $group['weapons'], $replace ?? collect()))
            ->values();

        return [
            'reports' => $reports,
            'generated' => $generated,
            'skipped' => max(0, count($weaponIds) - $generated),
        ];
    }

    /**
     * Genera el informe y, si sustituye a otros, conserva sus armas y elimina los anteriores.
     *
     * @param  Collection<int, Weapon>  $weapons
     * @param  Collection<int, RevistaReport>  $replace
     */
    private function generateReport(User $staff, ?User $fieldUser, Collection $weapons, Collection $replace): RevistaReport
    {
        $overlapping = $replace
            ->filter(fn (RevistaReport $old): bool => RevistaReport::query()->whereKey($old->id)->exists())
            ->filter(fn (RevistaReport $old): bool => collect((array) $old->weapon_ids)
                ->map(fn ($id): int => (int) $id)
                ->intersect($weapons->pluck('id'))
                ->isNotEmpty());

        if ($overlapping->isNotEmpty()) {
            $extraIds = $overlapping
                ->flatMap(fn (RevistaReport $old): array => array_map('intval', (array) $old->weapon_ids))
                ->unique()
                ->diff($weapons->pluck('id'));

            if ($extraIds->isNotEmpty()) {
                $weapons = $weapons->concat(Weapon::query()->whereIn('id', $extraIds)->get());
            }
        }

        $report = $this->reports->generate($staff, $fieldUser, $weapons->values());

        foreach ($overlapping as $old) {
            $this->reports->delete($old, $staff, 'replaced_by_report_'.$report->id);
        }

        return $report;
    }
}