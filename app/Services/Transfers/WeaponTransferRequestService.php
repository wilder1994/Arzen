<?php

declare(strict_types=1);

namespace App\Services\Transfers;

use App\Models\AuditLog;
use App\Models\Weapon;
use App\Models\WeaponTransfer;
use App\Services\WeaponHistoryService;
use App\Services\WeaponTransferDispatchService;
use Illuminate\Support\Facades\DB;

/**
 * Crea las transferencias pendientes de un envío: una por arma y, si hay
 * munición o proveedores de caja, una más sin arma. Todo en una sola transacción.
 */
final class WeaponTransferRequestService
{
    public function __construct(
        private readonly WeaponTransferDispatchService $dispatch,
        private readonly WeaponHistoryService $weaponHistory,
    ) {
    }

    /**
     * @return list<array{transfer_id: int, weapon_id: int|null}>
     */
    public function create(TransferRequest $request): array
    {
        $dispatched = [];

        DB::transaction(function () use ($request, &$dispatched): void {
            foreach ($request->weapons as $weapon) {
                $dispatched[] = $this->createForWeapon($request, $weapon);
            }

            if ($request->stockLines !== [] || $request->providerStocks !== []) {
                $dispatched[] = $this->createForStock($request);
            }
        });

        return $dispatched;
    }

    /**
     * @return array{transfer_id: int, weapon_id: int|null}
     */
    private function createForWeapon(TransferRequest $request, Weapon $weapon): array
    {
        $user = $request->requester;
        $activeAssignment = $weapon->activeClientAssignment;

        $providerCount = null;
        if ($request->sendProvider) {
            $available = (int) ($weapon->activePostAssignment?->provider_count ?? $weapon->activeWorkerAssignment?->provider_count ?? 0);
            $providerCount = $request->providersExplicit
                ? (int) ($request->providerQuantities[$weapon->id] ?? 0)
                : $available;
            if ($providerCount < 1) {
                $providerCount = null;
            }
        }

        $transfer = WeaponTransfer::create([
            'weapon_id' => $weapon->id,
            'from_user_id' => $activeAssignment?->responsible_user_id ?? $user->id,
            'to_user_id' => $request->recipient->id,
            'requested_by' => $user->id,
            'from_client_id' => $activeAssignment?->client_id,
            'new_client_id' => null,
            'status' => WeaponTransfer::STATUS_PENDING,
            'requested_at' => now(),
            'note' => $request->note,
            'ammo_count' => null,
            'provider_count' => $providerCount,
        ]);

        if ($providerCount) {
            $this->dispatch->holdProviders($transfer, $weapon, $providerCount, $user);
        }

        $ammoCount = $request->sendAmmo
            ? $this->dispatch->reserveWeaponAmmunition($transfer, $weapon, $request->ammoQuantities, $user)
            : 0;
        if ($ammoCount > 0) {
            $transfer->update(['ammo_count' => $ammoCount]);
        }

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'transfer_requested',
            'auditable_type' => WeaponTransfer::class,
            'auditable_id' => $transfer->id,
            'before' => null,
            'after' => [
                'weapon_id' => $weapon->id,
                'from_user_id' => $activeAssignment?->responsible_user_id ?? $user->id,
                'to_user_id' => $request->recipient->id,
                'from_client_id' => $activeAssignment?->client_id,
                'ammo_count' => $ammoCount ?: null,
                'provider_count' => $providerCount,
            ],
        ]);

        $detail = __('Destinatario: :name', ['name' => $request->recipient->name]);
        if ($activeAssignment?->client) {
            $detail .= "\n".__('Cliente actual: :name', ['name' => $activeAssignment->client->name]);
        }
        if ($ammoCount > 0) {
            $detail .= "\n".__('Munición reservada: :count', ['count' => $ammoCount]);
        }
        if ($providerCount) {
            $detail .= "\n".__('Proveedores: :count', ['count' => $providerCount]);
        }

        $this->weaponHistory->recordTransfer(
            $weapon,
            $user,
            __('Transferencia solicitada.'),
            $request->note,
            $detail,
        );

        return ['transfer_id' => $transfer->id, 'weapon_id' => $weapon->id];
    }

    /**
     * @return array{transfer_id: int, weapon_id: int|null}
     */
    private function createForStock(TransferRequest $request): array
    {
        $user = $request->requester;

        $transfer = WeaponTransfer::create([
            'weapon_id' => null,
            'from_user_id' => $user->id,
            'to_user_id' => $request->recipient->id,
            'requested_by' => $user->id,
            'from_client_id' => null,
            'new_client_id' => null,
            'status' => WeaponTransfer::STATUS_PENDING,
            'requested_at' => now(),
            'note' => $request->note,
            'ammo_count' => null,
            'provider_count' => null,
        ]);

        $ammoCount = $request->stockLines !== []
            ? $this->dispatch->reserveStock($transfer, $request->stockLines, $user)
            : 0;
        $providerCount = $request->providerStocks !== []
            ? $this->dispatch->reserveProviderStock($transfer, $request->providerStocks, $user)
            : 0;
        $transfer->update([
            'ammo_count' => $ammoCount > 0 ? $ammoCount : null,
            'provider_count' => $providerCount > 0 ? $providerCount : $transfer->provider_count,
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'transfer_requested',
            'auditable_type' => WeaponTransfer::class,
            'auditable_id' => $transfer->id,
            'before' => null,
            'after' => [
                'weapon_id' => null,
                'to_user_id' => $request->recipient->id,
                'ammo_count' => $ammoCount ?: null,
                'provider_count' => $providerCount ?: null,
                'stock' => true,
            ],
        ]);

        return ['transfer_id' => $transfer->id, 'weapon_id' => null];
    }
}
