<?php

namespace App\Services;

use App\Models\AmmunitionMovement;
use App\Models\AmmunitionStock;
use App\Models\Post;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponAmmunitionLine;
use App\Models\WeaponCaliber;
use App\Models\WeaponTransfer;
use App\Support\Installations\InstallationAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AmmunitionStockService
{
    private ?int $transferId = null;

    /**
     * Copia del servicio cuyos movimientos quedan ligados a una transferencia.
     */
    public function forTransfer(?WeaponTransfer $transfer): static
    {
        $clone = clone $this;
        $clone->transferId = $transfer?->id;

        return $clone;
    }

    /**
     * Revierte hacia el arma lo que se había devuelto al armerillo al solicitar una transferencia.
     */
    public function restoreToWeapon(Post $post, int $brandId, int $caliberId, ?string $lot, int $quantity, User $actor, ?Weapon $weapon): void
    {
        if ($quantity < 1) {
            return;
        }

        $this->change($post, $brandId, $caliberId, $lot, $quantity, 'out', 'reversion', $actor, null, $weapon);
    }

    public function receive(Post $post, int $brandId, int $caliberId, ?string $lot, int $quantity, User $actor): void
    {
        $this->change($post, $brandId, $caliberId, $lot, $quantity, 'in', 'alta', $actor, null, null);
    }

    public function writeOff(Post $post, AmmunitionStock $stock, int $quantity, string $observation, User $actor): void
    {
        if ($quantity > $stock->quantity) {
            throw ValidationException::withMessages([
                'quantity' => __('No puede dar de baja más de la cantidad disponible.'),
            ]);
        }

        $this->change(
            $post,
            $stock->brand_id,
            $stock->caliber_id,
            $stock->lot,
            $quantity,
            'out',
            'baja',
            $actor,
            $observation,
            null,
        );
    }

    /**
     * @param  list<array{stock_id: int, quantity: int}>  $lines
     */
    public function assignToWeapon(Weapon $weapon, array $lines, User $actor): int
    {
        $this->releaseToOrigin($weapon, $actor);

        if ($lines === []) {
            $this->syncAmmoCount($weapon, null);

            return 0;
        }

        $added = $this->addToWeapon($weapon, $lines, $actor);
        $this->syncActiveAmmoCount($weapon);

        return $added;
    }

    /**
     * Suma munición al arma sin devolver lo que ya lleva.
     *
     * @param  list<array{stock_id: int, quantity: int}>  $lines
     */
    public function addToWeapon(Weapon $weapon, array $lines, User $actor): int
    {
        if ($lines === []) {
            return 0;
        }

        $total = 0;

        DB::transaction(function () use ($weapon, $lines, $actor, &$total) {
            foreach ($lines as $line) {
                $stock = AmmunitionStock::query()->with(['brand', 'caliber', 'post'])->lockForUpdate()->findOrFail($line['stock_id']);
                $quantity = (int) $line['quantity'];

                if (! $this->caliberMatches($weapon, $stock->caliber?->name)) {
                    throw ValidationException::withMessages([
                        'ammo' => __('Esta arma no puede usar esta munición'),
                    ]);
                }

                if ($quantity < 1 || $quantity > $stock->quantity) {
                    throw ValidationException::withMessages([
                        'ammo' => __('La cantidad supera la munición disponible.'),
                    ]);
                }

                $stock->decrement('quantity', $quantity);
                $total += $quantity;

                $existing = WeaponAmmunitionLine::query()
                    ->where('weapon_id', $weapon->id)
                    ->where('is_active', true)
                    ->where('post_id', $stock->post_id)
                    ->where('brand_id', $stock->brand_id)
                    ->where('caliber_id', $stock->caliber_id)
                    ->where('lot', $stock->lot)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $existing->increment('quantity', $quantity);
                } else {
                    WeaponAmmunitionLine::query()->create([
                        'weapon_id' => $weapon->id,
                        'post_id' => $stock->post_id,
                        'brand_id' => $stock->brand_id,
                        'caliber_id' => $stock->caliber_id,
                        'lot' => $stock->lot,
                        'quantity' => $quantity,
                        'is_active' => true,
                        'user_id' => $actor->id,
                    ]);
                }

                $this->movement($stock->post, $stock->brand_id, $stock->caliber_id, $stock->lot, $quantity, 'out', 'asignacion', $actor, null, $weapon);
            }
        });

        $this->syncActiveAmmoCount($weapon);

        return $total;
    }

    public function returnLineFromWeapon(WeaponAmmunitionLine $line, int $quantity, User $actor, ?Post $destination = null): void
    {
        DB::transaction(function () use ($line, $quantity, $actor, $destination) {
            $line = WeaponAmmunitionLine::query()->whereKey($line->id)->lockForUpdate()->firstOrFail();
            if (! $line->is_active) {
                throw ValidationException::withMessages([
                    'ammo' => __('Esa munición ya no está asignada al arma.'),
                ]);
            }
            if ($quantity < 1 || $quantity > $line->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('La cantidad a devolver supera la asignada.'),
                ]);
            }

            $line->loadMissing('post');
            $target = $destination ?? $line->post;
            if (! $target) {
                throw ValidationException::withMessages([
                    'destination_post_id' => __('Seleccione el armerillo de destino.'),
                ]);
            }

            $this->change(
                $target,
                (int) $line->brand_id,
                (int) $line->caliber_id,
                $line->lot,
                $quantity,
                'in',
                'regreso',
                $actor,
                null,
                $line->weapon,
            );

            if ($quantity === (int) $line->quantity) {
                $line->update(['is_active' => false, 'quantity' => 0]);
            } else {
                $line->decrement('quantity', $quantity);
            }
        });

        $this->syncActiveAmmoCount($line->weapon()->firstOrFail());
    }

    public function writeOffLineFromWeapon(WeaponAmmunitionLine $line, int $quantity, string $observation, User $actor): void
    {
        $observation = trim($observation);
        if ($observation === '') {
            throw ValidationException::withMessages([
                'observation' => __('Indique el motivo de la baja.'),
            ]);
        }

        DB::transaction(function () use ($line, $quantity, $observation, $actor) {
            $line = WeaponAmmunitionLine::query()->whereKey($line->id)->lockForUpdate()->firstOrFail();
            if (! $line->is_active) {
                throw ValidationException::withMessages([
                    'ammo' => __('Esa munición ya no está asignada al arma.'),
                ]);
            }
            if ($quantity < 1 || $quantity > $line->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('No puede dar de baja más de la cantidad asignada.'),
                ]);
            }

            $line->loadMissing(['post', 'weapon']);
            $this->movement(
                $line->post,
                (int) $line->brand_id,
                (int) $line->caliber_id,
                (string) $line->lot,
                $quantity,
                'out',
                'baja',
                $actor,
                $observation,
                $line->weapon,
            );

            if ($quantity === (int) $line->quantity) {
                $line->update(['is_active' => false, 'quantity' => 0]);
            } else {
                $line->decrement('quantity', $quantity);
            }
        });

        $this->syncActiveAmmoCount($line->weapon()->firstOrFail());
    }

    /**
     * @param  list<array{stock_id: int, quantity: int}>  $newLines
     */
    public function swapLineLot(
        WeaponAmmunitionLine $line,
        string $oldDisposition,
        int $oldQuantity,
        array $newLines,
        ?string $observation,
        User $actor,
        ?Post $oldDestination = null,
    ): void {
        if (! in_array($oldDisposition, ['return', 'write_off'], true)) {
            throw ValidationException::withMessages([
                'disposition' => __('Elija si el lote anterior se devuelve o se da de baja.'),
            ]);
        }

        DB::transaction(function () use ($line, $oldDisposition, $oldQuantity, $newLines, $observation, $actor, $oldDestination) {
            $weapon = $line->weapon()->firstOrFail();
            if ($oldDisposition === 'return') {
                $this->returnLineFromWeapon($line, $oldQuantity, $actor, $oldDestination);
            } else {
                $this->writeOffLineFromWeapon($line, $oldQuantity, (string) $observation, $actor);
            }
            $this->addToWeapon($weapon, $newLines, $actor);
        });
    }

    /**
     * Alta en armerillo y asignación inmediata al arma (entra a inventario y sale al arma).
     */
    public function receiveOntoWeapon(
        Weapon $weapon,
        Post $destination,
        int $brandId,
        int $caliberId,
        ?string $lot,
        int $quantity,
        User $actor,
    ): int {
        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => __('Indique la cantidad a ingresar.'),
            ]);
        }

        $total = 0;

        DB::transaction(function () use ($weapon, $destination, $brandId, $caliberId, $lot, $quantity, $actor, &$total) {
            $this->receive($destination, $brandId, $caliberId, $lot, $quantity, $actor);
            $stock = AmmunitionStock::query()
                ->where('post_id', $destination->id)
                ->where('brand_id', $brandId)
                ->where('caliber_id', $caliberId)
                ->where('lot', (string) ($lot ?? ''))
                ->lockForUpdate()
                ->firstOrFail();
            $total = $this->addToWeapon($weapon, [[
                'stock_id' => $stock->id,
                'quantity' => $quantity,
            ]], $actor);
        });

        return $total;
    }

    public function disposeAllFromWeapon(Weapon $weapon, string $disposition, ?string $observation, User $actor, ?Post $destination = null): void
    {
        if (! in_array($disposition, ['return', 'write_off'], true)) {
            throw ValidationException::withMessages([
                'material_disposition' => __('Elija si la munición vuelve al armerillo o se da de baja.'),
            ]);
        }

        $lines = $weapon->ammunitionLines()->where('is_active', true)->get();
        if ($disposition === 'return') {
            if ($destination) {
                $this->transferTo($weapon, $destination, $actor);
            } else {
                $this->releaseToOrigin($weapon, $actor);
                $this->syncAmmoCount($weapon, null);
            }

            return;
        }

        foreach ($lines as $line) {
            $this->writeOffLineFromWeapon($line, (int) $line->quantity, (string) $observation, $actor);
        }
    }

    public function transferTo(Weapon $weapon, Post $destination, User $actor): void
    {
        $lines = $weapon->ammunitionLines()->where('is_active', true)->get();

        DB::transaction(function () use ($lines, $destination, $weapon, $actor) {
            foreach ($lines as $line) {
                $this->change(
                    $destination,
                    $line->brand_id,
                    $line->caliber_id,
                    $line->lot,
                    $line->quantity,
                    'in',
                    'regreso',
                    $actor,
                    null,
                    $weapon,
                );
                $line->update(['is_active' => false]);
            }
        });

        $this->syncAmmoCount($weapon, null);
    }

    public function releaseToOrigin(Weapon $weapon, User $actor): void
    {
        $lines = $weapon->ammunitionLines()->where('is_active', true)->with('post')->get();

        DB::transaction(function () use ($lines, $weapon, $actor) {
            foreach ($lines as $line) {
                $this->change(
                    $line->post,
                    $line->brand_id,
                    $line->caliber_id,
                    $line->lot,
                    $line->quantity,
                    'in',
                    'regreso',
                    $actor,
                    null,
                    $weapon,
                );
                $line->update(['is_active' => false]);
            }
        });
    }

    public function returnToPost(Post $post, int $brandId, int $caliberId, ?string $lot, int $quantity, User $actor, ?Weapon $weapon): void
    {
        if ($quantity < 1) {
            return;
        }

        $this->change($post, $brandId, $caliberId, $lot, $quantity, 'in', 'regreso', $actor, null, $weapon);
    }

    public function takeFromPost(Post $post, int $brandId, int $caliberId, ?string $lot, int $quantity, User $actor, ?Weapon $weapon): void
    {
        if ($quantity < 1) {
            return;
        }

        $this->change($post, $brandId, $caliberId, $lot, $quantity, 'out', 'transferencia', $actor, null, $weapon);
    }

    public function deliverToPost(Post $post, int $brandId, int $caliberId, ?string $lot, int $quantity, User $actor, ?Weapon $weapon): void
    {
        if ($quantity < 1) {
            return;
        }

        $this->change($post, $brandId, $caliberId, $lot, $quantity, 'in', 'transferencia', $actor, null, $weapon);
    }

    public function syncActiveAmmoCount(Weapon $weapon): void
    {
        $sum = (int) $weapon->ammunitionLines()->where('is_active', true)->sum('quantity');
        $this->syncAmmoCount($weapon, $sum > 0 ? $sum : null);
    }

    public function summary(Weapon $weapon): ?string
    {
        $lines = $weapon->ammunitionLines()->where('is_active', true)->with(['brand', 'caliber'])->get();

        if ($lines->isEmpty()) {
            return null;
        }

        return $lines->map(function (WeaponAmmunitionLine $line): string {
            $lot = $line->lot !== '' ? ' '.$line->lot : '';

            return $line->quantity.' '.$line->brand?->name.' '.$line->caliber?->name.$lot;
        })->implode(', ');
    }

    public function caliberMatches(Weapon $weapon, ?string $caliberName): bool
    {
        $weaponKey = WeaponCaliber::catalogKey((string) $weapon->caliber);
        $stockKey = WeaponCaliber::catalogKey((string) $caliberName);

        return $weaponKey !== '' && $weaponKey === $stockKey;
    }

    private function change(
        Post $post,
        int $brandId,
        int $caliberId,
        ?string $lot,
        int $quantity,
        string $direction,
        string $reason,
        User $actor,
        ?string $observation,
        ?Weapon $weapon,
    ): void {
        $lot = trim((string) $lot);

        DB::transaction(function () use ($post, $brandId, $caliberId, $lot, $quantity, $direction, $reason, $actor, $observation, $weapon) {
            $stock = AmmunitionStock::query()->firstOrCreate(
                [
                    'post_id' => $post->id,
                    'brand_id' => $brandId,
                    'caliber_id' => $caliberId,
                    'lot' => $lot,
                ],
                ['quantity' => 0],
            );

            $stock = AmmunitionStock::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail();

            if ($direction === 'out' && $quantity > $stock->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('No puede dar de baja más de la cantidad disponible.'),
                ]);
            }

            $stock->quantity = $direction === 'in'
                ? $stock->quantity + $quantity
                : $stock->quantity - $quantity;
            $stock->save();

            $this->movement($post, $brandId, $caliberId, $lot, $quantity, $direction, $reason, $actor, $observation, $weapon);
        });
    }

    private function movement(
        Post $post,
        int $brandId,
        int $caliberId,
        string $lot,
        int $quantity,
        string $direction,
        string $reason,
        User $actor,
        ?string $observation,
        ?Weapon $weapon,
    ): void {
        AmmunitionMovement::query()->create([
            'post_id' => $post->id,
            'direction' => $direction,
            'reason' => $reason,
            'brand_id' => $brandId,
            'caliber_id' => $caliberId,
            'lot' => $lot,
            'quantity' => $quantity,
            'observation' => $observation,
            'weapon_id' => $weapon?->id,
            'weapon_transfer_id' => $this->transferId,
            'user_id' => $actor->id,
        ]);

        $post->loadMissing('installation');
        if ($post->installation) {
            $verb = $direction === 'in' ? __('Entró munición') : __('Salió munición');
            InstallationAudit::movement($actor->id, $post->installation, $verb.' '.__('en :safe: :qty.', [
                'safe' => $post->name,
                'qty' => $quantity,
            ]));
        }
    }

    private function syncAmmoCount(Weapon $weapon, ?int $count): void
    {
        $weapon->activePostAssignment()->update(['ammo_count' => $count]);
        $weapon->activeWorkerAssignment()->update(['ammo_count' => $count]);
    }
}
