<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Models\File;
use App\Models\User;
use App\Models\WeaponPhotoStaging;
use App\Support\FieldAccessSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Las fotos de campo (aceptadas o pendientes) solo se limpian cuando inicia el siguiente periodo
 * del usuario. Las fotos oficiales de la ficha del arma no se tocan.
 */
final class RevistaStagingCleanupService
{
    /**
     * Limpia lo que quedó de periodos anteriores para un usuario de campo. Devuelve cuántas fotos eliminó.
     */
    public function clearStaleFor(User $fieldUser, ?CarbonInterface $at = null): int
    {
        $at = CarbonImmutable::instance($at ?? now());
        $periodStart = FieldAccessSchedule::currentPeriodStart($fieldUser, $at);

        if ($periodStart === null) {
            return 0;
        }

        $rows = WeaponPhotoStaging::query()
            ->with('file')
            ->where('user_id', $fieldUser->id)
            ->where('created_at', '<', $periodStart)
            ->get();

        foreach ($rows as $row) {
            $this->delete($row);
        }

        return $rows->count();
    }

    public function clearStale(?CarbonInterface $at = null): int
    {
        $total = 0;

        User::query()
            ->where('account_kind', User::KIND_FIELD)
            ->whereIn('id', WeaponPhotoStaging::query()->select('user_id'))
            ->each(function (User $fieldUser) use ($at, &$total): void {
                $total += $this->clearStaleFor($fieldUser, $at);
            });

        return $total;
    }

    /**
     * Versión liviana para cada ingreso del usuario de campo: como mucho una vez al día por usuario.
     */
    public function clearStaleForOncePerDay(User $fieldUser): void
    {
        if (Cache::add('revista:staging-cleanup:'.$fieldUser->id.':'.now()->toDateString(), true, now()->endOfDay())) {
            $this->clearStaleFor($fieldUser);
        }
    }

    private function delete(WeaponPhotoStaging $row): void
    {
        $file = $row->file;

        DB::transaction(function () use ($row, $file): void {
            $row->delete();
            $file?->delete();
        });

        if ($file instanceof File) {
            Storage::disk($file->disk)->delete($file->path);
        }
    }
}