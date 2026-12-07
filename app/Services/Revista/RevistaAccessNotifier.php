<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Mail\RevistaWindowMail;
use App\Models\User;
use App\Models\WeaponClientAssignment;
use App\Support\FieldAccessSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Avisa por correo, al responsable de los clientes y al usuario de campo, que se habilitó (o amplió) el acceso de revista.
 */
final class RevistaAccessNotifier
{
    /**
     * Envía el aviso de habilitación a los usuarios cuya ventana está abierta y aún no se avisó en este periodo.
     */
    public function notifyOpenWindows(?CarbonInterface $at = null): int
    {
        $at = CarbonImmutable::instance($at ?? now());
        $period = $at->format('Y-m');
        $sent = 0;

        User::query()
            ->where('account_kind', User::KIND_FIELD)
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('field_notified_period')->orWhere('field_notified_period', '!=', $period))
            ->each(function (User $fieldUser) use ($at, &$sent): void {
                if (! FieldAccessSchedule::isOpen($fieldUser, $at)) {
                    return;
                }

                $sent += $this->notify($fieldUser, extension: false, at: $at);
            });

        return $sent;
    }

    /**
     * Revisión diaria sin cron: solo una vez por día, la primera vez que se llame.
     */
    public function sweepOncePerDay(): void
    {
        if (! Cache::add('revista:notify-sweep:'.now()->toDateString(), true, now()->endOfDay())) {
            return;
        }

        try {
            $this->notifyOpenWindows();
        } catch (Throwable $exception) {
            Log::warning('Revista: falló la revisión diaria de avisos.', ['error' => $exception->getMessage()]);
        }
    }

    /**
     * Reenvía el aviso cuando se amplía el rango a mano y la ventana de hoy está abierta.
     */
    public function notifyExtension(User $fieldUser, ?CarbonInterface $at = null): int
    {
        $at = CarbonImmutable::instance($at ?? now());

        if (! $fieldUser->is_active || ! FieldAccessSchedule::isOpen($fieldUser, $at)) {
            return 0;
        }

        return $this->notify($fieldUser, extension: true, at: $at);
    }

    /**
     * @return Collection<int, User>
     */
    public function recipients(User $fieldUser): Collection
    {
        $responsibleIds = WeaponClientAssignment::query()
            ->where('is_active', true)
            ->whereNotNull('responsible_user_id')
            ->whereIn('weapon_id', $fieldUser->fieldWeapons()->pluck('weapons.id'))
            ->pluck('responsible_user_id');

        if ($fieldUser->field_owner_id) {
            $responsibleIds->push($fieldUser->field_owner_id);
        }

        $responsibles = User::query()
            ->whereIn('id', $responsibleIds->unique()->values())
            ->where('is_active', true)
            ->where('account_kind', User::KIND_PLATFORM)
            ->get();

        return $responsibles->push($fieldUser)->unique('id')->values();
    }

    private function notify(User $fieldUser, bool $extension, CarbonImmutable $at): int
    {
        $window = FieldAccessSchedule::windowFor($fieldUser, $at);
        $password = $fieldUser->fieldPasswordPlain();
        $sent = 0;

        foreach ($this->recipients($fieldUser) as $recipient) {
            try {
                Mail::to($recipient->email)->send(new RevistaWindowMail(
                    recipientName: $recipient->name,
                    fieldUserName: $fieldUser->name,
                    loginUrl: route('revista-armas.guest.login'),
                    loginEmail: $fieldUser->email,
                    password: $password,
                    startsOn: $window['start']->format('d/m/Y'),
                    endsOn: $window['end']->format('d/m/Y'),
                    extension: $extension,
                    forFieldUser: $recipient->is($fieldUser),
                    appName: (string) config('app.name'),
                ));
                $sent++;
            } catch (Throwable $exception) {
                Log::error('Revista: no se pudo enviar el aviso de habilitación.', [
                    'field_user_id' => $fieldUser->id,
                    'recipient_id' => $recipient->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($sent > 0) {
            $fieldUser->forceFill(['field_notified_period' => $at->format('Y-m')])->save();
        }

        return $sent;
    }
}
