<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Post;
use App\Models\Supplier;
use App\Models\SupplierMovement;
use App\Models\User;
use App\Models\Weapon;
use App\Support\PostCustodyRole;
use Illuminate\Validation\ValidationException;

class SupplierService
{
    public function __construct(private readonly AmmunitionStockService $ammunition)
    {
    }

    public function place(Supplier $supplier, Client $client, User $responsible): Post
    {
        if (! filled($supplier->latitude) || ! filled($supplier->longitude)) {
            throw ValidationException::withMessages([
                'supplier' => __('El proveedor no tiene ubicación en el mapa.'),
            ]);
        }

        $post = Post::query()->firstOrNew([
            'supplier_id' => $supplier->id,
            'client_id' => $client->id,
            'custody_role' => PostCustodyRole::ARMERO,
        ]);

        $post->fill([
            'owner_responsible_user_id' => $responsible->id,
            'name' => $supplier->name,
            'address' => $supplier->address,
            'city' => $supplier->city,
            'department' => $supplier->department,
            'latitude' => $supplier->latitude,
            'longitude' => $supplier->longitude,
            'archived_at' => null,
        ]);
        $post->save();

        return $post->fresh();
    }

    public function record(Supplier $supplier, User $actor, string $direction, string $description, ?Weapon $weapon = null, ?int $providerCount = null): void
    {
        SupplierMovement::query()->create([
            'supplier_id' => $supplier->id,
            'direction' => $direction,
            'weapon_id' => $weapon?->id,
            'description' => $description,
            'ammunition_summary' => $weapon ? $this->ammunition->summary($weapon) : null,
            'provider_count' => $providerCount,
            'user_id' => $actor->id,
        ]);
    }
}
