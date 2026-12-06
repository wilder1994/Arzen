<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AmmunitionStock;
use App\Models\Post;
use App\Models\ProviderStock;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponTransfer;
use App\Support\PostCustodyRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ArmerilloArchiveGuard
{
    public function __construct(
        private readonly AmmunitionStockService $ammunition,
        private readonly ProviderStockService $providers,
        private readonly WeaponCustodyService $custody,
    ) {}

    /**
     * @return array{
     *     has_material: bool,
     *     ready: int,
     *     maintenance: int,
     *     ammunition: int,
     *     providers: int,
     *     pending_transfers: int,
     *     ammo_rows: list<array{brand: string, caliber: string, lot: string, quantity: int}>,
     *     destinations: list<array{id: int, name: string, installation: string, client: string}>
     * }
     */
    public function inventory(Post $post, ?User $actor = null): array
    {
        if ($post->custody_role !== PostCustodyRole::ARMERILLO) {
            return [
                'has_material' => false,
                'ready' => 0,
                'maintenance' => 0,
                'ammunition' => 0,
                'providers' => 0,
                'pending_transfers' => 0,
                'ammo_rows' => [],
                'destinations' => [],
            ];
        }

        $assignments = WeaponPostAssignment::query()
            ->where('post_id', $post->id)
            ->where('is_active', true)
            ->with('weapon:id,serial_number')
            ->get();

        $weaponIds = $assignments->pluck('weapon_id');
        $pending = WeaponTransfer::query()
            ->whereIn('weapon_id', $weaponIds)
            ->where('status', WeaponTransfer::STATUS_PENDING)
            ->pluck('weapon_id');

        $movable = $assignments->reject(fn (WeaponPostAssignment $row) => $pending->contains($row->weapon_id));
        $ready = $movable->where('for_maintenance', false)->count();
        $maintenance = $movable->where('for_maintenance', true)->count();

        $stocks = AmmunitionStock::query()
            ->where('post_id', $post->id)
            ->where('quantity', '>', 0)
            ->with(['brand:id,name', 'caliber:id,name'])
            ->get();

        $ammunition = (int) $stocks->sum('quantity');
        $providers = (int) ProviderStock::query()->where('post_id', $post->id)->sum('quantity');

        $destinations = [];
        if ($actor) {
            $destinations = $this->custody->visibleArmerillosQuery($actor)
                ->where('id', '!=', $post->id)
                ->with(['installation:id,name', 'client:id,name'])
                ->orderBy('name')
                ->get()
                ->map(fn (Post $destination): array => [
                    'id' => $destination->id,
                    'name' => $destination->name,
                    'installation' => $destination->installation?->name ?? '',
                    'client' => $destination->client?->name ?? '',
                ])
                ->values()
                ->all();
        }

        return [
            'has_material' => $ready + $maintenance + $ammunition + $providers > 0,
            'ready' => $ready,
            'maintenance' => $maintenance,
            'ammunition' => $ammunition,
            'providers' => $providers,
            'pending_transfers' => $pending->unique()->count(),
            'ammo_rows' => $stocks->map(fn (AmmunitionStock $stock): array => [
                'brand' => $stock->brand?->name ?? '',
                'caliber' => $stock->caliber?->name ?? '',
                'lot' => (string) $stock->lot,
                'quantity' => (int) $stock->quantity,
            ])->values()->all(),
            'destinations' => $destinations,
        ];
    }

    public function relocate(Post $source, Post $destination, User $actor): void
    {
        if ($source->custody_role !== PostCustodyRole::ARMERILLO || $source->isArchived()) {
            throw ValidationException::withMessages([
                'archive' => __('Solo se puede reubicar material desde un armerillo activo.'),
            ]);
        }

        if ($destination->custody_role !== PostCustodyRole::ARMERILLO || $destination->isArchived()) {
            throw ValidationException::withMessages([
                'destination_post_id' => __('Seleccione un armerillo de destino activo.'),
            ]);
        }

        if ((int) $destination->id === (int) $source->id) {
            throw ValidationException::withMessages([
                'destination_post_id' => __('El armerillo de destino debe ser distinto.'),
            ]);
        }

        if (! $this->custody->isArmerilloVisibleTo($actor, $destination)) {
            throw ValidationException::withMessages([
                'destination_post_id' => __('No tiene acceso a ese armerillo de destino.'),
            ]);
        }

        $inventory = $this->inventory($source, $actor);
        if ($inventory['pending_transfers'] > 0) {
            throw ValidationException::withMessages([
                'archive' => __('Hay armas con transferencia pendiente en este armerillo. Resuélvalas antes de archivar.'),
            ]);
        }

        if (! $inventory['has_material']) {
            return;
        }

        if ($inventory['destinations'] === []) {
            throw ValidationException::withMessages([
                'destination_post_id' => __('No hay otro armerillo activo disponible según su rol. Créelo o use el Armerillo general de Mi empresa.'),
            ]);
        }

        $allowedIds = collect($inventory['destinations'])->pluck('id')->all();
        if (! in_array((int) $destination->id, array_map('intval', $allowedIds), true)) {
            throw ValidationException::withMessages([
                'destination_post_id' => __('Seleccione un armerillo de destino válido.'),
            ]);
        }

        try {
            DB::transaction(function () use ($source, $destination, $actor) {
                $assignments = WeaponPostAssignment::query()
                    ->where('post_id', $source->id)
                    ->where('is_active', true)
                    ->with('weapon')
                    ->lockForUpdate()
                    ->get();

                foreach ($assignments as $assignment) {
                    $weapon = $assignment->weapon;
                    if (! $weapon instanceof Weapon) {
                        continue;
                    }

                    $reason = __('Reubicación por archivo del armerillo :name.', ['name' => $source->name]);
                    $this->custody->relocateForArchive(
                        $weapon,
                        $actor,
                        $destination,
                        (bool) $assignment->for_maintenance,
                        $reason,
                    );
                }

                $stocks = AmmunitionStock::query()
                    ->where('post_id', $source->id)
                    ->where('quantity', '>', 0)
                    ->lockForUpdate()
                    ->get();

                foreach ($stocks as $stock) {
                    $quantity = (int) $stock->quantity;
                    if ($quantity < 1) {
                        continue;
                    }

                    $this->ammunition->takeFromPost(
                        $source,
                        (int) $stock->brand_id,
                        (int) $stock->caliber_id,
                        $stock->lot,
                        $quantity,
                        $actor,
                        null,
                    );
                    $this->ammunition->deliverToPost(
                        $destination,
                        (int) $stock->brand_id,
                        (int) $stock->caliber_id,
                        $stock->lot,
                        $quantity,
                        $actor,
                        null,
                    );
                }

            $providerRows = ProviderStock::query()
                ->where('post_id', $source->id)
                ->where('quantity', '>', 0)
                ->lockForUpdate()
                ->get();

            foreach ($providerRows as $providerRow) {
                $providerQuantity = (int) $providerRow->quantity;
                if ($providerQuantity < 1) {
                    continue;
                }

                $this->providers->take(
                    $source,
                    (int) $providerRow->brand_id,
                    (string) $providerRow->weapon_type,
                    $providerQuantity,
                    $actor,
                );
                $this->providers->receive(
                    $destination,
                    (int) $providerRow->brand_id,
                    (string) $providerRow->weapon_type,
                    $providerQuantity,
                    $actor,
                );
            }
            });
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages([
                'destination_post_id' => $exception->getMessage(),
            ]);
        }
    }
}
