<?php

declare(strict_types=1);

namespace App\Services\Transfers;

use App\Models\User;
use App\Models\WeaponTransfer;
use App\Services\WeaponCustodyService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consultas y reglas de visibilidad del listado de transferencias.
 * Concentra lo que antes se repetía en el controlador y en la vista.
 */
final class TransferListService
{
    public const STATUSES = [
        WeaponTransfer::STATUS_PENDING,
        WeaponTransfer::STATUS_ACCEPTED,
        WeaponTransfer::STATUS_REJECTED,
        WeaponTransfer::STATUS_CANCELLED,
    ];

    public function __construct(private readonly WeaponCustodyService $custody)
    {
    }

    public function normalizeStatus(mixed $status): string
    {
        return is_string($status) && in_array($status, self::STATUSES, true)
            ? $status
            : WeaponTransfer::STATUS_PENDING;
    }

    /**
     * @return array<int|string, mixed>
     */
    public function relations(): array
    {
        return [
            'weapon', 'fromUser', 'toUser', 'fromClient', 'newClient', 'toUser.clients', 'requestedBy',
            'answeredBy', 'destinationPost', 'destinationWorker', 'providerOriginPost',
            'ammunitions' => fn ($query) => $query->where('quantity', '>', 0)->with(['brand', 'caliber', 'originPost']),
        ];
    }

    /**
     * Transferencias en las que participa el usuario; administración y auditoría ven todas.
     *
     * @return Builder<WeaponTransfer>
     */
    public function visibleTo(User $user): Builder
    {
        $query = WeaponTransfer::query();

        if (! $user->isAdmin() && ! $user->isAuditor()) {
            $query->where(function (Builder $builder) use ($user): void {
                $builder->where('to_user_id', $user->id)
                    ->orWhere('from_user_id', $user->id)
                    ->orWhere('requested_by', $user->id);
            });
        }

        return $query;
    }

    /**
     * @param  Builder<WeaponTransfer>  $query
     * @return Builder<WeaponTransfer>
     */
    public function search(Builder $query, string $search): Builder
    {
        if ($search === '') {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($search): void {
            $builder->whereHas('weapon', function (Builder $weaponQuery) use ($search): void {
                $weaponQuery->where('internal_code', 'like', '%'.$search.'%')
                    ->orWhere('serial_number', 'like', '%'.$search.'%');
            })->orWhereHas('fromClient', function (Builder $clientQuery) use ($search): void {
                $clientQuery->where('name', 'like', '%'.$search.'%');
            })->orWhereHas('newClient', function (Builder $clientQuery) use ($search): void {
                $clientQuery->where('name', 'like', '%'.$search.'%');
            });
        });
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(User $user, string $search): array
    {
        $counts = $this->search($this->visibleTo($user), $search)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];
        foreach (self::STATUSES as $status) {
            $result[$status] = (int) ($counts[$status] ?? 0);
        }

        return $result;
    }

    /**
     * Qué puede hacer el usuario con cada transferencia del listado.
     *
     * @param  iterable<WeaponTransfer>  $transfers
     * @return array<int, array{accept: bool, maintenance: bool, cancel: bool}>
     */
    public function abilities(User $user, iterable $transfers, bool $canManage): array
    {
        $abilities = [];

        foreach ($transfers as $transfer) {
            $pending = $transfer->status === WeaponTransfer::STATUS_PENDING;
            $isReceiver = (int) $transfer->to_user_id === (int) $user->id;
            $isSender = (int) $transfer->requested_by === (int) $user->id;
            $maintenance = $transfer->isForMaintenance();
            $canAcceptMaintenance = $maintenance && $this->custody->canAcceptMaintenanceTransfer($user, $transfer);

            $accept = $canManage && $pending && (
                $canAcceptMaintenance || (! $maintenance && ($user->isAdmin() || $isReceiver))
            );

            $abilities[$transfer->id] = [
                'accept' => $accept,
                'maintenance' => $maintenance,
                'cancel' => $pending && ($user->isAdmin() || $isSender || $isReceiver),
            ];
        }

        return $abilities;
    }
}
