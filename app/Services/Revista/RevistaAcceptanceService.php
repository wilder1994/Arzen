<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Models\RevistaReport;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponPhotoStaging;
use App\Services\RevistaArmasScopeService;
use App\Services\WeaponPhotoStagingService;
use App\Support\RevistaWeaponPhotoSlots;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Aceptación de fotos de campo (una o masiva). Al aceptar se genera el informe con membrete
 * y se marca la impronta del arma (lo hace WeaponPhotoStagingService::approve).
 */
final class RevistaAcceptanceService
{
    public function __construct(
        private readonly WeaponPhotoStagingService $stagingService,
        private readonly RevistaArmasScopeService $scopeService,
        private readonly RevistaReportService $reports,
    ) {
    }

    public const DECISION_NEW = 'new';

    public const DECISION_REPLACE = 'replace';

    /**
     * Informes del periodo actual que ya incluyen alguna de las armas que se van a aceptar.
     *
     * @param  list<int>  $weaponIds
     * @return Collection<int, array{report: RevistaReport, label: string, serials: list<string>, can_replace: bool}>
     */
    public function conflictsFor(User $reviewer, array $weaponIds): Collection
    {
        $weapons = $this->scopeService
            ->weaponsQueryForStaff($reviewer, [])
            ->whereIn('weapons.id', $weaponIds)
            ->get(['weapons.id', 'weapons.serial_number'])
            ->filter(fn (Weapon $weapon): bool => $this->latestCompleteSubmitter($weapon) !== null)
            ->keyBy('id');

        if ($weapons->isEmpty()) {
            return collect();
        }

        return RevistaReport::query()
            ->with('fieldUser:id,name')
            ->where('period', now()->format('Y-m'))
            ->orderBy('id')
            ->get()
            ->map(function (RevistaReport $report) use ($weapons, $reviewer): ?array {
                $shared = collect((array) $report->weapon_ids)->map(fn ($id): int => (int) $id)->intersect($weapons->keys());
                if ($shared->isEmpty()) {
                    return null;
                }

                return [
                    'report' => $report,
                    'label' => '#'.$report->id.' · '.($report->fieldUser?->name ?? '—').' · '.$report->created_at?->format('d/m/Y H:i'),
                    'serials' => $shared->map(fn (int $id): string => (string) $weapons->get($id)?->serial_number)->values()->all(),
                    'can_replace' => $this->canReplace($reviewer, $report),
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Resuelve qué hacer con los informes que ya incluyen las armas, según la decisión del usuario.
     *
     * @param  list<int>  $weaponIds
     * @return array{conflicts: list<array{id: int, label: string, serials: list<string>, can_replace: bool}>, needs_decision: bool, blocked: bool, replace: Collection<int, RevistaReport>}
     */
    public function resolveDecision(User $reviewer, array $weaponIds, ?string $decision): array
    {
        $conflicts = $this->conflictsFor($reviewer, $weaponIds);
        $payload = $conflicts->map(fn (array $row): array => [
            'id' => (int) $row['report']->id,
            'label' => $row['label'],
            'serials' => $row['serials'],
            'can_replace' => $row['can_replace'],
        ])->all();

        $result = ['conflicts' => $payload, 'needs_decision' => false, 'blocked' => false, 'replace' => collect()];

        if ($conflicts->isEmpty()) {
            return $result;
        }

        if ($decision === self::DECISION_NEW) {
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

    public function canReplace(User $reviewer, RevistaReport $report): bool
    {
        if ($reviewer->isAdmin() || (int) $report->generated_by === (int) $reviewer->id) {
            return true;
        }

        return $report->fieldUser !== null && $this->scopeService->canStaffManageFieldUser($reviewer, $report->fieldUser);
    }

    /**
     * @param  Collection<int, RevistaReport>  $replace  Informes del periodo que el nuevo sustituye (se eliminan).
     */
    public function acceptOne(User $reviewer, User $fieldUser, Weapon $weapon, ?Collection $replace = null): RevistaReport
    {
        $this->stagingService->approve($reviewer, $fieldUser, $weapon);

        return $this->generateReport($reviewer, $fieldUser, collect([$weapon]), $replace ?? collect());
    }

    /**
     * Genera el informe nuevo y, si sustituye a otros, conserva sus armas y elimina los anteriores.
     *
     * @param  Collection<int, Weapon>  $weapons
     * @param  Collection<int, RevistaReport>  $replace
     */
    private function generateReport(User $reviewer, User $fieldUser, Collection $weapons, Collection $replace): RevistaReport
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

        $report = $this->reports->generate($reviewer, $fieldUser, $weapons->values());

        foreach ($overlapping as $old) {
            $this->reports->delete($old, $reviewer, 'replaced_by_report_'.$report->id);
        }

        return $report;
    }

    /**
     * @param  list<int>  $weaponIds
     * @return array{accepted: int, skipped: int, reports: Collection<int, RevistaReport>}
     */
    public function acceptMany(User $reviewer, array $weaponIds, ?Collection $replace = null): array
    {
        $weapons = $this->scopeService
            ->weaponsQueryForStaff($reviewer, [])
            ->whereIn('weapons.id', $weaponIds)
            ->get();

        /** @var array<int, array{user: User, weapons: Collection<int, Weapon>}> $accepted */
        $accepted = [];
        $skipped = 0;

        foreach ($weapons as $weapon) {
            $fieldUser = $this->latestCompleteSubmitter($weapon);
            if (! $fieldUser) {
                $skipped++;

                continue;
            }

            try {
                $this->stagingService->approve($reviewer, $fieldUser, $weapon);
            } catch (ValidationException) {
                $skipped++;

                continue;
            }

            $accepted[$fieldUser->id]['user'] = $fieldUser;
            $accepted[$fieldUser->id]['weapons'] = ($accepted[$fieldUser->id]['weapons'] ?? collect())->push($weapon);
        }

        $reports = collect($accepted)
            ->map(fn (array $group) => $this->generateReport($reviewer, $group['user'], $group['weapons'], $replace ?? collect()))
            ->values();

        return [
            'accepted' => collect($accepted)->sum(fn (array $group) => $group['weapons']->count()),
            'skipped' => $skipped,
            'reports' => $reports,
        ];
    }

    /**
     * Usuario de campo con las cinco fotos completas más recientes para el arma.
     */
    private function latestCompleteSubmitter(Weapon $weapon): ?User
    {
        $groups = WeaponPhotoStaging::query()
            ->where('weapon_id', $weapon->id)
            ->whereIn('description', RevistaWeaponPhotoSlots::keys())
            ->get()
            ->groupBy('user_id')
            ->filter(fn (Collection $rows) => $rows->pluck('description')->unique()->count() >= RevistaWeaponPhotoSlots::requiredCount())
            ->sortByDesc(fn (Collection $rows) => $rows->max('updated_at'));

        foreach ($groups->keys() as $userId) {
            $fieldUser = User::query()->whereKey($userId)->where('account_kind', User::KIND_FIELD)->first();
            if ($fieldUser && $fieldUser->fieldWeapons()->where('weapons.id', $weapon->id)->exists()) {
                return $fieldUser;
            }
        }

        return null;
    }
}
