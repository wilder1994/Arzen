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

    public function acceptOne(User $reviewer, User $fieldUser, Weapon $weapon): RevistaReport
    {
        $this->stagingService->approve($reviewer, $fieldUser, $weapon);

        return $this->reports->generate($reviewer, $fieldUser, collect([$weapon]));
    }

    /**
     * @param  list<int>  $weaponIds
     * @return array{accepted: int, skipped: int, reports: Collection<int, RevistaReport>}
     */
    public function acceptMany(User $reviewer, array $weaponIds): array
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
            ->map(fn (array $group) => $this->reports->generate($reviewer, $group['user'], $group['weapons']))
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
