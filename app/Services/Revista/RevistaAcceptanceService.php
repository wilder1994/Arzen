<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Models\RevistaAcceptance;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponPhotoStaging;
use App\Services\RevistaArmasScopeService;
use App\Services\WeaponPhotoStagingService;
use App\Support\RevistaWeaponPhotoSlots;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Aceptación de fotos de campo (individual o masiva): promueve las fotos a la ficha del arma y marca la
 * impronta. No genera informes; eso es una acción aparte (RevistaReportBatchService).
 */
final class RevistaAcceptanceService
{
    public function __construct(
        private readonly WeaponPhotoStagingService $stagingService,
        private readonly RevistaArmasScopeService $scopeService,
    ) {
    }

    public function acceptOne(User $reviewer, User $fieldUser, Weapon $weapon): void
    {
        $this->stagingService->approve($reviewer, $fieldUser, $weapon);
    }

    /**
     * Cuántas armas de la selección se aceptarían, cuántas ya fueron aceptadas en el periodo y cuántas no tienen las cinco fotos.
     *
     * @param  list<int>  $weaponIds
     * @return array{to_accept: int, already: int, skipped: int}
     */
    public function preview(User $reviewer, array $weaponIds): array
    {
        $result = ['to_accept' => 0, 'already' => 0, 'skipped' => 0];
        $accepted = $this->acceptedWeaponIds($weaponIds);

        foreach ($this->scopedWeapons($reviewer, $weaponIds) as $weapon) {
            if ($this->latestCompleteSubmitter($weapon) !== null) {
                $result['to_accept']++;
            } elseif (in_array($weapon->id, $accepted, true)) {
                $result['already']++;
            } else {
                $result['skipped']++;
            }
        }

        return $result;
    }

    /**
     * @param  list<int>  $weaponIds
     * @return array{accepted: int, already: int, skipped: int}
     */
    public function acceptMany(User $reviewer, array $weaponIds): array
    {
        $result = ['accepted' => 0, 'already' => 0, 'skipped' => 0];
        $accepted = $this->acceptedWeaponIds($weaponIds);

        foreach ($this->scopedWeapons($reviewer, $weaponIds) as $weapon) {
            $fieldUser = $this->latestCompleteSubmitter($weapon);

            if ($fieldUser === null) {
                in_array($weapon->id, $accepted, true) ? $result['already']++ : $result['skipped']++;

                continue;
            }

            try {
                $this->stagingService->approve($reviewer, $fieldUser, $weapon);
                $result['accepted']++;
            } catch (ValidationException) {
                $result['skipped']++;
            }
        }

        return $result;
    }

    /**
     * @param  list<int>  $weaponIds
     * @return Collection<int, Weapon>
     */
    private function scopedWeapons(User $reviewer, array $weaponIds): Collection
    {
        return $this->scopeService
            ->weaponsQueryForStaff($reviewer, [])
            ->whereIn('weapons.id', $weaponIds)
            ->get();
    }

    /**
     * @param  list<int>  $weaponIds
     * @return list<int>
     */
    private function acceptedWeaponIds(array $weaponIds): array
    {
        return RevistaAcceptance::query()
            ->where('period', now()->format('Y-m'))
            ->whereIn('weapon_id', $weaponIds)
            ->pluck('weapon_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Usuario de campo con las cinco fotos pendientes completas más recientes para el arma.
     */
    private function latestCompleteSubmitter(Weapon $weapon): ?User
    {
        $groups = WeaponPhotoStaging::query()
            ->pending()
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