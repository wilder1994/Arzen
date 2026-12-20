<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Post;
use App\Models\ProviderMovement;
use App\Models\ProviderStock;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponProviderLine;
use App\Models\WeaponTransfer;
use App\Support\Installations\InstallationAudit;
use App\Support\PostCustodyRole;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProviderStockService
{
    private ?int $transferId = null;

    private ?string $reasonOverride = null;

    /**
     * Copia del servicio cuyos movimientos quedan ligados a una transferencia.
     */
    public function forTransfer(?WeaponTransfer $transfer, ?string $reason = 'transferencia'): static
    {
        $clone = clone $this;
        $clone->transferId = $transfer?->id;
        $clone->reasonOverride = $transfer ? $reason : null;

        return $clone;
    }

    public function receive(Post $post, int $brandId, string $weaponType, int $quantity, ?User $actor = null, ?string $reason = null, ?Weapon $weapon = null): void
    {
        if ($quantity < 1) {
            return;
        }

        $weaponType = $this->normalizeType($weaponType);
        $this->assertArmerillo($post);
        $this->assertBrandAndType($brandId, $weaponType);

        DB::transaction(function () use ($post, $brandId, $weaponType, $quantity, $actor, $reason, $weapon) {
            $stock = ProviderStock::query()->firstOrCreate(
                [
                    'post_id' => $post->id,
                    'brand_id' => $brandId,
                    'weapon_type' => $weaponType,
                ],
                ['quantity' => 0],
            );
            $stock = ProviderStock::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail();
            $stock->quantity += $quantity;
            $stock->save();

            $this->recordMovement($post, 'in', $reason ?? 'alta', $brandId, $weaponType, $quantity, $actor, $weapon);
            $this->auditMovement($post, 'in', $quantity, $actor);
        });
    }

    public function take(Post $post, int $brandId, string $weaponType, int $quantity, ?User $actor = null): void
    {
        if ($quantity < 1) {
            return;
        }

        $weaponType = $this->normalizeType($weaponType);
        $this->assertArmerillo($post);

        DB::transaction(function () use ($post, $brandId, $weaponType, $quantity, $actor) {
            $stock = ProviderStock::query()
                ->where('post_id', $post->id)
                ->where('brand_id', $brandId)
                ->where('weapon_type', $weaponType)
                ->lockForUpdate()
                ->first();

            if (! $stock || $quantity > $stock->quantity) {
                throw ValidationException::withMessages([
                    'provider_stocks' => __('No hay suficientes proveedores en la caja :name.', [
                        'name' => $post->name,
                    ]),
                ]);
            }

            $stock->quantity -= $quantity;
            $stock->save();

            $this->recordMovement($post, 'out', 'baja', $brandId, $weaponType, $quantity, $actor);
            $this->auditMovement($post, 'out', $quantity, $actor);
        });
    }

    public function quantityOn(Post $post): int
    {
        return (int) ProviderStock::query()->where('post_id', $post->id)->sum('quantity');
    }

    /**
     * Compatibilidad: depósitos/reservas sin marca-tipo (transferencias/legado).
     */
    public function receiveLoose(Post $post, int $quantity, ?User $actor = null): void
    {
        if ($quantity < 1) {
            return;
        }

        $brandId = (int) (DB::table('weapon_brands')->where('is_active', true)->orderBy('id')->value('id')
            ?: DB::table('weapon_brands')->insertGetId([
                'name' => 'Genérico',
                'kind' => 'weapon',
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

        $this->receive($post, $brandId, 'Pistola', $quantity, $actor);
    }

    public function takeLoose(Post $post, int $quantity, ?User $actor = null): void
    {
        if ($quantity < 1) {
            return;
        }

        $this->assertArmerillo($post);

        DB::transaction(function () use ($post, $quantity, $actor) {
            $remaining = $quantity;
            $stocks = ProviderStock::query()
                ->where('post_id', $post->id)
                ->where('quantity', '>', 0)
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            foreach ($stocks as $stock) {
                if ($remaining < 1) {
                    break;
                }
                $take = min($remaining, (int) $stock->quantity);
                $stock->quantity -= $take;
                $stock->save();
                $remaining -= $take;
                $this->recordMovement($post, 'out', 'baja', (int) $stock->brand_id, (string) $stock->weapon_type, $take, $actor);
            }

            if ($remaining > 0) {
                throw ValidationException::withMessages([
                    'provider_stocks' => __('No hay suficientes proveedores en la caja :name.', [
                        'name' => $post->name,
                    ]),
                ]);
            }

            $this->auditMovement($post, 'out', $quantity, $actor);
        });
    }

    /**
     * @return Collection<int, ProviderStock>
     */
    public function stocksOn(Post $post): Collection
    {
        return ProviderStock::query()
            ->where('post_id', $post->id)
            ->where('quantity', '>', 0)
            ->with('brand:id,name')
            ->orderBy('weapon_type')
            ->orderBy('brand_id')
            ->get();
    }

    /**
     * @param  list<array{stock_id: int, quantity: int}>  $lines
     */
    public function assignToWeapon(Weapon $weapon, array $lines, User $actor): int
    {
        $this->releaseToOrigin($weapon, $actor);

        if ($lines === []) {
            $this->syncProviderCount($weapon, null);

            return 0;
        }

        $added = $this->addToWeapon($weapon, $lines, $actor);
        $this->syncProviderCount($weapon, $this->activeQuantity($weapon) ?: null);

        return $added;
    }

    /**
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
                $stock = ProviderStock::query()->with('post')->lockForUpdate()->findOrFail($line['stock_id']);
                $quantity = (int) $line['quantity'];
                $post = $stock->post;

                if (! $post || $post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
                    throw ValidationException::withMessages([
                        'providers' => __('Los proveedores deben salir de un armerillo activo.'),
                    ]);
                }

                if ($quantity < 1 || $quantity > $stock->quantity) {
                    throw ValidationException::withMessages([
                        'providers' => __('La cantidad supera los proveedores disponibles.'),
                    ]);
                }

                $stock->quantity -= $quantity;
                $stock->save();
                $total += $quantity;

                $this->recordMovement($post, 'out', 'asignacion', (int) $stock->brand_id, (string) $stock->weapon_type, $quantity, $actor, $weapon);

                $existing = WeaponProviderLine::query()
                    ->where('weapon_id', $weapon->id)
                    ->where('is_active', true)
                    ->where('brand_id', $stock->brand_id)
                    ->where('weapon_type', $stock->weapon_type)
                    ->where('origin_post_id', $post->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $existing->increment('quantity', $quantity);
                } else {
                    WeaponProviderLine::query()->create([
                        'weapon_id' => $weapon->id,
                        'brand_id' => $stock->brand_id,
                        'weapon_type' => $stock->weapon_type,
                        'origin_post_id' => $post->id,
                        'quantity' => $quantity,
                        'is_active' => true,
                    ]);
                }

                $this->auditMovement($post, 'out', $quantity, $actor);
            }
        });

        $weapon->unsetRelation('activePostAssignment');
        $weapon->unsetRelation('activeWorkerAssignment');
        $active = $this->activeQuantity($weapon);
        $this->syncProviderCount($weapon, $active > 0 ? $active : null);

        return $total;
    }

    public function returnLineFromWeapon(WeaponProviderLine $line, int $quantity, User $actor, ?Post $destination = null): void
    {
        DB::transaction(function () use ($line, $quantity, $actor, $destination) {
            $line = WeaponProviderLine::query()->whereKey($line->id)->lockForUpdate()->firstOrFail();
            if (! $line->is_active) {
                throw ValidationException::withMessages([
                    'providers' => __('Esos proveedores ya no están asignados al arma.'),
                ]);
            }
            if ($quantity < 1 || $quantity > $line->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('La cantidad a devolver supera la asignada.'),
                ]);
            }

            $line->loadMissing('originPost');
            $target = $destination ?? $line->originPost;
            if (! $target) {
                throw ValidationException::withMessages([
                    'destination_post_id' => __('Seleccione el armerillo de destino.'),
                ]);
            }

            $this->receive($target, (int) $line->brand_id, (string) $line->weapon_type, $quantity, $actor, 'regreso', $line->weapon);

            if ($quantity === (int) $line->quantity) {
                $line->update(['is_active' => false, 'quantity' => 0]);
            } else {
                $line->decrement('quantity', $quantity);
            }
        });

        $weapon = $line->weapon()->firstOrFail();
        $weapon->unsetRelation('activePostAssignment');
        $weapon->unsetRelation('activeWorkerAssignment');
        $active = $this->activeQuantity($weapon);
        $this->syncProviderCount($weapon, $active > 0 ? $active : null);
    }

    public function writeOffLineFromWeapon(WeaponProviderLine $line, int $quantity, string $observation, User $actor): void
    {
        $observation = trim($observation);
        if ($observation === '') {
            throw ValidationException::withMessages([
                'observation' => __('Indique el motivo de la baja.'),
            ]);
        }

        DB::transaction(function () use ($line, $quantity, $observation, $actor) {
            $line = WeaponProviderLine::query()->whereKey($line->id)->lockForUpdate()->firstOrFail();
            if (! $line->is_active) {
                throw ValidationException::withMessages([
                    'providers' => __('Esos proveedores ya no están asignados al arma.'),
                ]);
            }
            if ($quantity < 1 || $quantity > $line->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('No puede dar de baja más de la cantidad asignada.'),
                ]);
            }

            $line->loadMissing(['originPost', 'weapon']);
            if ($line->originPost) {
                $this->recordMovement(
                    $line->originPost,
                    'out',
                    'baja',
                    (int) $line->brand_id,
                    (string) $line->weapon_type,
                    $quantity,
                    $actor,
                    $line->weapon,
                );
                $this->auditMovement($line->originPost, 'out', $quantity, $actor);
            }

            if ($quantity === (int) $line->quantity) {
                $line->update(['is_active' => false, 'quantity' => 0]);
            } else {
                $line->decrement('quantity', $quantity);
            }
        });

        $weapon = $line->weapon()->firstOrFail();
        $weapon->unsetRelation('activePostAssignment');
        $weapon->unsetRelation('activeWorkerAssignment');
        $active = $this->activeQuantity($weapon);
        $this->syncProviderCount($weapon, $active > 0 ? $active : null);
    }

    public function disposeAllFromWeapon(Weapon $weapon, string $disposition, ?string $observation, User $actor, ?Post $destination = null): void
    {
        if (! in_array($disposition, ['return', 'write_off'], true)) {
            throw ValidationException::withMessages([
                'material_disposition' => __('Elija si los proveedores vuelven al armerillo o se dan de baja.'),
            ]);
        }

        if ($disposition === 'return') {
            if ($destination) {
                $this->transferTo($weapon, $destination, $actor);
            } else {
                $this->releaseToOrigin($weapon, $actor);
            }

            return;
        }

        $lines = WeaponProviderLine::query()
            ->where('weapon_id', $weapon->id)
            ->where('is_active', true)
            ->get();

        foreach ($lines as $line) {
            $this->writeOffLineFromWeapon($line, (int) $line->quantity, (string) $observation, $actor);
        }
    }

    public function transferTo(Weapon $weapon, Post $destination, ?User $actor = null): void
    {
        $lines = WeaponProviderLine::query()
            ->where('weapon_id', $weapon->id)
            ->where('is_active', true)
            ->get();

        if ($lines->isEmpty()) {
            $count = (int) ($weapon->activePostAssignment?->provider_count
                ?? $weapon->activeWorkerAssignment?->provider_count
                ?? 0);
            if ($count > 0) {
                $this->receiveLoose($destination, $count, $actor);
                $this->clearAssignmentProviderCount($weapon);
            }

            return;
        }

        DB::transaction(function () use ($lines, $destination, $weapon, $actor) {
            foreach ($lines as $line) {
                $this->receive($destination, (int) $line->brand_id, (string) $line->weapon_type, (int) $line->quantity, $actor, 'regreso', $weapon);
                $line->update(['is_active' => false]);
            }
            $this->syncProviderCount($weapon, null);
        });
    }

    public function releaseToOrigin(Weapon $weapon, ?User $actor = null): void
    {
        $lines = WeaponProviderLine::query()
            ->where('weapon_id', $weapon->id)
            ->where('is_active', true)
            ->with('originPost')
            ->get();

        DB::transaction(function () use ($lines, $weapon, $actor) {
            foreach ($lines as $line) {
                if ($line->originPost) {
                    $this->receive($line->originPost, (int) $line->brand_id, (string) $line->weapon_type, (int) $line->quantity, $actor, 'regreso', $weapon);
                }
                $line->update(['is_active' => false]);
            }
            $this->syncProviderCount($weapon, null);
        });
    }

    public function activeQuantity(Weapon $weapon): int
    {
        return (int) WeaponProviderLine::query()
            ->where('weapon_id', $weapon->id)
            ->where('is_active', true)
            ->sum('quantity');
    }

    private function recordMovement(Post $post, string $direction, string $reason, ?int $brandId, ?string $weaponType, int $quantity, ?User $actor, ?Weapon $weapon = null): void
    {
        if ($quantity < 1) {
            return;
        }

        ProviderMovement::query()->create([
            'post_id' => $post->id,
            'direction' => $direction,
            'reason' => $this->reasonOverride ?? $reason,
            'brand_id' => $brandId,
            'weapon_type' => $weaponType,
            'quantity' => $quantity,
            'weapon_id' => $weapon?->id,
            'weapon_transfer_id' => $this->transferId,
            'user_id' => $actor?->id,
        ]);
    }

    private function auditMovement(Post $post, string $direction, int $quantity, ?User $actor): void
    {
        if (! $actor || $quantity < 1) {
            return;
        }

        $post->loadMissing('installation');
        if (! $post->installation) {
            return;
        }

        $verb = $direction === 'in' ? __('Entró proveedores') : __('Salió proveedores');
        InstallationAudit::movement($actor->id, $post->installation, $verb.' '.__('en :safe: :qty.', [
            'safe' => $post->name,
            'qty' => $quantity,
        ]));
    }

    private function syncProviderCount(Weapon $weapon, ?int $total): void
    {
        $weapon->activePostAssignment?->update(['provider_count' => $total]);
        $weapon->activeWorkerAssignment?->update(['provider_count' => $total]);
    }

    private function clearAssignmentProviderCount(Weapon $weapon): void
    {
        if ($weapon->activePostAssignment && (int) ($weapon->activePostAssignment->provider_count ?? 0) > 0) {
            $weapon->activePostAssignment->update(['provider_count' => 0]);
        }
        if ($weapon->activeWorkerAssignment && (int) ($weapon->activeWorkerAssignment->provider_count ?? 0) > 0) {
            $weapon->activeWorkerAssignment->update(['provider_count' => 0]);
        }
    }

    private function normalizeType(string $weaponType): string
    {
        return trim($weaponType);
    }

    private function assertBrandAndType(int $brandId, string $weaponType): void
    {
        if ($weaponType === '') {
            throw ValidationException::withMessages([
                'weapon_type' => __('Seleccione el tipo de arma del proveedor.'),
            ]);
        }

        $exists = DB::table('weapon_brands')->where('id', $brandId)->where('is_active', true)->exists();
        if (! $exists) {
            throw ValidationException::withMessages([
                'brand_id' => __('Seleccione una marca del catálogo.'),
            ]);
        }
    }

    private function assertArmerillo(Post $post): void
    {
        if ($post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
            throw ValidationException::withMessages([
                'provider_stocks' => __('Los proveedores de caja solo viven en un armerillo activo.'),
            ]);
        }
    }
}
