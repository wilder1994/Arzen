<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Programador de los usuarios de campo: cada cuántos meses se habilitan y en qué rango de días del mes.
 */
final class FieldAccessSchedule
{
    public const MAX_PERIOD_MONTHS = 12;

    public static function periodMonths(User $user): int
    {
        return max(1, min(self::MAX_PERIOD_MONTHS, (int) ($user->field_period_months ?: 1)));
    }

    public static function isOpen(User $user, ?CarbonInterface $at = null): bool
    {
        $at = self::at($at);
        $day = (int) $at->day;
        $startsOn = self::startDate($user);

        if ($startsOn !== null && $at->startOfDay()->lessThan($startsOn)) {
            return false;
        }

        return self::monthIsDue($user, $at)
            && $day >= (int) $user->field_day_start
            && $day <= (int) $user->field_day_end;
    }

    /**
     * El mes entra en el ciclo cuando la distancia en meses al mes de inicio es múltiplo del periodo.
     */
    public static function monthIsDue(User $user, ?CarbonInterface $at = null): bool
    {
        $period = self::periodMonths($user);
        if ($period === 1) {
            return true;
        }

        $at = self::at($at);
        $anchor = self::anchor($user);
        $distance = ($at->year - $anchor->year) * 12 + ($at->month - $anchor->month);

        return (($distance % $period) + $period) % $period === 0;
    }

    /**
     * Ventana vigente o, si no la hay, la siguiente.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public static function nextWindow(User $user, ?CarbonInterface $at = null): array
    {
        $at = self::at($at);
        $cursor = $at->startOfMonth();

        for ($step = 0; $step <= self::MAX_PERIOD_MONTHS * 2; $step++) {
            $month = $cursor->addMonthsNoOverflow($step);
            if (! self::monthIsDue($user, $month)) {
                continue;
            }

            $window = self::windowFor($user, $month);
            $start = $window['start'];
            $end = $window['end'];

            if ($end->greaterThanOrEqualTo($start) && $end->greaterThanOrEqualTo($at)) {
                return ['start' => $start, 'end' => $end];
            }
        }

        return self::windowFor($user, $cursor->addMonthsNoOverflow(self::periodMonths($user)));
    }

    /**
     * Inicio de la ventana más reciente que ya comenzó (el periodo en curso), o null si aún no empieza ninguna.
     */
    public static function currentPeriodStart(User $user, ?CarbonInterface $at = null): ?CarbonImmutable
    {
        $at = self::at($at);
        $cursor = $at->startOfMonth();

        for ($step = 0; $step <= self::MAX_PERIOD_MONTHS; $step++) {
            $month = $cursor->subMonthsNoOverflow($step);
            if (! self::monthIsDue($user, $month)) {
                continue;
            }

            $start = self::windowFor($user, $month)['start'];
            if ($start->lessThanOrEqualTo($at)) {
                return $start;
            }
        }

        return null;
    }

    /**
     * Inicio de la próxima ventana que todavía no comienza.
     */
    public static function nextPeriodStart(User $user, ?CarbonInterface $at = null): CarbonImmutable
    {
        $at = self::at($at);
        $cursor = $at->startOfMonth();

        for ($step = 0; $step <= self::MAX_PERIOD_MONTHS * 2; $step++) {
            $month = $cursor->addMonthsNoOverflow($step);
            if (! self::monthIsDue($user, $month)) {
                continue;
            }

            $start = self::windowFor($user, $month)['start'];
            if ($start->greaterThan($at)) {
                return $start;
            }
        }

        return self::windowFor($user, $cursor->addMonthsNoOverflow(self::periodMonths($user)))['start'];
    }

    /**
     * Último mes (Y-m) cubierto por el ciclo vigente: desde el último mes que le tocó, más (periodo - 1) meses.
     */
    public static function cycleEndMonth(User $user, ?CarbonInterface $at = null): string
    {
        $at = self::at($at)->startOfMonth();
        $period = self::periodMonths($user);
        $start = $at;

        for ($step = 0; $step < $period; $step++) {
            $month = $at->subMonthsNoOverflow($step);
            if (self::monthIsDue($user, $month)) {
                $start = $month;
                break;
            }
        }

        return $start->addMonthsNoOverflow($period - 1)->format('Y-m');
    }

    /**
     * Rango de fechas (inicio y fin) de la ventana del mes dado, con los días ajustados al largo del mes.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public static function windowFor(User $user, ?CarbonInterface $at = null): array
    {
        $month = self::at($at)->startOfMonth();
        $start = $month->day(min((int) $user->field_day_start, $month->daysInMonth))->startOfDay();
        $end = $month->day(min((int) $user->field_day_end, $month->daysInMonth))->endOfDay();
        $startsOn = self::startDate($user);

        if ($startsOn !== null && $start->lessThan($startsOn) && $startsOn->isSameMonth($month)) {
            $start = $startsOn;
        }

        return ['start' => $start, 'end' => $end];
    }

    public static function describe(User $user): string
    {
        $period = self::periodMonths($user);
        $cadence = $period === 1 ? __('Cada mes') : __('Cada :n meses', ['n' => $period]);

        return $cadence.', '.__('del día :start al día :end', [
            'start' => (int) $user->field_day_start,
            'end' => (int) $user->field_day_end,
        ]);
    }

    /**
     * Primer día en que el usuario puede subir fotos (fecha elegida en el calendario del programador).
     */
    public static function startDate(User $user): ?CarbonImmutable
    {
        return $user->field_period_start ? CarbonImmutable::instance($user->field_period_start)->startOfDay() : null;
    }

    private static function anchor(User $user): CarbonImmutable
    {
        $start = $user->field_period_start ?? $user->created_at ?? now();

        return CarbonImmutable::instance($start)->startOfMonth();
    }

    private static function at(?CarbonInterface $at): CarbonImmutable
    {
        return CarbonImmutable::instance($at ?? now());
    }
}
