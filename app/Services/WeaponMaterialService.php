<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Post;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponAmmunitionLine;
use App\Models\WeaponProviderLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Operaciones de munición y proveedores sobre un arma, con trazabilidad en auditoría.
 */
final class WeaponMaterialService
{
    public function __construct(
        private readonly AmmunitionStockService $ammunition,
        private readonly ProviderStockService $providers,
    ) {}

    /**
     * @param  list<array{stock_id: int, quantity: int}>  $lines
     */
    public function addAmmo(Weapon $weapon, array $lines, User $actor): int
    {
        $added = $this->ammunition->addToWeapon($weapon, $lines, $actor);
        $this->log($actor, $weapon, 'ammo_added_to_weapon', null, [
            'summary' => __('Se agregaron :qty cartuchos al arma.', ['qty' => $added]),
            'quantity' => $added,
        ]);

        return $added;
    }

    public function returnAmmo(WeaponAmmunitionLine $line, int $quantity, User $actor, ?Post $destination = null): void
    {
        $weapon = $line->weapon;
        $before = $this->ammoSnapshot($line);
        $this->ammunition->returnLineFromWeapon($line, $quantity, $actor, $destination);
        $this->log($actor, $weapon, 'ammo_returned_from_weapon', $before, [
            'summary' => __('Se devolvieron :qty cartuchos al armerillo.', ['qty' => $quantity]),
            'quantity' => $quantity,
            'lot' => $before['lot'],
            'brand' => $before['brand'],
            'caliber' => $before['caliber'],
            'destination' => $destination?->name ?? $before['origin'],
        ]);
    }

    public function writeOffAmmo(WeaponAmmunitionLine $line, int $quantity, string $observation, User $actor): void
    {
        $weapon = $line->weapon;
        $before = $this->ammoSnapshot($line);
        $this->ammunition->writeOffLineFromWeapon($line, $quantity, $observation, $actor);
        $this->log($actor, $weapon, 'ammo_written_off_from_weapon', $before, [
            'summary' => __('Se dieron de baja :qty cartuchos (:lot).', [
                'qty' => $quantity,
                'lot' => $before['lot'] !== '' ? $before['lot'] : __('sin lote'),
            ]),
            'quantity' => $quantity,
            'observation' => $observation,
            'lot' => $before['lot'],
            'brand' => $before['brand'],
            'caliber' => $before['caliber'],
        ]);
    }

    /**
     * @param  list<array{stock_id: int, quantity: int}>  $newLines
     */
    public function swapAmmoLot(
        WeaponAmmunitionLine $line,
        string $oldDisposition,
        int $oldQuantity,
        array $newLines,
        ?string $observation,
        User $actor,
        ?Post $oldDestination = null,
    ): void {
        $weapon = $line->weapon;
        $before = $this->ammoSnapshot($line);
        $this->ammunition->swapLineLot($line, $oldDisposition, $oldQuantity, $newLines, $observation, $actor, $oldDestination);
        $this->log($actor, $weapon, 'ammo_lot_changed', $before, [
            'summary' => __('Se cambió el lote de munición del arma.'),
            'old_disposition' => $oldDisposition === 'return' ? __('devuelto') : __('dado de baja'),
            'old_quantity' => $oldQuantity,
            'old_lot' => $before['lot'],
            'observation' => $observation,
            'destination' => $oldDestination?->name,
        ]);
    }

    /**
     * @param  list<array{stock_id: int, quantity: int}>  $lines
     */
    public function addProviders(Weapon $weapon, array $lines, User $actor): int
    {
        $added = $this->providers->addToWeapon($weapon, $lines, $actor);
        $this->log($actor, $weapon, 'provider_added_to_weapon', null, [
            'summary' => __('Se agregaron :qty proveedores al arma.', ['qty' => $added]),
            'quantity' => $added,
        ]);

        return $added;
    }

    public function returnProvider(WeaponProviderLine $line, int $quantity, User $actor, ?Post $destination = null): void
    {
        $weapon = $line->weapon;
        $before = $this->providerSnapshot($line);
        $this->providers->returnLineFromWeapon($line, $quantity, $actor, $destination);
        $this->log($actor, $weapon, 'provider_returned_from_weapon', $before, [
            'summary' => __('Se devolvieron :qty proveedores al armerillo.', ['qty' => $quantity]),
            'quantity' => $quantity,
            'brand' => $before['brand'],
            'weapon_type' => $before['weapon_type'],
            'destination' => $destination?->name ?? $before['origin'],
        ]);
    }

    public function writeOffProvider(WeaponProviderLine $line, int $quantity, string $observation, User $actor): void
    {
        $weapon = $line->weapon;
        $before = $this->providerSnapshot($line);
        $this->providers->writeOffLineFromWeapon($line, $quantity, $observation, $actor);
        $this->log($actor, $weapon, 'provider_written_off_from_weapon', $before, [
            'summary' => __('Se dieron de baja :qty proveedores.', ['qty' => $quantity]),
            'quantity' => $quantity,
            'observation' => $observation,
            'brand' => $before['brand'],
            'weapon_type' => $before['weapon_type'],
        ]);
    }

    /**
     * @param  list<array{id: int, quantity: int}>  $ammoLines
     * @param  list<array{id: int, quantity: int}>  $providerLines
     */
    public function batchReturn(
        Weapon $weapon,
        array $ammoLines,
        array $providerLines,
        Post $destination,
        User $actor,
    ): void {
        if ($ammoLines === [] && $providerLines === []) {
            throw ValidationException::withMessages([
                'lines' => __('Seleccione al menos una fila para devolver.'),
            ]);
        }

        $before = [
            'ammo' => (int) $weapon->ammunitionLines()->where('is_active', true)->sum('quantity'),
            'providers' => (int) $weapon->providerLines()->where('is_active', true)->sum('quantity'),
            'destination' => $destination->name,
        ];

        DB::transaction(function () use ($weapon, $ammoLines, $providerLines, $destination, $actor) {
            foreach ($ammoLines as $row) {
                $line = $this->resolveAmmoLine($weapon, (int) $row['id']);
                $this->ammunition->returnLineFromWeapon($line, (int) $row['quantity'], $actor, $destination);
            }
            foreach ($providerLines as $row) {
                $line = $this->resolveProviderLine($weapon, (int) $row['id']);
                $this->providers->returnLineFromWeapon($line, (int) $row['quantity'], $actor, $destination);
            }
        });

        $this->log($actor, $weapon, 'weapon_material_returned', $before, [
            'summary' => __('Material devuelto a :safe.', ['safe' => $destination->name]),
            'destination' => $destination->name,
            'ammo_rows' => count($ammoLines),
            'provider_rows' => count($providerLines),
        ]);
    }

    /**
     * @param  list<array{id: int, quantity: int}>  $ammoLines
     * @param  list<array{id: int, quantity: int}>  $providerLines
     */
    public function batchWriteOff(
        Weapon $weapon,
        array $ammoLines,
        array $providerLines,
        string $observation,
        User $actor,
    ): void {
        if ($ammoLines === [] && $providerLines === []) {
            throw ValidationException::withMessages([
                'lines' => __('Seleccione al menos una fila para dar de baja.'),
            ]);
        }

        $observation = trim($observation);
        if ($observation === '') {
            throw ValidationException::withMessages([
                'observation' => __('Indique el motivo de la baja.'),
            ]);
        }

        $before = [
            'ammo' => (int) $weapon->ammunitionLines()->where('is_active', true)->sum('quantity'),
            'providers' => (int) $weapon->providerLines()->where('is_active', true)->sum('quantity'),
        ];

        DB::transaction(function () use ($weapon, $ammoLines, $providerLines, $observation, $actor) {
            foreach ($ammoLines as $row) {
                $line = $this->resolveAmmoLine($weapon, (int) $row['id']);
                $this->ammunition->writeOffLineFromWeapon($line, (int) $row['quantity'], $observation, $actor);
            }
            foreach ($providerLines as $row) {
                $line = $this->resolveProviderLine($weapon, (int) $row['id']);
                $this->providers->writeOffLineFromWeapon($line, (int) $row['quantity'], $observation, $actor);
            }
        });

        $this->log($actor, $weapon, 'weapon_material_written_off', $before, [
            'summary' => __('Se dio de baja material del arma.'),
            'observation' => $observation,
            'ammo_rows' => count($ammoLines),
            'provider_rows' => count($providerLines),
        ]);
    }

    /**
     * @param  list<array{id: int, quantity: int}>  $ammoLines
     * @param  list<array{stock_id: int, quantity: int}>  $stockLines
     * @param  array{brand_id?: int, caliber_id?: int, lot?: string|null, quantity?: int, post_id?: int}|null  $receive
     */
    public function batchSwapAmmo(
        Weapon $weapon,
        array $ammoLines,
        string $oldDisposition,
        ?Post $oldDestination,
        string $newSource,
        array $stockLines,
        ?array $receive,
        ?string $observation,
        User $actor,
    ): void {
        if ($ammoLines === []) {
            throw ValidationException::withMessages([
                'ammo_lines' => __('Seleccione al menos un lote de munición a reemplazar.'),
            ]);
        }

        if (! in_array($oldDisposition, ['return', 'write_off'], true)) {
            throw ValidationException::withMessages([
                'old_disposition' => __('Elija si el lote anterior se devuelve o se da de baja.'),
            ]);
        }

        if ($oldDisposition === 'return' && $oldDestination === null) {
            throw ValidationException::withMessages([
                'old_destination_post_id' => __('Seleccione el armerillo donde se devolverá el lote anterior.'),
            ]);
        }

        if ($oldDisposition === 'write_off' && trim((string) $observation) === '') {
            throw ValidationException::withMessages([
                'observation' => __('Indique el motivo de la baja del lote anterior.'),
            ]);
        }

        if (! in_array($newSource, ['from_stock', 'receive'], true)) {
            throw ValidationException::withMessages([
                'new_source' => __('Elija si el material nuevo se descuenta de un armerillo o entra a inventario.'),
            ]);
        }

        if ($newSource === 'from_stock' && $stockLines === []) {
            throw ValidationException::withMessages([
                'lines' => __('Seleccione la munición nueva desde un armerillo.'),
            ]);
        }

        if ($newSource === 'receive') {
            $qty = (int) ($receive['quantity'] ?? 0);
            if ($qty < 1 || empty($receive['brand_id']) || empty($receive['caliber_id']) || empty($receive['post_id'])) {
                throw ValidationException::withMessages([
                    'receive' => __('Complete marca, calibre, cantidad y armerillo para el ingreso.'),
                ]);
            }
        }

        $before = [
            'ammo' => (int) $weapon->ammunitionLines()->where('is_active', true)->sum('quantity'),
            'old_disposition' => $oldDisposition,
            'new_source' => $newSource,
        ];

        DB::transaction(function () use (
            $weapon,
            $ammoLines,
            $oldDisposition,
            $oldDestination,
            $newSource,
            $stockLines,
            $receive,
            $observation,
            $actor,
        ) {
            foreach ($ammoLines as $row) {
                $line = $this->resolveAmmoLine($weapon, (int) $row['id']);
                if ($oldDisposition === 'return') {
                    $this->ammunition->returnLineFromWeapon($line, (int) $row['quantity'], $actor, $oldDestination);
                } else {
                    $this->ammunition->writeOffLineFromWeapon($line, (int) $row['quantity'], (string) $observation, $actor);
                }
            }

            if ($newSource === 'from_stock') {
                $this->ammunition->addToWeapon($weapon, $stockLines, $actor);
            } else {
                $post = Post::query()->findOrFail((int) $receive['post_id']);
                $this->ammunition->receiveOntoWeapon(
                    $weapon,
                    $post,
                    (int) $receive['brand_id'],
                    (int) $receive['caliber_id'],
                    isset($receive['lot']) ? (string) $receive['lot'] : null,
                    (int) $receive['quantity'],
                    $actor,
                );
            }
        });

        $this->log($actor, $weapon, 'ammo_lot_changed', $before, [
            'summary' => __('Se cambió el lote de munición del arma.'),
            'old_disposition' => $oldDisposition === 'return' ? __('devuelto') : __('dado de baja'),
            'new_source' => $newSource === 'from_stock' ? __('descontado de armerillo') : __('ingreso a inventario'),
            'destination' => $oldDestination?->name,
            'observation' => $observation,
            'ammo_rows' => count($ammoLines),
        ]);
    }

    public function disposeAll(
        Weapon $weapon,
        string $disposition,
        ?string $observation,
        User $actor,
        ?Post $destination = null,
    ): void {
        if (! in_array($disposition, ['return', 'write_off'], true)) {
            throw ValidationException::withMessages([
                'material_disposition' => __('Elija si el material vuelve al armerillo o se da de baja.'),
            ]);
        }

        if ($disposition === 'write_off' && trim((string) $observation) === '') {
            throw ValidationException::withMessages([
                'observation' => __('Indique el motivo de la baja del material.'),
            ]);
        }

        if ($disposition === 'return' && $destination === null) {
            throw ValidationException::withMessages([
                'destination_post_id' => __('Seleccione el armerillo donde se devolverá el material.'),
            ]);
        }

        $before = [
            'ammo' => (int) $weapon->ammunitionLines()->where('is_active', true)->sum('quantity'),
            'providers' => (int) $weapon->providerLines()->where('is_active', true)->sum('quantity'),
            'destination' => $destination?->name,
        ];

        DB::transaction(function () use ($weapon, $disposition, $observation, $actor, $destination) {
            $this->ammunition->disposeAllFromWeapon($weapon, $disposition, $observation, $actor, $destination);
            $this->providers->disposeAllFromWeapon($weapon, $disposition, $observation, $actor, $destination);
        });

        $this->log($actor, $weapon, 'weapon_material_disposed', $before, [
            'summary' => $disposition === 'return'
                ? __('El material del arma se devolvió a :safe.', ['safe' => $destination?->name ?? __('armerillo')])
                : __('Se dio de baja el material del arma.'),
            'disposition' => $disposition,
            'observation' => $observation,
            'destination' => $destination?->name,
            'ammo' => $before['ammo'],
            'providers' => $before['providers'],
        ]);
    }

    public function hasActiveMaterial(Weapon $weapon): bool
    {
        return $weapon->ammunitionLines()->where('is_active', true)->where('quantity', '>', 0)->exists()
            || $weapon->providerLines()->where('is_active', true)->where('quantity', '>', 0)->exists();
    }

    private function resolveAmmoLine(Weapon $weapon, int $lineId): WeaponAmmunitionLine
    {
        $line = WeaponAmmunitionLine::query()
            ->whereKey($lineId)
            ->where('weapon_id', $weapon->id)
            ->where('is_active', true)
            ->first();

        if (! $line) {
            throw ValidationException::withMessages([
                'ammo_lines' => __('Una de las líneas de munición ya no está activa.'),
            ]);
        }

        return $line;
    }

    private function resolveProviderLine(Weapon $weapon, int $lineId): WeaponProviderLine
    {
        $line = WeaponProviderLine::query()
            ->whereKey($lineId)
            ->where('weapon_id', $weapon->id)
            ->where('is_active', true)
            ->first();

        if (! $line) {
            throw ValidationException::withMessages([
                'provider_lines' => __('Una de las líneas de proveedores ya no está activa.'),
            ]);
        }

        return $line;
    }

    /**
     * @return array<string, mixed>
     */
    private function ammoSnapshot(WeaponAmmunitionLine $line): array
    {
        $line->loadMissing(['brand', 'caliber', 'post']);

        return [
            'line_id' => $line->id,
            'quantity' => (int) $line->quantity,
            'lot' => (string) $line->lot,
            'brand' => $line->brand?->name,
            'caliber' => $line->caliber?->name,
            'origin' => $line->post?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function providerSnapshot(WeaponProviderLine $line): array
    {
        $line->loadMissing(['brand', 'originPost']);

        return [
            'line_id' => $line->id,
            'quantity' => (int) $line->quantity,
            'brand' => $line->brand?->name,
            'weapon_type' => (string) $line->weapon_type,
            'origin' => $line->originPost?->name,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private function log(User $actor, Weapon $weapon, string $action, ?array $before, array $after): void
    {
        AuditLog::query()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'auditable_type' => Weapon::class,
            'auditable_id' => $weapon->id,
            'before' => $before,
            'after' => $after,
        ]);
    }
}
