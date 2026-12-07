<?php

declare(strict_types=1);

namespace App\Services\Revista;

use App\Models\RevistaDelivery;
use App\Models\RevistaAcceptance;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponPhotoStaging;
use App\Services\RevistaArmasScopeService;
use App\Support\FieldAccessSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Cumplimiento de revistas por periodo.
 *
 * Una arma "cumple" cuando sus fotos fueron aceptadas en el periodo (registro de aceptación, independiente del informe).
 * Un usuario de campo cumple cuando todas sus armas cumplen; si el periodo no le corresponde según su programador,
 * no se le exige. Un puesto cumple cuando todas sus armas de campo cumplen.
 */
final class RevistaComplianceService
{
    public const WEAPON_ACCEPTED = 'accepted';

    public const WEAPON_REVIEW = 'review';

    public const WEAPON_MISSING = 'missing';

    public const USER_COMPLETE = 'complete';

    public const USER_PARTIAL = 'partial';

    public const USER_NONE = 'none';

    public const USER_NOT_DUE = 'not_due';

    public const USER_NO_WEAPONS = 'no_weapons';

    public function __construct(private readonly RevistaArmasScopeService $scopeService)
    {
    }

    /**
     * @return array{
     *     period: string,
     *     users: Collection<int, array<string, mixed>>,
     *     weapons: Collection<int, array<string, mixed>>,
     *     posts: Collection<int, array<string, mixed>>,
     *     totals: array<string, int>
     * }
     */
    public function report(User $staff, string $period): array
    {
        $month = CarbonImmutable::createFromFormat('Y-m-d', $period.'-01')->startOfDay();

        $fieldUsers = $this->scopeService->fieldUsersQueryForStaff($staff)
            ->with([
                'fieldOwner:id,name',
                'fieldWeapons.activeClientAssignment.client:id,name',
                'fieldWeapons.activeClientAssignment.responsible:id,name',
                'fieldWeapons.activePostAssignment.post:id,name,custody_role',
            ])
            ->orderBy('name')
            ->get();

        $ids = $fieldUsers->pluck('id');

        $accepted = RevistaAcceptance::query()
            ->where('period', $period)
            ->whereIn('weapon_id', $fieldUsers->flatMap(fn (User $user) => $user->fieldWeapons->pluck('id'))->unique())
            ->get(['field_user_id', 'weapon_id'])
            ->groupBy('field_user_id')
            ->map(fn (Collection $rows): array => $rows->pluck('weapon_id')->map(fn ($id): int => (int) $id)->unique()->all());

        $inReview = WeaponPhotoStaging::query()
            ->pending()
            ->whereIn('user_id', $ids)
            ->get(['user_id', 'weapon_id'])
            ->groupBy('user_id')
            ->map(fn (Collection $rows): array => $rows->pluck('weapon_id')->map(fn ($id): int => (int) $id)->unique()->all());
        $deliveries = RevistaDelivery::query()
            ->where('period', $period)
            ->whereIn('field_user_id', $ids)
            ->get(['field_user_id', 'delivered_at'])
            ->keyBy('field_user_id');

        $users = collect();
        $weapons = collect();

        foreach ($fieldUsers as $user) {
            $acceptedIds = $accepted->get($user->id, []);
            $reviewIds = $inReview->get($user->id, []);
            $due = FieldAccessSchedule::monthIsDue($user, $month);

            $counts = [self::WEAPON_ACCEPTED => 0, self::WEAPON_REVIEW => 0, self::WEAPON_MISSING => 0];

            foreach ($user->fieldWeapons as $weapon) {
                $status = in_array($weapon->id, $acceptedIds, true)
                    ? self::WEAPON_ACCEPTED
                    : (in_array($weapon->id, $reviewIds, true) ? self::WEAPON_REVIEW : self::WEAPON_MISSING);
                $counts[$status]++;

                $weapons->push($this->weaponRow($user, $weapon, $status, $due));
            }

            $total = $user->fieldWeapons->count();
            $users->push([
                'user' => $user,
                'owner' => $user->fieldOwner?->name,
                'schedule' => FieldAccessSchedule::describe($user),
                'due' => $due,
                'total' => $total,
                'accepted' => $counts[self::WEAPON_ACCEPTED],
                'review' => $counts[self::WEAPON_REVIEW],
                'missing' => $counts[self::WEAPON_MISSING],
                'percent' => $total > 0 ? (int) round($counts[self::WEAPON_ACCEPTED] / $total * 100) : 0,
                'delivered' => $deliveries->has($user->id),
                'status' => $this->userStatus($due, $total, $counts),
            ]);
        }

        return [
            'period' => $period,
            'users' => $users,
            'weapons' => $weapons,
            'posts' => $this->postRows($weapons),
            'totals' => $this->totals($users),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function statusLabels(): array
    {
        return [
            self::USER_COMPLETE => __('Cumplió'),
            self::USER_PARTIAL => __('Parcial'),
            self::USER_NONE => __('No cumplió'),
            self::USER_NOT_DUE => __('No le corresponde'),
            self::USER_NO_WEAPONS => __('Sin armas'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function weaponStatusLabels(): array
    {
        return [
            self::WEAPON_ACCEPTED => __('Fotos aceptadas'),
            self::WEAPON_REVIEW => __('En revisión'),
            self::WEAPON_MISSING => __('Sin fotos'),
        ];
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function userStatus(bool $due, int $total, array $counts): string
    {
        if (! $due) {
            return self::USER_NOT_DUE;
        }
        if ($total === 0) {
            return self::USER_NO_WEAPONS;
        }
        if ($counts[self::WEAPON_ACCEPTED] === $total) {
            return self::USER_COMPLETE;
        }

        return ($counts[self::WEAPON_ACCEPTED] + $counts[self::WEAPON_REVIEW]) > 0
            ? self::USER_PARTIAL
            : self::USER_NONE;
    }

    /**
     * @return array<string, mixed>
     */
    private function weaponRow(User $user, Weapon $weapon, string $status, bool $due): array
    {
        $assignment = $weapon->activeClientAssignment;
        $post = $weapon->activePostAssignment?->post;

        return [
            'client' => $assignment?->client?->name ?? __('Sin cliente'),
            'post' => $post?->name ?? __('Sin puesto'),
            'post_id' => $post?->id,
            'responsible' => $assignment?->responsible?->name ?? '',
            'field_user' => $user->name,
            'internal_code' => (string) $weapon->internal_code,
            'serial' => (string) $weapon->serial_number,
            'type' => (string) $weapon->weapon_type,
            'caliber' => (string) $weapon->caliber,
            'status' => $status,
            'due' => $due,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $weapons
     * @return Collection<int, array<string, mixed>>
     */
    private function postRows(Collection $weapons): Collection
    {
        return $weapons
            ->groupBy(fn (array $row): string => $row['client'].'|'.$row['post'])
            ->map(function (Collection $rows): array {
                $total = $rows->count();
                $accepted = $rows->where('status', self::WEAPON_ACCEPTED)->count();
                $due = $rows->contains(fn (array $row): bool => $row['due']);

                return [
                    'client' => $rows->first()['client'],
                    'post' => $rows->first()['post'],
                    'weapons' => $total,
                    'accepted' => $accepted,
                    'review' => $rows->where('status', self::WEAPON_REVIEW)->count(),
                    'missing' => $rows->where('status', self::WEAPON_MISSING)->count(),
                    'status' => ! $due
                        ? self::USER_NOT_DUE
                        : ($accepted === $total ? self::USER_COMPLETE : ($accepted > 0 ? self::USER_PARTIAL : self::USER_NONE)),
                ];
            })
            ->sortBy([['client', 'asc'], ['post', 'asc']])
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $users
     * @return array<string, int>
     */
    private function totals(Collection $users): array
    {
        $due = $users->where('due', true)->where('status', '!=', self::USER_NO_WEAPONS);

        return [
            'users' => $users->count(),
            'due' => $due->count(),
            'complete' => $due->where('status', self::USER_COMPLETE)->count(),
            'partial' => $due->where('status', self::USER_PARTIAL)->count(),
            'none' => $due->where('status', self::USER_NONE)->count(),
            'delivered' => $users->where('delivered', true)->count(),
        ];
    }
}
