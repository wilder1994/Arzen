<?php

namespace Tests\Feature;

use App\Models\AmmunitionStock;
use App\Models\Client;
use App\Models\Installation;
use App\Models\Post;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponBrand;
use App\Models\WeaponCaliber;
use App\Models\WeaponClientAssignment;
use App\Models\WeaponPostAssignment;
use App\Services\AmmunitionStockService;
use App\Support\PostCustodyRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AmmunitionAndSupplierTest extends TestCase
{
    use RefreshDatabase;

    public function test_wrong_caliber_is_rejected_and_quantity_cannot_exceed_stock(): void
    {
        [$weapon, $user, $safe] = $this->context();
        $brand = WeaponBrand::query()->create(['name' => 'Aguila', 'kind' => 'weapon']);
        $nine = WeaponCaliber::query()->create(['name' => '9 MM', 'kind' => 'weapon']);
        $forty = WeaponCaliber::query()->create(['name' => '.40', 'kind' => 'weapon']);
        $service = app(AmmunitionStockService::class);
        $service->receive($safe, $brand->id, $nine->id, '', 3, $user);
        $wrong = AmmunitionStock::query()->create([
            'post_id' => $safe->id,
            'brand_id' => $brand->id,
            'caliber_id' => $forty->id,
            'lot' => '',
            'quantity' => 10,
        ]);
        $right = AmmunitionStock::query()->where('caliber_id', $nine->id)->firstOrFail();

        try {
            $service->assignToWeapon($weapon, [['stock_id' => $wrong->id, 'quantity' => 1]], $user);
            $this->fail('El calibre distinto debió rechazarse.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertSame(10, $wrong->fresh()->quantity);
        }

        try {
            $service->assignToWeapon($weapon, [['stock_id' => $right->id, 'quantity' => 4]], $user);
            $this->fail('La cantidad mayor a la disponible debió rechazarse.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertSame(3, $right->fresh()->quantity);
        }
    }

    public function test_matching_lot_is_optional_and_returns_with_the_weapon(): void
    {
        [$weapon, $user, $safe] = $this->context();
        $brand = WeaponBrand::query()->create(['name' => 'Aguila', 'kind' => 'weapon']);
        $nine = WeaponCaliber::query()->create(['name' => '9MM', 'kind' => 'weapon']);
        $service = app(AmmunitionStockService::class);
        $service->receive($safe, $brand->id, $nine->id, '', 10, $user);
        $stock = AmmunitionStock::query()->firstOrFail();

        $service->assignToWeapon($weapon, [['stock_id' => $stock->id, 'quantity' => 4]], $user);
        $this->assertSame(6, $stock->fresh()->quantity);
        $this->assertSame(1, $weapon->ammunitionLines()->where('is_active', true)->count());

        $service->transferTo($weapon, $safe, $user);
        $this->assertSame(10, $stock->fresh()->quantity);
        $this->assertSame(0, $weapon->ammunitionLines()->where('is_active', true)->count());
    }

    public function test_supplier_requires_description_and_cannot_be_deleted_after_a_movement(): void
    {
        [$weapon, $user, $client] = $this->context();
        $supplier = Supplier::query()->create([
            'type' => Supplier::TYPE_ARMERO,
            'name' => 'Taller Norte',
            'address' => 'Calle 10',
            'latitude' => 4.7,
            'longitude' => -74.1,
        ]);
        $supplier->responsables()->attach($user->id);

        $this->actingAs($user)
            ->post(route('weapons.custody.armero', $weapon), ['supplier_id' => $supplier->id])
            ->assertSessionHasErrors('description');

        $this->actingAs($user)
            ->post(route('weapons.custody.armero', $weapon), [
                'supplier_id' => $supplier->id,
                'description' => 'Cambio de cañón',
            ])
            ->assertRedirect();

        $weapon->refresh()->load('activePostAssignment.post');
        $this->assertSame($supplier->id, $weapon->activePostAssignment?->post?->supplier_id);
        $this->assertFalse($weapon->isOperationalForInventory());

        $this->actingAs($user)
            ->delete(route('suppliers.destroy', $supplier))
            ->assertSessionHasErrors('supplier');

        $this->assertNotNull(Supplier::query()->find($supplier->id));
    }

    /**
     * @return array{0: Weapon, 1: User, 2: Post, 3: Client}
     */
    private function context(): array
    {
        $user = User::factory()->create(['role' => 'RESPONSABLE']);
        $client = Client::query()->create([
            'name' => 'Cliente Munición',
            'nit' => '900111222-1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $user->clients()->attach($client->id);
        Installation::mainFor($client);
        $safe = Post::query()->create([
            'client_id' => $client->id,
            'owner_responsible_user_id' => $user->id,
            'name' => 'Caja munición',
            'custody_role' => PostCustodyRole::ARMERILLO,
            'address' => 'Calle 1',
            'latitude' => 4.65,
            'longitude' => -74.08,
        ]);
        $weapon = Weapon::query()->create([
            'internal_code' => 'IC-AMMO',
            'serial_number' => 'SER-AMMO',
            'weapon_type' => 'Pistola',
            'caliber' => '9MM',
            'brand' => 'Test',
            'permit_type' => 'porte',
        ]);
        WeaponClientAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'client_id' => $client->id,
            'responsible_user_id' => $user->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'assigned_by' => $user->id,
        ]);
        WeaponPostAssignment::query()->create([
            'weapon_id' => $weapon->id,
            'post_id' => $safe->id,
            'assigned_by' => $user->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        return [$weapon, $user, $safe, $client];
    }
}
