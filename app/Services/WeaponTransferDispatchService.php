<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AmmunitionStock;
use App\Models\Post;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponAmmunitionLine;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponTransfer;
use App\Models\WeaponTransferAmmunition;
use App\Models\WeaponWorkerAssignment;
use App\Support\PostCustodyRole;
use Illuminate\Validation\ValidationException;

class WeaponTransferDispatchService
{
    public function __construct(
        private readonly AmmunitionStockService $ammunition,
        private readonly ProviderStockService $providers,
    ) {}

    /**
     * @param  array<int, int>|null  $quantities  line id => quantity. Null envía cada línea completa.
     */
    public function reserveWeaponAmmunition(WeaponTransfer $transfer, Weapon $weapon, ?array $quantities, User $actor): int
    {
        $lines = WeaponAmmunitionLine::query()
            ->where('weapon_id', $weapon->id)
            ->where('is_active', true)
            ->lockForUpdate()
            ->get();

        $sent = 0;

        foreach ($lines as $line) {
            $quantity = $quantities === null
                ? (int) $line->quantity
                : (int) ($quantities[$line->id] ?? 0);

            if ($quantity > (int) $line->quantity) {
                throw ValidationException::withMessages([
                    'ammo_lines' => __('La cantidad supera la munición del arma :serial.', [
                        'serial' => $weapon->serial_number,
                    ]),
                ]);
            }

            $original = (int) $line->quantity;

            if ($quantity < 1) {
                $this->returnLine($transfer, $line, $original, $weapon, $actor);
                $line->update(['is_active' => false]);

                $this->registerLineRow($transfer, $line, 0, $original);

                continue;
            }

            $remainder = $original - $quantity;
            if ($remainder > 0) {
                $this->returnLine($transfer, $line, $remainder, $weapon, $actor);
                $line->update(['quantity' => $quantity]);
            }

            $this->registerLineRow($transfer, $line, $quantity, max($remainder, 0));

            $sent += $quantity;
        }

        $this->ammunition->syncActiveAmmoCount($weapon);

        return $sent;
    }

    /**
     * @param  list<array{stock_id: int, quantity: int}>  $rows
     */
    public function reserveStock(WeaponTransfer $transfer, array $rows, User $actor): int
    {
        $sent = 0;

        foreach ($rows as $row) {
            $stock = AmmunitionStock::query()->with('post')->lockForUpdate()->findOrFail($row['stock_id']);
            $quantity = (int) $row['quantity'];
            $post = $stock->post;

            if (! $post || $post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
                throw ValidationException::withMessages([
                    'stock_lines' => __('La munición debe salir de un armerillo activo.'),
                ]);
            }

            if (! $actor->isAdmin() && (int) $post->owner_responsible_user_id !== (int) $actor->id) {
                throw ValidationException::withMessages([
                    'stock_lines' => __('No puede transferir munición de esta caja.'),
                ]);
            }

            $this->ammunition->forTransfer($transfer)->takeFromPost($post, (int) $stock->brand_id, (int) $stock->caliber_id, $stock->lot, $quantity, $actor, null);

            WeaponTransferAmmunition::query()->create([
                'weapon_transfer_id' => $transfer->id,
                'weapon_ammunition_line_id' => null,
                'origin_post_id' => $post->id,
                'brand_id' => $stock->brand_id,
                'caliber_id' => $stock->caliber_id,
                'lot' => $stock->lot,
                'quantity' => $quantity,
                'status' => WeaponTransferAmmunition::STATUS_RESERVED,
            ]);

            $sent += $quantity;
        }

        return $sent;
    }

    /**
     * @param  list<array{post_id: int, quantity: int}>  $rows
     */
    public function reserveProviderStock(WeaponTransfer $transfer, array $rows, User $actor): int
    {
        $sent = 0;
        $originPostId = null;

        foreach ($rows as $row) {
            $post = Post::query()->lockForUpdate()->findOrFail($row['post_id']);
            $quantity = (int) $row['quantity'];

            if ($post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
                throw ValidationException::withMessages([
                    'provider_stocks' => __('Los proveedores deben salir de un armerillo activo.'),
                ]);
            }

            if (! $actor->isAdmin() && (int) $post->owner_responsible_user_id !== (int) $actor->id) {
                throw ValidationException::withMessages([
                    'provider_stocks' => __('No puede transferir proveedores de esta caja.'),
                ]);
            }

            if (isset($row['stock_id'])) {
                $stock = \App\Models\ProviderStock::query()->lockForUpdate()->findOrFail($row['stock_id']);
                $this->providers->forTransfer($transfer)->take($post, (int) $stock->brand_id, (string) $stock->weapon_type, $quantity, $actor);
            } else {
                $this->providers->forTransfer($transfer)->takeLoose($post, $quantity, $actor);
            }
            $originPostId ??= $post->id;
            $sent += $quantity;
        }

        if ($sent > 0) {
            $transfer->update([
                'provider_count' => (int) ($transfer->provider_count ?? 0) + $sent,
                'provider_origin_post_id' => $transfer->provider_origin_post_id ?? $originPostId,
            ]);
        }

        return $sent;
    }

    public function holdProviders(WeaponTransfer $transfer, Weapon $weapon, int $sent, ?User $actor = null): void
    {
        if ($sent < 1) {
            return;
        }

        $assignment = $this->providerAssignment($weapon);
        $available = (int) ($assignment?->provider_count ?? 0);

        if (! $assignment || $sent > $available) {
            throw ValidationException::withMessages([
                'providers' => __('La cantidad de proveedores supera los asignados al arma :serial.', [
                    'serial' => $weapon->serial_number,
                ]),
            ]);
        }

        $remainder = $available - $sent;
        $originPost = $this->originArmerillo($weapon);

        if ($originPost) {
            if ($remainder > 0) {
                $this->providers->forTransfer($transfer, 'regreso')->receiveLoose($originPost, $remainder, $actor);
            }
            $assignment->update(['provider_count' => 0]);
            $transfer->update(['provider_origin_post_id' => $originPost->id]);
        } else {
            $assignment->update(['provider_count' => $remainder > 0 ? $remainder : 0]);
        }
    }

    public function restoreProviders(WeaponTransfer $transfer, Weapon $weapon, ?User $actor = null): void
    {
        $sent = (int) ($transfer->provider_count ?? 0);
        if ($sent < 1) {
            return;
        }

        if ($transfer->provider_origin_post_id) {
            $origin = Post::query()->find($transfer->provider_origin_post_id);
            if ($origin) {
                $this->providers->forTransfer($transfer, 'regreso')->receiveLoose($origin, $sent, $actor);

                return;
            }
        }

        $assignment = $this->providerAssignment($weapon);
        if (! $assignment) {
            return;
        }

        $assignment->update([
            'provider_count' => (int) ($assignment->provider_count ?? 0) + $sent,
        ]);
    }

    public function deliver(WeaponTransfer $transfer, ?Post $destination, User $actor): void
    {
        $rows = $transfer->ammunitions()->where('status', WeaponTransferAmmunition::STATUS_RESERVED)->get();

        $toArmerillo = $destination
            && $destination->custody_role === PostCustodyRole::ARMERILLO
            && ! $destination->isArchived();

        if ($rows->isNotEmpty()) {
            if ($rows->contains(fn (WeaponTransferAmmunition $row): bool => $row->weapon_ammunition_line_id === null) && ! $toArmerillo) {
                throw ValidationException::withMessages([
                    'post_id' => __('La munición de caja solo puede guardarse en un armerillo del destinatario. Seleccione el armerillo de destino.'),
                ]);
            }

            foreach ($rows as $row) {
                if ($row->weapon_ammunition_line_id && (int) $row->quantity < 1) {
                    $row->update(['status' => WeaponTransferAmmunition::STATUS_DELIVERED]);

                    continue;
                }

                if ($row->weapon_ammunition_line_id) {
                    $line = WeaponAmmunitionLine::query()->lockForUpdate()->find($row->weapon_ammunition_line_id);
                    if ($line && $toArmerillo && $destination) {
                        $this->ammunition->forTransfer($transfer)->deliverToPost(
                            $destination,
                            (int) $row->brand_id,
                            (int) $row->caliber_id,
                            $row->lot,
                            (int) $row->quantity,
                            $actor,
                            $transfer->weapon,
                        );
                        $line->update(['is_active' => false]);
                    }
                } elseif ($destination) {
                    $this->ammunition->forTransfer($transfer)->deliverToPost(
                        $destination,
                        (int) $row->brand_id,
                        (int) $row->caliber_id,
                        $row->lot,
                        (int) $row->quantity,
                        $actor,
                        null,
                    );
                }

                $row->update(['status' => WeaponTransferAmmunition::STATUS_DELIVERED]);
            }
        }

        $providerCount = (int) ($transfer->provider_count ?? 0);
        if ($providerCount > 0) {
            if ($transfer->weapon_id === null && ! $toArmerillo) {
                throw ValidationException::withMessages([
                    'post_id' => __('Los proveedores de caja solo pueden guardarse en un armerillo del destinatario. Seleccione el armerillo de destino.'),
                ]);
            }

            if ($toArmerillo && $destination) {
                $this->providers->forTransfer($transfer)->receiveLoose($destination, $providerCount, $actor);
            }
        }

        if ($transfer->weapon) {
            $this->ammunition->syncActiveAmmoCount($transfer->weapon);
        }
    }

    public function release(WeaponTransfer $transfer, User $actor): void
    {
        $rows = $transfer->ammunitions()
            ->where('status', WeaponTransferAmmunition::STATUS_RESERVED)
            ->with('originPost')
            ->get();

        foreach ($rows as $row) {
            if ($row->weapon_ammunition_line_id !== null) {
                $this->restoreWeaponLine($transfer, $row, $actor);
            }

            if ($row->weapon_ammunition_line_id === null && $row->originPost) {
                $this->ammunition->forTransfer($transfer)->returnToPost(
                    $row->originPost,
                    (int) $row->brand_id,
                    (int) $row->caliber_id,
                    $row->lot,
                    (int) $row->quantity,
                    $actor,
                    null,
                );
            }

            $row->update(['status' => WeaponTransferAmmunition::STATUS_RETURNED]);
        }

        if ($transfer->provider_count) {
            if ($transfer->weapon) {
                $transfer->weapon->load(['activePostAssignment', 'activeWorkerAssignment']);
                $this->restoreProviders($transfer, $transfer->weapon, $actor);
            } elseif ($transfer->provider_origin_post_id) {
                $origin = Post::query()->find($transfer->provider_origin_post_id);
                if ($origin) {
                    $this->providers->forTransfer($transfer, 'regreso')->receiveLoose($origin, (int) $transfer->provider_count, $actor);
                }
            }
        }

        if ($transfer->weapon) {
            $this->ammunition->syncActiveAmmoCount($transfer->weapon);
        }
    }

    public function providersForAssignment(WeaponTransfer $transfer, ?Post $destination): ?int
    {
        $count = (int) ($transfer->provider_count ?? 0);
        if ($count < 1) {
            return null;
        }

        if ($destination && $destination->custody_role === PostCustodyRole::ARMERILLO && ! $destination->isArchived()) {
            return null;
        }

        return $count;
    }

    private function registerLineRow(WeaponTransfer $transfer, WeaponAmmunitionLine $line, int $sent, int $returned): void
    {
        WeaponTransferAmmunition::query()->create([
            'weapon_transfer_id' => $transfer->id,
            'weapon_ammunition_line_id' => $line->id,
            'origin_post_id' => $line->post_id,
            'brand_id' => $line->brand_id,
            'caliber_id' => $line->caliber_id,
            'lot' => $line->lot,
            'quantity' => $sent,
            'returned_quantity' => $returned,
            'status' => WeaponTransferAmmunition::STATUS_RESERVED,
        ]);
    }

    /**
     * Cancelar o rechazar: la munición que se devolvió al armerillo al solicitar vuelve al arma.
     */
    private function restoreWeaponLine(WeaponTransfer $transfer, WeaponTransferAmmunition $row, User $actor): void
    {
        $returned = (int) $row->returned_quantity;
        if ($returned < 1 || ! $row->weapon_ammunition_line_id || ! $row->originPost) {
            return;
        }

        $line = WeaponAmmunitionLine::query()->lockForUpdate()->find($row->weapon_ammunition_line_id);
        if (! $line) {
            return;
        }

        $stock = AmmunitionStock::query()
            ->where('post_id', $row->origin_post_id)
            ->where('brand_id', $row->brand_id)
            ->where('caliber_id', $row->caliber_id)
            ->where('lot', trim((string) $row->lot))
            ->lockForUpdate()
            ->first();

        $restore = min($returned, (int) ($stock?->quantity ?? 0));
        if ($restore < 1) {
            return;
        }

        $this->ammunition->forTransfer($transfer)->restoreToWeapon(
            $row->originPost,
            (int) $row->brand_id,
            (int) $row->caliber_id,
            $row->lot,
            $restore,
            $actor,
            $transfer->weapon,
        );

        $line->update([
            'is_active' => true,
            'quantity' => ((int) $row->quantity < 1 ? 0 : (int) $line->quantity) + $restore,
        ]);
    }

    private function returnLine(WeaponTransfer $transfer, WeaponAmmunitionLine $line, int $quantity, Weapon $weapon, User $actor): void
    {
        $line->loadMissing('post');
        if (! $line->post || $quantity < 1) {
            throw ValidationException::withMessages([
                'ammo_lines' => __('La línea de munición no tiene caja de origen.'),
            ]);
        }

        $this->ammunition->forTransfer($transfer)->returnToPost(
            $line->post,
            (int) $line->brand_id,
            (int) $line->caliber_id,
            $line->lot,
            $quantity,
            $actor,
            $weapon,
        );
    }

    private function providerAssignment(Weapon $weapon): WeaponPostAssignment|WeaponWorkerAssignment|null
    {
        $weapon->loadMissing(['activePostAssignment', 'activeWorkerAssignment']);
        $post = $weapon->activePostAssignment;
        if ($post && $post->provider_count !== null) {
            return $post;
        }

        $worker = $weapon->activeWorkerAssignment;
        if ($worker && $worker->provider_count !== null) {
            return $worker;
        }

        return $post ?: $worker;
    }

    private function originArmerillo(Weapon $weapon): ?Post
    {
        $weapon->loadMissing('activePostAssignment.post');
        $post = $weapon->activePostAssignment?->post;
        if (! $post || $post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
            return null;
        }

        return $post;
    }
}
