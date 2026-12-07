<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Mail\RevistaPendingAcceptanceMail;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponPhotoStaging;
use App\Support\FieldAccessSchedule;
use App\Support\RevistaWeaponPhotoSlots;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Durante los 5 días previos al siguiente periodo avisa cada día, por correo, a cada responsable
 * qué armas tienen fotos de campo sin aceptar, porque el sistema las limpia al iniciar el periodo.
 */
final class RevistaPendingAcceptanceNotifier
{
    public const DAYS_BEFORE = 5;

    public function notifyDaily(?CarbonInterface $at = null): int
    {
        $at = CarbonImmutable::instance($at ?? now());
        $sent = 0;

        User::query()
            ->where('account_kind', User::KIND_FIELD)
            ->where('is_active', true)
            ->whereIn('id', WeaponPhotoStaging::query()->pending()->select('user_id'))
            ->each(function (User $fieldUser) use ($at, &$sent): void {
                $cleanupOn = FieldAccessSchedule::nextPeriodStart($fieldUser, $at);
                $daysLeft = $at->startOfDay()->diffInDays($cleanupOn->startOfDay(), false);

                if ($daysLeft < 1 || $daysLeft > self::DAYS_BEFORE) {
                    return;
                }

                $sent += $this->notifyFor($fieldUser, $cleanupOn, $at);
            });

        return $sent;
    }

    private function notifyFor(User $fieldUser, CarbonImmutable $cleanupOn, CarbonImmutable $at): int
    {
        $weapons = $this->pendingWeapons($fieldUser);
        if ($weapons->isEmpty()) {
            return 0;
        }

        $periodStart = FieldAccessSchedule::currentPeriodStart($fieldUser, $at) ?? $at;
        $periodLabel = ucfirst($periodStart->locale(app()->getLocale())->translatedFormat('F Y'));
        $sent = 0;

        foreach ($this->groupByResponsible($fieldUser, $weapons) as $group) {
            /** @var User $responsible */
            $responsible = $group['responsible'];
            $key = 'revista:pending-notice:'.$fieldUser->id.':'.$responsible->id.':'.$at->toDateString();

            if (! Cache::add($key, true, $at->endOfDay())) {
                continue;
            }

            try {
                Mail::to($responsible->email)->send(new RevistaPendingAcceptanceMail(
                    recipientName: $responsible->name,
                    fieldUserName: $fieldUser->name,
                    serials: $group['serials'],
                    periodLabel: $periodLabel,
                    cleanupOn: $cleanupOn->format('d/m/Y'),
                    reviewUrl: route('revista-armas.index', ['estado' => 'revision']),
                    appName: (string) config('app.name'),
                ));
                $sent++;
            } catch (Throwable $exception) {
                Cache::forget($key);
                Log::error('Revista: no se pudo enviar el aviso de fotos pendientes.', [
                    'field_user_id' => $fieldUser->id,
                    'recipient_id' => $responsible->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    /**
     * @return Collection<int, Weapon>
     */
    private function pendingWeapons(User $fieldUser): Collection
    {
        $ids = WeaponPhotoStaging::query()
            ->pending()
            ->where('user_id', $fieldUser->id)
            ->whereIn('description', RevistaWeaponPhotoSlots::keys())
            ->pluck('weapon_id')
            ->unique();

        return Weapon::query()
            ->with('activeClientAssignment:id,weapon_id,responsible_user_id')
            ->whereIn('id', $ids)
            ->orderBy('serial_number')
            ->get(['id', 'serial_number']);
    }

    /**
     * @param  Collection<int, Weapon>  $weapons
     * @return list<array{responsible: User, serials: list<string>}>
     */
    private function groupByResponsible(User $fieldUser, Collection $weapons): array
    {
        $candidates = User::query()
            ->whereIn('id', $weapons->map(fn (Weapon $weapon) => $weapon->activeClientAssignment?->responsible_user_id)
                ->push($fieldUser->field_owner_id)
                ->filter()
                ->unique()
                ->values())
            ->where('is_active', true)
            ->where('account_kind', User::KIND_PLATFORM)
            ->get()
            ->keyBy('id');

        $groups = [];
        foreach ($weapons as $weapon) {
            $responsibleId = $weapon->activeClientAssignment?->responsible_user_id;
            $responsible = $candidates->get($responsibleId) ?? $candidates->get($fieldUser->field_owner_id);
            if (! $responsible) {
                continue;
            }

            $groups[$responsible->id]['responsible'] = $responsible;
            $groups[$responsible->id]['serials'][] = (string) $weapon->serial_number;
        }

        return array_values($groups);
    }
}